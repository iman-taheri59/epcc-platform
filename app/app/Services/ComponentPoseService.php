<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Component;
use App\Models\ComponentPoseRevision;
use App\Models\PipingLine;
use App\Models\Project;
use App\Models\ProjectModelFrameRevision;
use App\Models\User;
use App\Support\AuthorizationPipeline;
use App\Support\LineReleaseState;
use App\Support\Reference\FittingDimensions;
use App\Support\Reference\FlangeBolting;
use App\Support\Reference\FlangeDimensions;
use App\Support\Reference\ForgedFittingDimensions;
use App\Support\Reference\ForgedFittingElbowDimensions;
use App\Support\Reference\OletDimensions;
use App\Support\Reference\PipeReference;
use App\Support\Reference\RingJointGasketDimensions;
use App\Support\Reference\ValveDimensions;
use App\Support\TenantContext;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Append-only manual pose entry and sourced component-port geometry resolution. */
final class ComponentPoseService
{
    public function __construct(
        private readonly ProjectArchiveService $archives,
        private readonly ProjectModelFrameService $frames,
        private readonly FittingDimensions $fittingDimensions,
        private readonly ForgedFittingElbowDimensions $forgedElbowDimensions,
        private readonly ForgedFittingDimensions $forgedFittingDimensions,
        private readonly OletDimensions $oletDimensions,
        private readonly ValveDimensions $valveDimensions,
        private readonly FlangeDimensions $flangeDimensions,
        private readonly RingJointGasketDimensions $ringJointGasketDimensions,
        private readonly FlangeBolting $flangeBolting,
        private readonly PipeReference $pipeReference,
        private readonly TenantContext $tenant,
        private readonly AuthorizationPipeline $authz,
    ) {}

    /**
     * Record a new manual pose revision for a supported local geometry profile.
     * Missing geometry inputs are saved UNRESOLVED rather than used to invent
     * port locations or directions.
     *
     * @param  array<int, int|float>  $anchorModel  Easting, Northing, elevation in MM
     */
    public function recordManual(
        Project $project,
        PipingLine $line,
        Component $component,
        ProjectModelFrameRevision $frame,
        User $actor,
        float $azimuthDeg,
        float $inclinationDeg,
        float $rollDeg,
        array $anchorModel,
        ?array $inputGeometry = null,
        ?float $capSpecifiedWallThicknessMm = null,
        ?string $capThicknessSource = null,
    ): ComponentPoseRevision {
        $inputGeometry ??= [
            'input_mode' => 'AZIMUTH_INCLINATION_ROLL',
            'adapter_method' => ManualComponentOrientation3D::METHOD,
            'angle_unit' => 'DEG',
            'azimuth_deg' => $azimuthDeg,
            'inclination_deg' => $inclinationDeg,
            'roll_deg' => $rollDeg,
        ];
        if ($component->template_code === 'CAP') {
            $inputGeometry['cap_extent_inputs'] = [
                'specified_wall_thickness_mm' => $capSpecifiedWallThicknessMm,
                'thickness_source' => $capThicknessSource,
            ];
        }

        $this->frames->assertProjectAccess($project, $actor);

        if ($line->project_id !== $project->id
            || $component->project_id !== $project->id
            || $component->piping_line_id !== $line->id
            || $frame->project_id !== $project->id) {
            throw ValidationException::withMessages([
                'component_id' => __('epcc.component.pose_scope_mismatch'),
            ]);
        }
        if (! $this->supportsGeometry($component)) {
            throw ValidationException::withMessages([
                'component_id' => __('epcc.component.pose_profile_unsupported'),
            ]);
        }

        try {
            $orientation = ManualComponentOrientation3D::resolveDeg(
                $azimuthDeg,
                $inclinationDeg,
                $rollDeg,
            );
            // Validate coordinates before opening the write transaction.
            new FramedRigidTransform3D(
                sourceFrameId: 'component:input-validation',
                targetFrameId: $frame->frameIdentifier(),
                coordinateUnit: ProjectModelFrameRevision::COORDINATE_UNIT,
                rotationSourceToTarget: $orientation['rotation_local_to_model'],
                translationTarget: $anchorModel,
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'orientation' => __('epcc.component.pose_invalid_input', ['reason' => $exception->getMessage()]),
            ]);
        }

