<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectPoseToleranceRule;
use App\Models\User;
use App\Support\AuthorizationPipeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Project-scoped, per-type acceptance tolerances for pose-derived diagnostics (S2).
 *
 * Without a rule the diagnostic stays UNASSESSED (ADR-061). With a rule it
 * can be PASS (|residual| <= tolerance) or FAIL otherwise. Every rule carries
 * an explicit source citation (e.g. B31.3 para 328.4.3) and the holder company.
 *
 * Seed defaults are intentionally NOT auto-inserted; the project must set them
 * explicitly via upsert() so the provenance is always recorded. Suggested
 * B31.3 seeds: 328.4.3 Hi-Lo 1.6mm for TWO_PORT gap, 335.1.1 1.5mm lateral for
 * HOST_SURFACE radial / BRANCH_STATION point_to_axis.
 */
final class ProjectPoseToleranceService
{
    public function __construct(
        private readonly AuthorizationPipeline $authz,
    ) {}

    /**
     * @return array<string, ProjectPoseToleranceRule> keyed by diagnostic_type
     */
    public function getForProject(Project $project, User $actor): array
    {
        // Read is tenant-scoped; caller must have project access.
        return ProjectPoseToleranceRule::query()
            ->where('project_id', $project->id)
            ->get()
            ->keyBy('diagnostic_type')
            ->all();
    }

    /**
     * Create or update one per-type rule. Returns the persisted model.
     *
     * @param  array<string, mixed>  $tolerances  keys: max_gap_mm, max_axis_deviation_deg, etc.
     */
    public function upsert(
        Project $project,
        User $actor,
        string $diagnosticType,
        array $tolerances,
        string $sourceRef,
        ?string $sourceEdition = null,
        ?string $notes = null,
        string $lang = 'fa',
    ): ProjectPoseToleranceRule {
        $diagnosticType = strtoupper(trim($diagnosticType));
        if (! in_array($diagnosticType, ProjectPoseToleranceRule::TYPES, true)) {
            throw ValidationException::withMessages([
                'diagnostic_type' => $this->msg($lang, 'نوع تلرانس نامعتبر است.', 'Invalid tolerance type.'),
            ]);
        }

        $sourceRef = trim($sourceRef);
        if ($sourceRef === '' || mb_strlen($sourceRef) > 256) {
            throw ValidationException::withMessages([
                'source_ref' => $this->msg($lang, 'منبع تلرانس الزامی است (حداکثر 256 نویسه).', 'A source reference is required (max 256).'),
            ]);
        }
        if ($sourceEdition !== null && mb_strlen($sourceEdition) > 32) {
            throw ValidationException::withMessages([
                'source_edition' => $this->msg($lang, 'نسخه منبع خیلی بلند است.', 'Source edition too long.'),
            ]);
        }
        if ($notes !== null && mb_strlen($notes) > 4000) {
            throw ValidationException::withMessages([
                'notes' => $this->msg($lang, 'یادداشت خیلی بلند است.', 'Notes too long.'),
            ]);
        }

        // Normalize and validate tolerance values: positive finite or null, with 3 decimals for mm, 3 for deg.
        $allowedKeys = [
            'max_gap_mm',
            'max_axis_deviation_deg',
            'max_beta_delta_deg',
            'max_station_overrun_mm',
            'max_point_to_axis_mm',
            'max_station_delta_mm',
            'max_radial_residual_mm',
        ];
        $normalized = [];
        foreach ($allowedKeys as $key) {
            if (! array_key_exists($key, $tolerances)) {
                continue;
            }
            $value = $tolerances[$key];
            if ($value === null || $value === '') {
                $normalized[$key] = null;
                continue;
            }
            if (! is_numeric($value)) {
                throw ValidationException::withMessages([
                    $key => $this->msg($lang, 'مقدار تلرانس باید عددی مثبت باشد.', 'Tolerance must be a positive number.'),
                ]);
            }
            $float = (float) $value;
            if (! is_finite($float) || $float <= 0) {
                throw ValidationException::withMessages([
                    $key => $this->msg($lang, 'مقدار تلرانس باید مثبت باشد.', 'Tolerance must be positive.'),
                ]);
            }
            // Round to 3 decimals for storage consistency.
            $normalized[$key] = round($float, 3);
        }

        if (array_filter($normalized, fn ($v) => $v !== null) === []) {
            throw ValidationException::withMessages([
                'tolerances' => $this->msg($lang, 'حداقل یک تلرانس باید مقدار داشته باشد.', 'At least one tolerance must be set.'),
            ]);
        }

        // Type-specific sanity: each type expects at least its primary key, but we keep DB check as final gate.
        // No strict per-type required key here; DB constraint ensures at least one overall.

        abort_unless($this->authz->allows($actor, 'equipment.maintain', $project), 403);

        return DB::transaction(function () use ($project, $actor, $diagnosticType, $normalized, $sourceRef, $sourceEdition, $notes): ProjectPoseToleranceRule {
            Project::query()->lockForUpdate()->findOrFail($project->id);

            $existing = ProjectPoseToleranceRule::query()
                ->where('project_id', $project->id)
                ->where('diagnostic_type', $diagnosticType)
                ->first();

            $attributes = [
                'project_id' => $project->id,
                'company_id' => $actor->company_id,
                'diagnostic_type' => $diagnosticType,
                'max_gap_mm' => $normalized['max_gap_mm'] ?? null,
                'max_axis_deviation_deg' => $normalized['max_axis_deviation_deg'] ?? null,
                'max_beta_delta_deg' => $normalized['max_beta_delta_deg'] ?? null,
                'max_station_overrun_mm' => $normalized['max_station_overrun_mm'] ?? null,
                'max_point_to_axis_mm' => $normalized['max_point_to_axis_mm'] ?? null,
                'max_station_delta_mm' => $normalized['max_station_delta_mm'] ?? null,
                'max_radial_residual_mm' => $normalized['max_radial_residual_mm'] ?? null,
                'source_ref' => $sourceRef,
                'source_edition' => $sourceEdition,
                'notes' => $notes,
                'updated_by' => $actor->id,
            ];

            if ($existing instanceof ProjectPoseToleranceRule) {
                $existing->fill($attributes);
                $existing->save();
                return $existing->fresh();
            }

            $attributes['created_by'] = $actor->id;

            return ProjectPoseToleranceRule::query()->create($attributes);
        });
    }

    /**
     * Delete a rule (hard delete, RLS + archive guard will block on archived projects).
     */
    public function delete(Project $project, User $actor, string $diagnosticType, string $lang = 'fa'): void
    {
        $diagnosticType = strtoupper(trim($diagnosticType));
        abort_unless($this->authz->allows($actor, 'equipment.maintain', $project), 403);

        ProjectPoseToleranceRule::query()
            ->where('project_id', $project->id)
            ->where('diagnostic_type', $diagnosticType)
            ->delete();
    }

    private function msg(string $lang, string $fa, string $en): string
    {
        return $lang === 'fa' ? $fa : $en;
    }
}