        return $this->tenant->runAs($actor->company_id, function () use (
            $project,
            $line,
            $component,
            $frame,
            $actor,
            $azimuthDeg,
            $inclinationDeg,
            $rollDeg,
            $anchorModel,
            $orientation,
            $inputGeometry,
        ): ComponentPoseRevision {
            $lockedProject = Project::query()->lockForUpdate()->findOrFail($project->id);
            $this->archives->assertWritable($lockedProject);
            // Recheck membership and modelling capability inside the write
            // transaction; stale caller state or a revoked role must not
            // authorize a pose write.
            $this->frames->assertProjectAccess($lockedProject, $actor);
            abort_unless($this->authz->allows($actor, 'equipment.maintain', $lockedProject), 403);

            $lockedLine = PipingLine::query()->lockForUpdate()->findOrFail($line->id);
            if ($lockedLine->project_id !== $lockedProject->id
                || ! LineReleaseState::isEditable((string) $lockedLine->release_state)) {
                throw ValidationException::withMessages([
                    'release_state' => __('epcc.component.pose_requires_draft'),
                ]);
            }

            $lockedComponent = Component::query()
                ->with('ports')
                ->lockForUpdate()
                ->findOrFail($component->id);
            if ($lockedComponent->project_id !== $lockedProject->id
                || $lockedComponent->piping_line_id !== $lockedLine->id) {
                throw ValidationException::withMessages([
                    'component_id' => __('epcc.component.pose_scope_mismatch'),
                ]);
            }
            if (! $this->supportsGeometry($lockedComponent)) {
                throw ValidationException::withMessages([
                    'component_id' => __('epcc.component.pose_profile_unsupported'),
                ]);
            }

            $lockedFrame = ProjectModelFrameRevision::query()->findOrFail($frame->id);
            $latestFrame = $this->frames->latestForProject($lockedProject, $actor);
            if ($lockedFrame->project_id !== $lockedProject->id
                || $latestFrame?->id !== $lockedFrame->id) {
                throw ValidationException::withMessages([
                    'model_frame_revision_id' => __('epcc.component.pose_frame_changed'),
                ]);
            }

            try {
                $profile = $this->resolveGeometryProfile($lockedComponent, $inputGeometry);
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages([
                    'length_mm' => __('epcc.component.pose_profile_invalid', ['reason' => $exception->getMessage()]),
                ]);
            }
            $this->assertProfilePortShape($lockedComponent);
            $profileHash = self::profileHash($profile);
            $localFrameId = sprintf(
                'component:%s:%s:r%s',
                $lockedComponent->id,
                $profile['profile_id'],
                $profile['profile_revision'],
            );

            try {
                $pose = ManualComponentOrientation3D::framedTransform(
                    localFrameId: $localFrameId,
                    modelFrameId: $lockedFrame->frameIdentifier(),
                    coordinateUnit: ProjectModelFrameRevision::COORDINATE_UNIT,
                    anchorModel: $anchorModel,
                    azimuthDeg: $azimuthDeg,
                    inclinationDeg: $inclinationDeg,
                    rollDeg: $rollDeg,
                );
                $resolvedGeometry = ComponentPortGeometryTransformer::transform($profile, $pose);
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages([
                    'orientation' => __('epcc.component.pose_invalid_input', ['reason' => $exception->getMessage()]),
                ]);
            }

            $revision = (int) (ComponentPoseRevision::query()
                ->where('component_id', $lockedComponent->id)
                ->max('revision') ?? 0) + 1;

            return ComponentPoseRevision::query()->create([
                'project_id' => $lockedProject->id,
                'company_id' => $actor->company_id,
                'piping_line_id' => $lockedLine->id,
                'component_id' => $lockedComponent->id,
                'model_frame_revision_id' => $lockedFrame->id,
                'revision' => $revision,
                'local_frame_id' => $localFrameId,
                'orientation_method' => ManualComponentOrientation3D::METHOD,
                'input_azimuth_deg' => $azimuthDeg,
                'input_inclination_deg' => $inclinationDeg,
                'input_roll_deg' => $rollDeg,
                'resolved_angles_deg' => $orientation['angles_deg'],
                'input_geometry' => $inputGeometry,
                'anchor_easting_mm' => (float) $anchorModel[0],
                'anchor_northing_mm' => (float) $anchorModel[1],
                'anchor_elevation_mm' => (float) $anchorModel[2],
                'coordinate_unit' => ProjectModelFrameRevision::COORDINATE_UNIT,
                'rotation_local_to_model' => $orientation['rotation_local_to_model'],
                'geometry_profile_id' => $profile['profile_id'],
                'geometry_profile_revision' => $profile['profile_revision'],
                'geometry_profile_hash' => $profileHash,
                'resolved_port_geometry' => $resolvedGeometry,
                'geometry_status' => $resolvedGeometry['status'],
                'unresolved_reason' => $resolvedGeometry['reason'] ?? null,
                'created_by' => $actor->id,
                'created_at' => now(),
            ]);
        }, $project->id);
    }

    /**
     * Record a pose from explicitly dimensioned signed run/rise coordinates.
     * The adapter's raw inputs and optional closure residual are preserved in
     * `input_geometry`; the common pose fields store the resolved angles.
     *
     * @param  array<int, int|float>  $anchorModel  Easting, Northing, elevation in MM
     */
    public function recordDimensionedTriangle(
        Project $project,
        PipingLine $line,
        Component $component,
        ProjectModelFrameRevision $frame,
        User $actor,
        float $azimuthDeg,
        float $rollDeg,
        float $runMm,
        float $riseMm,
        ?float $measuredHypotenuseMm,
        array $anchorModel,
        ?float $capSpecifiedWallThicknessMm = null,
        ?string $capThicknessSource = null,
    ): ComponentPoseRevision {
        try {
            $triangle = DimensionedTriangleOrientation3D::resolveDeg(
                $azimuthDeg,
                $rollDeg,
                $runMm,
                $riseMm,
                $measuredHypotenuseMm,
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'run_mm' => __('epcc.component.pose_triangle_invalid', ['reason' => $exception->getMessage()]),
            ]);
        }

        return $this->recordManual(
            $project,
            $line,
            $component,
            $frame,
            $actor,
            $triangle['azimuth_deg'],
            $triangle['inclination_deg'],
            $triangle['roll_deg'],
            $anchorModel,
            $triangle['input_geometry'],
            $capSpecifiedWallThicknessMm,
            $capThicknessSource,
        );
    }

    /**
     * Return only geometry whose frame and profile still match current sources.
     * A changed source is marked STALE; no old coordinates are presented as
     * current and no engineering tolerance is applied.
     *
     * @return array<string, mixed>
     */
    public function currentGeometry(Project $project, User $actor, Component $component): array
    {
        $geometries = $this->currentGeometries($project, $actor, [$component]);
        abort_unless(array_key_exists($component->id, $geometries), 404);

        return $geometries[$component->id];
    }

    /**
     * Resolve a group of component geometries against one current frame read.
     * This avoids an N+1 frame/pose query pattern on the line-model screen.
     *
     * @param  iterable<Component>  $components
     * @return array<string, array<string, mixed>> keyed by component UUID
     */
    public function currentGeometries(Project $project, User $actor, iterable $components): array
    {
        $this->frames->assertProjectAccess($project, $actor);

        $componentIds = [];
        foreach ($components as $component) {
            if (! $component instanceof Component) {
                throw new InvalidArgumentException('Every geometry lookup item must be a Component.');
            }
            abort_unless($component->project_id === $project->id, 404);
            $componentIds[] = $component->id;
        }
        $componentIds = array_values(array_unique($componentIds));

        if ($componentIds === []) {
            return [];
        }

        return $this->tenant->runAs($actor->company_id, function () use (
            $project,
            $actor,
            $componentIds,
        ): array {
            $currentComponents = Component::query()
                ->with(['latestPoseRevision', 'ports'])
                ->where('project_id', $project->id)
                ->whereIn('id', $componentIds)
                ->get()
                ->keyBy('id');
            $frame = $this->frames->latestForProject($project, $actor);
            $geometries = [];

            foreach ($componentIds as $componentId) {
                $component = $currentComponents->get($componentId);
                if ($component instanceof Component) {
                    $sourceFingerprint = self::geometrySourceFingerprint($component, $frame);
                    $geometries[$componentId] = [
                        'geometry_source_fingerprint' => $sourceFingerprint,
                    ] + $this->resolveCurrentGeometry($component, $frame);
                }
            }

            return $geometries;
        }, $project->id);
    }

    /** @param array<string,mixed> $profile */
    private static function profileHash(array $profile): string
    {
        return hash('sha256', json_encode($profile, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /**
     * Fingerprint every current source that can change a supported component
     * endpoint result (including elbow qualifier/reference geometry), its latest
     * pose, and the current project frame.
     */
    private static function geometrySourceFingerprint(
        Component $component,
        ?ProjectModelFrameRevision $currentFrame,
    ): string {
        $pose = $component->relationLoaded('latestPoseRevision')
            ? $component->getRelation('latestPoseRevision')
            : $component->latestPoseRevision()->first();
        $ports = $component->relationLoaded('ports')
            ? $component->getRelation('ports')
            : $component->ports()->get();

        $source = [
            'source_contract' => 'COMPONENT_POSE_GEOMETRY_SOURCE_V1',
            'component_id' => $component->id,
            'project_id' => $component->project_id,
            'company_id' => $component->company_id,
            'piping_line_id' => $component->piping_line_id,
            'sequence' => (int) $component->sequence,
            'template_code' => $component->template_code,
            'fitting_qualifier' => $component->fitting_qualifier,
            'fitting_standard' => $component->fitting_standard,
            'fitting_class_designation' => $component->fitting_class_designation,
            'bolting_specification' => is_array($component->bolting_specification) ? $component->bolting_specification : null,
            'nominal_size' => $component->nominal_size,
            'schedule' => $component->schedule,
            'length_mm' => $component->length_mm === null ? null : (float) $component->length_mm,
            'ports' => $ports->sortBy('seq')->values()->map(static fn ($port): array => [
                'id' => $port->id,
                'owner_kind' => $port->owner_kind,
                'component_id' => $port->component_id,
                'seq' => (int) $port->seq,
                'role' => (string) $port->role,
                'nominal_size' => $port->nominal_size,
                'schedule' => $port->schedule,
                'end_type' => $port->end_type,
            ])->all(),
            'current_frame_revision_id' => $currentFrame?->id,
            'pose_revision_id' => $pose?->id,
            'pose_revision' => $pose?->revision,
            'pose_frame_revision_id' => $pose?->model_frame_revision_id,
            'pose_geometry_profile_hash' => $pose?->geometry_profile_hash,
        ];

        return hash('sha256', json_encode($source, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION));
    }

    /** @return array<string, mixed> */
    private function resolveCurrentGeometry(
        Component $component,
        ?ProjectModelFrameRevision $currentFrame,
    ): array {
        $pose = $component->relationLoaded('latestPoseRevision')
            ? $component->getRelation('latestPoseRevision')
            : $component->latestPoseRevision()->first();

        if (! $pose instanceof ComponentPoseRevision) {
            return ['status' => 'UNRESOLVED', 'reason' => 'NO_POSE', 'ports' => []];
        }

        if ($currentFrame === null || $pose->model_frame_revision_id !== $currentFrame->id) {
            return [
                'status' => 'STALE',
                'reason' => 'FRAME_REVISION_CHANGED',
                'pose_revision' => $pose->revision,
                'ports' => [],
            ];
        }

        if (! $this->supportsGeometry($component)) {
            return [
                'status' => 'STALE',
                'reason' => 'PROFILE_NO_LONGER_SUPPORTED',
                'pose_revision' => $pose->revision,
                'ports' => [],
            ];
        }

        if (! $this->profilePortShapeMatches($component)) {
            return [
                'status' => 'STALE',
                'reason' => 'PROFILE_PORT_SHAPE_CHANGED',
                'pose_revision' => $pose->revision,
                'ports' => [],
            ];
        }

        try {
            $poseInputGeometry = is_array($pose->input_geometry) ? $pose->input_geometry : [];
            $profile = $this->resolveGeometryProfile($component, $poseInputGeometry);
        } catch (InvalidArgumentException) {
            return [
                'status' => 'STALE',
                'reason' => 'GEOMETRY_PROFILE_INVALID',
                'pose_revision' => $pose->revision,
                'ports' => [],
            ];
        }
        if (self::profileHash($profile) !== $pose->geometry_profile_hash) {
            return [
                'status' => 'STALE',
                'reason' => 'GEOMETRY_PROFILE_CHANGED',
                'pose_revision' => $pose->revision,
                'ports' => [],
            ];
        }

        return ['pose_revision' => $pose->revision] + $pose->resolved_port_geometry;
    }

    private function supportsGeometry(Component $component): bool
    {
        return in_array($component->template_code, [
            ...LinearTwoPortComponentGeometryProfile::SUPPORTED_TEMPLATES,
            'ELBOW',
            'CAP',
            'PLUG',
            'BUSHING',
            'TEE',
            'CROSS',
            'REDUCER',
            'SWAGE',
            'STUB_END',
            'COUPLING',
            'UNION',
            'OLET',
            'VALVE',
            'FLANGE',
            'GASKET',
            'RING',
            'BOLT',
            'NUT',
            'BLIND',
            'SPECTACLE_BLIND',
        ], true);
    }

    /** @return array<string, mixed> */
    private function resolveGeometryProfile(Component $component, ?array $inputGeometry = null): array
    {
        $capExtentInputs = $inputGeometry['cap_extent_inputs'] ?? [];
        $capSpecifiedWallThicknessMm = is_array($capExtentInputs)
            ? ($capExtentInputs['specified_wall_thickness_mm'] ?? null)
            : null;
        $capThicknessSource = is_array($capExtentInputs)
            ? ($capExtentInputs['thickness_source'] ?? null)
            : null;

        return match ($component->template_code) {
            'PIPE', 'NIPPLE' => LinearTwoPortComponentGeometryProfile::resolve(
                $component->template_code,
                $component->length_mm,
            ),
            'ELBOW' => $this->resolveElbowGeometryProfile($component),
            'CAP' => SinglePortCapGeometryProfile::resolve(
                $component->nominal_size,
                $capSpecifiedWallThicknessMm,
                is_string($capThicknessSource) ? $capThicknessSource : null,
                $this->fittingDimensions,
            ),
            'PLUG' => $this->resolvePlugGeometryProfile($component),
            'BUSHING' => $this->resolveBushingGeometryProfile($component),
            'TEE' => $this->resolveTeeGeometryProfile($component),
            'CROSS' => $this->resolveCrossGeometryProfile($component),
            'REDUCER' => $this->resolveReducerGeometryProfile($component),
            'SWAGE' => $this->resolveSwageGeometryProfile($component),
            'STUB_END' => $this->resolveStubEndGeometryProfile($component),
            'COUPLING', 'UNION' => $this->resolveCouplingGeometryProfile($component),
            'OLET' => $this->resolveOletGeometryProfile($component),
            'VALVE' => $this->resolveValveGeometryProfile($component),
            'FLANGE' => $this->resolveFlangeGeometryProfile($component),
            'GASKET' => $this->resolveGasketGeometryProfile($component),
            'RING' => $this->resolveRingGeometryProfile($component),
            'BOLT' => BoltGeometryProfile::resolveForComponent($component, $this->flangeBolting, $inputGeometry),
            'NUT' => NutGeometryProfile::resolveForComponent($component, $this->flangeBolting, $inputGeometry),
            'BLIND' => $this->resolveBlindGeometryProfile($component),
            'SPECTACLE_BLIND' => $this->resolveSpectacleBlindGeometryProfile($component),
            default => throw new InvalidArgumentException('No sourced component geometry profile is defined.'),
        };
    }

    /** @return array<string,mixed> */
    private function resolveElbowGeometryProfile(Component $component): array
    {
        if ($component->fitting_standard === 'B16.11') {
            if (strtoupper(trim((string) $component->fitting_qualifier)) === 'STREET') {
                return ForgedStreetElbowGeometryProfile::resolve(
                    $component->fitting_class_designation,
                    $component->nominal_size,
                    $this->forgedFittingDimensions,
                );
            }
            $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
            $endTypes = $ports->map(static function ($port): ?string {
                $end = strtoupper(trim((string) $port->end_type));

                return $end === '' ? null : $end;
            })->unique()->values();
            $endType = $endTypes->count() === 1 ? $endTypes->first() : null;

            return ForgedFittingElbowGeometryProfile::resolve(
                $endType,
                $component->fitting_class_designation,
                $component->fitting_qualifier,
                $component->nominal_size,
                $this->forgedElbowDimensions,
            );
        }

        if ($component->fitting_standard !== null && $component->fitting_standard !== 'B16.9') {
            throw new InvalidArgumentException('The selected elbow geometry standard is not supported.');
        }

        $qualifier = strtoupper(trim((string) $component->fitting_qualifier));
        if (in_array($qualifier, ['180LR', '180SR'], true)) {
            return ButtWeldReturnGeometryProfile::resolve(
                $component->fitting_qualifier,
                $component->nominal_size,
                $this->fittingDimensions,
            );
        }

        if ($qualifier === 'REDUCING') {
            $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
            $largePort = $ports->first(fn ($p): bool => (int) $p->seq === 1);
            $smallPort = $ports->first(fn ($p): bool => (int) $p->seq === 2);
            $largeNps = $largePort?->nominal_size ?? $component->nominal_size;
            $smallNps = $smallPort?->nominal_size;

            return ButtWeldElbowGeometryProfile::resolve(
                $component->fitting_qualifier,
                $largeNps,
                $this->fittingDimensions,
                $smallNps,
            );
        }

        return ButtWeldElbowGeometryProfile::resolve(
            $component->fitting_qualifier,
            $component->nominal_size,
            $this->fittingDimensions,
        );
    }

    /** @return array<string,mixed> */
    private function resolveTeeGeometryProfile(Component $component): array
    {
        if ($component->fitting_standard === 'B16.11') {
            $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
            $endTypes = $ports->map(static fn ($port): ?string => strtoupper(trim((string) $port->end_type)))->unique()->values();
            $endType = $endTypes->count() === 1 ? $endTypes->first() : null;

            return ForgedTeeGeometryProfile::resolveTee(
                $endType,
                $component->fitting_class_designation,
                $component->nominal_size,
                $this->forgedFittingDimensions,
            );
        }

        $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
        $runPort = $ports->first(fn ($p): bool => (string) $p->role === 'RUN');
        $branchPort = $ports->first(fn ($p): bool => (string) $p->role === 'BRANCH');
        $runNps = $runPort?->nominal_size ?? $component->nominal_size;
        $branchNps = $branchPort?->nominal_size ?? $runNps;

        // If branch equals run, treat as straight (equal) - branchNps null triggers straight lookup.
        if ($branchNps !== null && $runNps !== null && $branchNps === $runNps) {
            $branchNps = null;
        }

        // If qualifier explicitly says EQUAL/STRAIGHT but sizes differ, respect sizes (sizes are truth).
        // The geometry profile will resolve accordingly.
        return ButtWeldTeeGeometryProfile::resolve(
            $runNps,
            $this->fittingDimensions,
            $branchNps,
        );
    }

    /** @return array<string,mixed> */
    private function resolveCrossGeometryProfile(Component $component): array
    {
        if ($component->fitting_standard === 'B16.11') {
            $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
            $endTypes = $ports->map(static fn ($port): ?string => strtoupper(trim((string) $port->end_type)))->unique()->values();
            $endType = $endTypes->count() === 1 ? $endTypes->first() : null;

            return ForgedTeeGeometryProfile::resolveCross(
                $endType,
                $component->fitting_class_designation,
                $component->nominal_size,
                $this->forgedFittingDimensions,
            );
        }

        throw new InvalidArgumentException('CROSS is only supported with B16.11 forged standard.');
    }

    /** @return array<string,mixed> */
    private function resolveReducerGeometryProfile(Component $component): array
    {
        $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
        $largePort = $ports->first(fn ($p): bool => (string) $p->role === 'LARGE');
        $smallPort = $ports->first(fn ($p): bool => (string) $p->role === 'SMALL');
        $largeNps = $largePort?->nominal_size ?? $component->nominal_size;
        $smallNps = $smallPort?->nominal_size;

        $qualifier = $component->fitting_qualifier;
        if ($qualifier === null || trim((string) $qualifier) === '') {
            // Default to CONCENTRIC when no qualifier was stored — preserves
            // modelling for legacy reducers created before qualifier was required.
            $qualifier = 'CONCENTRIC';
        }

        return ButtWeldReducerGeometryProfile::resolve(
            $largeNps,
            $smallNps,
            $qualifier,
            $this->fittingDimensions,
            $this->pipeReference,
        );
    }

    /** @return array<string,mixed> */
    private function resolveSwageGeometryProfile(Component $component): array
    {
        $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
        $largePort = $ports->first(fn ($p): bool => (string) $p->role === 'LARGE');
        $smallPort = $ports->first(fn ($p): bool => (string) $p->role === 'SMALL');
        $largeNps = $largePort?->nominal_size ?? $component->nominal_size;
        $smallNps = $smallPort?->nominal_size;

        $qualifier = $component->fitting_qualifier;
        if ($qualifier === null || trim((string) $qualifier) === '') {
            $qualifier = 'CONCENTRIC';
        }

        return \App\Services\SwageGeometryProfile::resolve(
            $largeNps,
            $smallNps,
            $qualifier,
            $this->fittingDimensions,
            $this->pipeReference,
        );
    }

    /** @return array<string,mixed> */
    private function resolveStubEndGeometryProfile(Component $component): array
    {
        $qualifier = $component->fitting_qualifier;
        if ($qualifier === null || trim((string) $qualifier) === '') {
            $qualifier = null;
        }

        return LapJointStubEndGeometryProfile::resolve(
            $qualifier,
            $component->nominal_size,
            $this->fittingDimensions,
        );
    }

    /** @return array<string,mixed> */
    private function resolveCouplingGeometryProfile(Component $component): array
    {
        $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
        $endTypes = $ports->map(static fn ($port): ?string => strtoupper(trim((string) $port->end_type)))->unique()->values();
        $endType = $endTypes->count() === 1 ? $endTypes->first() : null;

        return ForgedCouplingGeometryProfile::resolve(
            $endType,
            $component->fitting_class_designation,
            $component->nominal_size,
            $this->forgedFittingDimensions,
        );
    }

    /** @return array<string,mixed> */
    private function resolveOletGeometryProfile(Component $component): array
    {
        return OletGeometryProfile::resolveForComponent(
            $component,
            $this->oletDimensions,
        );
    }

    /** @return array<string,mixed> */
    private function resolveValveGeometryProfile(Component $component): array
    {
        return ValveGeometryProfile::resolveForComponent(
            $component,
            $this->valveDimensions,
        );
    }

    /** @return array<string,mixed> */
    private function resolveFlangeGeometryProfile(Component $component): array
    {
        return FlangeGeometryProfile::resolveForComponent(
            $component,
            $this->flangeDimensions,
        );
    }

    /** @return array<string,mixed> */
    private function resolveRingGeometryProfile(Component $component): array
    {
        return \App\Services\RingGeometryProfile::resolveForComponent($component, $this->ringJointGasketDimensions);
    }

    /** @return array<string,mixed> */
    private function resolveGasketGeometryProfile(Component $component): array
    {
        return \App\Services\GasketGeometryProfile::resolve($component->nominal_size);
    }

    /** @return array<string,mixed> */
    private function resolveBlindGeometryProfile(Component $component): array
    {
        return \App\Services\BlindGeometryProfile::resolveForComponent($component, $this->flangeDimensions);
    }

    /** @return array<string,mixed> */
    private function resolveSpectacleBlindGeometryProfile(Component $component): array
    {
        return \App\Services\SpectacleBlindGeometryProfile::resolveForComponent($component, $this->flangeDimensions);
    }

    /** @return array<string,mixed> */
    private function resolvePlugGeometryProfile(Component $component): array
    {
        $form = strtoupper(trim((string) $component->fitting_qualifier));
        if ($form === '') {
            $form = 'SQUARE_HEAD';
        }
        return \App\Services\ForgedPlugGeometryProfile::resolve(
            $form,
            $component->nominal_size,
            $this->forgedFittingDimensions,
        );
    }

    /** @return array<string,mixed> */
    private function resolveBushingGeometryProfile(Component $component): array
    {
        $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
        $largePort = $ports->first(fn ($p): bool => (string) $p->role === 'LARGE');
        $smallPort = $ports->first(fn ($p): bool => (string) $p->role === 'SMALL');
        $largeNps = $largePort?->nominal_size ?? $component->nominal_size;
        $smallNps = $smallPort?->nominal_size;
        return \App\Services\ForgedBushingGeometryProfile::resolve(
            $largeNps,
            $smallNps,
            $this->forgedFittingDimensions,
            $this->pipeReference,
        );
    }

    private function assertProfilePortShape(Component $component): void
    {
        if (! $this->profilePortShapeMatches($component)) {
            throw ValidationException::withMessages([
                'component_id' => __('epcc.component.pose_profile_port_mismatch'),
            ]);
        }
    }

    private function profilePortShapeMatches(Component $component): bool
    {
        $ports = $component->ports->sortBy('seq')->values();
        $actual = $ports->map(fn ($port): array => [
            'seq' => (int) $port->seq,
            'role' => (string) $port->role,
        ])->all();

        if (in_array($component->template_code, ['BOLT', 'NUT'], true)) {
            $spec = is_array($component->bolting_specification) ? $component->bolting_specification : [];
            $style = $spec['fastener_style'] ?? $component->fitting_qualifier;
            return $actual === []
                && $component->fitting_standard === null
                && $component->fitting_class_designation === null
                && ($component->template_code !== 'BOLT' || $style === null || in_array(strtoupper((string) $style), ['STUD', 'MACHINE'], true));
        }

        if ($component->template_code === 'CAP') {
            return $actual === [['seq' => 1, 'role' => 'RUN']]
                && $ports->first() !== null
                && strtoupper((string) $ports->first()->end_type) === 'BW';
        }

        if ($component->template_code === 'PLUG') {
            return $actual === [['seq' => 1, 'role' => 'RUN']]
                && $ports->first() !== null
                && strtoupper((string) $ports->first()->end_type) === 'SC'
                && in_array(strtoupper(trim((string) $component->fitting_qualifier)), \App\Services\ForgedPlugGeometryProfile::SUPPORTED_FORMS, true)
                && (int) ($component->fitting_class_designation ?? 3000) === 3000
                && $component->fitting_standard === 'B16.11';
        }

        if ($component->template_code === 'BUSHING') {
            return $actual === [['seq' => 1, 'role' => 'LARGE'], ['seq' => 2, 'role' => 'SMALL']]
                && $ports->every(fn ($port): bool => strtoupper((string) $port->end_type) === 'SC')
                && strtoupper(trim((string) $component->fitting_qualifier)) === 'HEX'
                && (int) ($component->fitting_class_designation ?? 3000) === 3000
                && $component->fitting_standard === 'B16.11';
        }

        if ($component->template_code === 'TEE') {
            if ($component->fitting_standard === 'B16.11') {
                $ends = $ports->map(fn ($port): string => strtoupper(trim((string) $port->end_type)))->unique()->values();
                $end = $ends->count() === 1 ? $ends->first() : null;
                return $actual === [
                    ['seq' => 1, 'role' => 'RUN'],
                    ['seq' => 2, 'role' => 'RUN'],
                    ['seq' => 3, 'role' => 'BRANCH'],
                ] && in_array($end, ['SW', 'SC'], true);
            }
            return $actual === [
                ['seq' => 1, 'role' => 'RUN'],
                ['seq' => 2, 'role' => 'RUN'],
                ['seq' => 3, 'role' => 'BRANCH'],
            ] && $ports->every(fn ($port): bool => strtoupper((string) $port->end_type) === 'BW');
        }

        if ($component->template_code === 'CROSS') {
            $ends = $ports->map(fn ($port): string => strtoupper(trim((string) $port->end_type)))->unique()->values();
            $end = $ends->count() === 1 ? $ends->first() : null;
            // CROSS is only supported as B16.11 forged (SW/SC); B16.9 CROSS would be BW but not needed for this slice
            if ($component->fitting_standard === 'B16.11') {
                return $actual === [
                    ['seq' => 1, 'role' => 'RUN'],
                    ['seq' => 2, 'role' => 'RUN'],
                    ['seq' => 3, 'role' => 'BRANCH'],
                    ['seq' => 4, 'role' => 'BRANCH'],
                ] && in_array($end, ['SW', 'SC'], true);
            }
            return $actual === [
                ['seq' => 1, 'role' => 'RUN'],
                ['seq' => 2, 'role' => 'RUN'],
                ['seq' => 3, 'role' => 'BRANCH'],
                ['seq' => 4, 'role' => 'BRANCH'],
            ] && $ports->every(fn ($port): bool => strtoupper((string) $port->end_type) === 'BW');
        }

        if ($component->template_code === 'SWAGE') {
            return $actual === [
                ['seq' => 1, 'role' => 'LARGE'],
                ['seq' => 2, 'role' => 'SMALL'],
            ] && $ports->every(fn ($port): bool => strtoupper((string) $port->end_type) === 'PL')
                && in_array(strtoupper(trim((string) $component->fitting_qualifier)), ['CONCENTRIC','ECCENTRIC'], true)
                && in_array($component->fitting_standard, ['MSS SP-95','B16.9', null], true);
        }

        if ($component->template_code === 'REDUCER') {
            return $actual === [
                ['seq' => 1, 'role' => 'LARGE'],
                ['seq' => 2, 'role' => 'SMALL'],
            ] && $ports->every(fn ($port): bool => strtoupper((string) $port->end_type) === 'BW');
        }

        if ($component->template_code === 'STUB_END') {
            return $actual === [
                ['seq' => 1, 'role' => 'RUN'],
                ['seq' => 2, 'role' => 'RUN'],
            ];
        }

        if ($component->template_code === 'OLET') {
            return $actual === [
                ['seq' => 1, 'role' => 'RUN'],
                ['seq' => 2, 'role' => 'BRANCH'],
            ];
        }

        if ($component->template_code === 'VALVE') {
            return $actual === [
                ['seq' => 1, 'role' => 'INLET'],
                ['seq' => 2, 'role' => 'OUTLET'],
            ];
        }

        if ($component->template_code === 'RING') {
            return $actual === [
                ['seq' => 1, 'role' => 'RUN'],
                ['seq' => 2, 'role' => 'RUN'],
            ] && $ports->every(fn ($port): bool => in_array(strtoupper((string) $port->end_type), ['FL','RF','RTJ'], true))
                && in_array(strtoupper(trim((string) $component->fitting_qualifier)), \App\Services\RingGeometryProfile::SUPPORTED_QUALIFIERS, true);
        }

        if ($component->template_code === 'GASKET') {
            return $actual === [
                ['seq' => 1, 'role' => 'RUN'],
                ['seq' => 2, 'role' => 'RUN'],
            ] && $ports->every(fn ($port): bool => in_array(strtoupper((string) $port->end_type), ['FL','RF'], true));
        }

        if ($component->template_code === 'BLIND') {
            return $actual === [['seq' => 1, 'role' => 'RUN']]
                && $ports->first() !== null
                && in_array(strtoupper((string) $ports->first()->end_type), ['FL','RF'], true);
        }

        if ($component->template_code === 'SPECTACLE_BLIND') {
            return $actual === [
                ['seq' => 1, 'role' => 'RUN'],
                ['seq' => 2, 'role' => 'RUN'],
            ] && $ports->every(fn ($port): bool => in_array(strtoupper((string) $port->end_type), ['FL','RF'], true));
        }

        if ($component->template_code === 'FLANGE') {
            // WN/SO/THD/SW/LJ have BW+FL, BL has single FL but our template currently has 2 RUN ports BW/FL; allow both shapes for now
            $hasBw = $ports->contains(fn($p): bool => strtoupper((string)$p->end_type) === 'BW');
            $hasFl = $ports->contains(fn($p): bool => in_array(strtoupper((string)$p->end_type), ['FL','RF'], true));
            if ($component->fitting_qualifier === 'BL') {
                return $actual === [['seq'=>1,'role'=>'RUN']] || $actual === [['seq'=>1,'role'=>'RUN'],['seq'=>2,'role'=>'RUN']];
            }
            return $actual === [
                ['seq' => 1, 'role' => 'RUN'],
                ['seq' => 2, 'role' => 'RUN'],
            ] && $hasBw && $hasFl;
        }

        if ($actual !== [
            ['seq' => 1, 'role' => 'RUN'],
            ['seq' => 2, 'role' => 'RUN'],
        ]) {
            return false;
        }
        if (in_array($component->template_code, ['COUPLING','UNION'], true)) {
            $ends = $ports->map(fn ($port): string => strtoupper(trim((string) $port->end_type)))->unique()->values();
            $end = $ends->count() === 1 ? $ends->first() : null;
            if ($component->fitting_standard === 'B16.11') {
                return in_array($end, ['SW','SC'], true);
            }
            return true;
        }
        if ($component->template_code !== 'ELBOW') {
            return true;
        }

        if ($component->fitting_standard === 'B16.11') {
            $ends = $ports->map(fn ($port): string => strtoupper(trim((string) $port->end_type)))
                ->unique()
                ->values();
            $end = $ends->count() === 1 ? $ends->first() : null;
            if (strtoupper((string) $component->fitting_qualifier) === 'STREET') {
                return $end === 'SC';
            }

            return in_array($end, ['SW', 'SC'], true);
        }

        if ($component->fitting_standard !== null && $component->fitting_standard !== 'B16.9') {
            return false;
        }

        return $ports->every(fn ($port): bool => strtoupper((string) $port->end_type) === 'BW');
    }
}
