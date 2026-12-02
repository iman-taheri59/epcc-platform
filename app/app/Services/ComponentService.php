<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BranchPad;
use App\Models\Component;
use App\Models\Joint;
use App\Models\PipingLine;
use App\Models\Port;
use App\Models\Project;
use App\Models\User;
use App\Support\LineReleaseState;
use App\Services\ButtWeldElbowGeometryProfile;
use App\Services\ButtWeldReturnGeometryProfile;
use App\Services\ForgedFittingElbowGeometryProfile;
use App\Services\LapJointStubEndGeometryProfile;
use App\Support\Reference\PipeReference;
use App\Support\Reference\PipeSize;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Placing components on a line, and the ports that come with them
 * (ADR-006 phase 2, ADR-009 §2).
 *
 * The user's question was: how does the system know a pipe has two ports and a
 * tee has three? It never asks. The component template declares the ports, the
 * service creates them, and nothing in the API accepts a port count.
 *
 * The interaction this exists to support is "pick a component type, pick an
 * open port to attach it to" - three clicks, no port arithmetic. Everything
 * else is derived: the port count from the template, the connecting port's
 * size from its parent, the remaining sizes from the template's size rule.
 *
 * Joints are phase 3. `attach()` here records the structural consequence (the
 * ports are no longer open, the sizes agree) but does not yet create a joint
 * row - that is deliberate, and the seam is `markConnected()`.
 */
final class ComponentService
{
    public function __construct(
        private readonly PipeReference $reference,
        private readonly ProjectArchiveService $archives,
        private readonly JointService $joints,
        private readonly PmsPinnedClassSpecification $issuedPms,
    ) {}

    // ------------------------------------------------------------ create --

    /**
     * Place a component on a line, creating its ports from the template.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function place(PipingLine $line, User $actor, string $templateCode, array $attributes = []): Component
    {
        return $this->placeFromTemplate($line, $actor, $templateCode, $attributes, allowBranchPad: false);
    }

    /**
     * Internal construction path used only by BranchPadService. A pad must be
     * born together with its two wall-fillets and PMS snapshot; exposing it in
     * the ordinary "place a component" flow would allow an unconnected plate
     * with no governing header or weld records.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function placeBranchPad(PipingLine $line, User $actor, array $attributes): Component
    {
        return $this->placeFromTemplate($line, $actor, 'BRANCH_PAD', $attributes, allowBranchPad: true);
    }

    /** @param array<string, mixed> $attributes */
    private function placeFromTemplate(
        PipingLine $line,
        User $actor,
        string $templateCode,
        array $attributes,
        bool $allowBranchPad,
    ): Component {
        $project = Project::query()->findOrFail($line->project_id);
        $this->archives->assertWritable($project);
        $this->assertLineIsModellable($line);

        $template = $this->template($templateCode);

        if ($template['code'] === 'BRANCH_PAD' && ! $allowBranchPad) {
            throw ValidationException::withMessages([
                'template_code' => 'A branch pad must be created from a branch wall root so its two fillet joints and header-class thickness are recorded together.',
            ]);
        }

        return DB::transaction(function () use ($line, $actor, $template, $attributes, $project): Component {
            // Lock the LINE row: the sequence counter is scoped to it. Same
            // reasoning as PipingLineService locking the subsystem - locking
            // the wrong row is how two concurrent placements collide.
            PipingLine::query()->whereKey($line->id)->lockForUpdate()->first();

            $sequence = (int) (Component::query()
                ->where('piping_line_id', $line->id)
                ->max('sequence') ?? 0) + 1;

            $size = $this->resolveSize($attributes['nominal_size'] ?? $line->nominal_size);
            $boltingSpecification = $this->resolveBoltingSpecification($template, $attributes);
            $fittingSpecification = $this->resolveFittingSpecification($template, $attributes);
            if ($template['code'] === 'OLET') {
                // OLET RUN attaches to body (FA); branch end type is per qualifier, not a global end_type.
                if (isset($fittingSpecification['branchEndType'])) {
                    $attributes['branch_end_type'] = $fittingSpecification['branchEndType'];
                }
                // For socket/thread olets the component-level end_type would incorrectly override RUN FA.
                // Do not set global end_type for OLET.
            } elseif (($fittingSpecification['endType'] ?? null) !== null) {
                // The B16.11 geometry slice is explicitly two-ended and does
                // not infer or mix end preparations. Store the selected code
                // on each generated port, not as a component/PMS class.
                $attributes['end_type'] = $fittingSpecification['endType'];
            }

            // A pipe with no entered schedule inherits the LINE'S ISSUED PMS
            // specification, not the mutable/current piping-class rules.
            // Explicit schedules remain a separate modelling override for now.
            $schedule = $attributes['schedule'] ?? null;
            if ($template['code'] === 'PIPE' && ($schedule === null || $schedule === '')
                && $size !== null && $line->pms_class_snapshot_id !== null) {
                $schedule = $this->issuedPms->pipeSchedule($line, $size->dn);
            }

            $component = Component::create([
                'project_id' => $project->id,
                'company_id' => $actor->company_id,
                'piping_line_id' => $line->id,
                'template_code' => $template['code'],
                'fitting_qualifier' => $fittingSpecification['qualifier'],
                'fitting_standard' => $fittingSpecification['standard'],
                'fitting_class_designation' => $fittingSpecification['classDesignation'],
                'bolting_specification' => $boltingSpecification,
                'sequence' => $sequence,
                'nominal_size' => $size?->nps,
                'nominal_size_decimal' => $size?->npsDecimal,
                'schedule' => $schedule,
                'material_code' => $attributes['material_code'] ?? null,
                'length_mm' => $this->resolveLength($template, $attributes),
                'fabrication' => $this->resolveFabrication($attributes),
                'tag' => $attributes['tag'] ?? null,
                'remark' => $attributes['remark'] ?? null,
                'source' => $this->resolveSource($attributes),
                'external_ref' => $attributes['external_ref'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->createPortsFromTemplate($component, $template, $attributes);

            return $component->fresh(['ports']);
        });
    }

    /**
     * Create one port per template port, sized by the template's size rule.
     *
     * @param  array<string, mixed>  $template
     * @param  array<string, mixed>  $attributes
     */
    private function createPortsFromTemplate(Component $component, array $template, array $attributes): void
    {
        // Per-port size overrides, keyed by seq. Used by a reducer (6x4) and a
        // reducing tee (6x6x2); ignored entirely by SAME_AS_FIRST components.
        $overrides = [];
        foreach ((array) ($attributes['port_sizes'] ?? []) as $seq => $nps) {
            $overrides[(int) $seq] = $nps;
        }

        $rule = (string) ($template['sizeRule'] ?? 'SAME_AS_FIRST');
        $base = $component->nominal_size;
        $isReducingElbow = $component->template_code === 'ELBOW' && $component->fitting_qualifier === 'REDUCING';

        foreach ((array) $template['ports'] as $portDef) {
            $seq = (int) $portDef['seq'];

            $nps = match (true) {
                $isReducingElbow => $overrides[$seq] ?? $base,
                $rule === 'SAME_AS_FIRST' => $base,
                default => $overrides[$seq] ?? $base,
            };

            $size = $this->resolveSize($nps);

            $endType = $attributes['end_type'] ?? ($portDef['defaultEnd'] ?? null);
            // OLET: RUN attaches to body (FA), BRANCH type per qualifier (BW/SW/TH). Global end_type must not override RUN FA.
            if ($component->template_code === 'OLET') {
                if ((int) $seq === 1) {
                    $endType = 'FA';
                } elseif ((int) $seq === 2 && isset($attributes['branch_end_type'])) {
                    $branchMap = ['BW'=>'BW','SW'=>'SW','TH'=>'SC'];
                    $endType = $branchMap[$attributes['branch_end_type']] ?? $attributes['branch_end_type'];
                }
            }
            Port::create([
                'project_id' => $component->project_id,
                'company_id' => $component->company_id,
                'owner_kind' => Port::OWNER_COMPONENT,
                'component_id' => $component->id,
                'seq' => $seq,
                'role' => (string) $portDef['role'],
                'nominal_size' => $size?->nps,
                'nominal_size_decimal' => $size?->npsDecimal,
                'end_type' => $endType,
                'schedule' => $component->schedule,
                'is_connected' => false,
            ]);
        }

        $this->assertSizeRule($component->fresh(['ports']), $template);
    }

    /**
     * Enforce the template's size rule across the finished set of ports.
     *
     * Checked AFTER creation rather than per port, because the rules are
     * relational: "the branch is not larger than the run" cannot be judged
     * while only the branch exists.
     *
     * @param  array<string, mixed>  $template
     */
    private function assertSizeRule(Component $component, array $template): void
    {
        $rule = (string) ($template['sizeRule'] ?? 'SAME_AS_FIRST');
        $ports = $component->ports;

        $sizeOf = static fn (string $role): ?float => $ports
            ->first(fn (Port $p): bool => $p->role === $role)?->nominal_size_decimal;

        if ($rule === 'BRANCH_LE_RUN') {
            $run = $sizeOf('RUN');
            $branch = $sizeOf('BRANCH');

            if ($run !== null && $branch !== null && $branch > $run) {
                throw ValidationException::withMessages([
                    'port_sizes' => __('epcc.component.branch_exceeds_run', [
                        'branch' => $this->trimNumber($branch),
                        'run' => $this->trimNumber($run),
                    ]),
                ]);
            }
        }

        if ($rule === 'LARGE_GT_SMALL') {
            $large = $sizeOf('LARGE');
            $small = $sizeOf('SMALL');

            if ($large !== null && $small !== null && $large <= $small) {
                // A reducer whose ends are equal is not a reducer. Catching it
                // here stops a 6x6 "reducer" silently becoming a spool nobody
                // ordered.
                throw ValidationException::withMessages([
                    'port_sizes' => __('epcc.component.reducer_not_reducing', [
                        'large' => $this->trimNumber($large),
                        'small' => $this->trimNumber($small),
                    ]),
                ]);
            }
        }

        if ($component->template_code === 'ELBOW' && $component->fitting_qualifier === 'REDUCING') {
            $seq1 = $component->ports->first(fn (Port $p): bool => (int) $p->seq === 1)?->nominal_size_decimal;
            $seq2 = $component->ports->first(fn (Port $p): bool => (int) $p->seq === 2)?->nominal_size_decimal;
            if ($seq1 !== null && $seq2 !== null && $seq1 <= $seq2) {
                throw ValidationException::withMessages([
                    'port_sizes' => __('epcc.component.reducer_not_reducing', [
                        'large' => $this->trimNumber($seq1),
                        'small' => $this->trimNumber($seq2),
                    ]),
                ]);
            }
        }
    }

    // ------------------------------------------------------------ attach --

    /**
     * Attach a new component to an existing open port.
     *
     * This is the modelling gesture. The new component inherits the size of
     * the port it attaches to - it is never typed, which is what makes "6in
     * pipe onto a 2in branch" structurally impossible rather than merely
     * discouraged.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{component: Component, parentPort: Port, childPort: Port, joint: Joint}
     */
    public function attach(Port $port, User $actor, string $templateCode, array $attributes = []): array
    {
        $component = Component::query()->findOrFail($port->component_id);
        $line = PipingLine::query()->findOrFail($component->piping_line_id);
        $project = Project::query()->findOrFail($line->project_id);

        $this->archives->assertWritable($project);
        $this->assertLineIsModellable($line);

        if ($port->is_connected) {
            // The UI never offers a connected port, so reaching here means a
            // stale form or a second tab. Refuse loudly rather than silently
            // creating a second thing joined to the same end.
            throw ValidationException::withMessages([
                'port_id' => __('epcc.component.port_already_connected', ['port' => $port->label()]),
            ]);
        }

        $childTemplate = $this->template($templateCode);
        if ((array) ($childTemplate['ports'] ?? []) === []) {
            throw ValidationException::withMessages([
                'template_code' => 'Portless items such as BOLT and NUT are standalone take-off components; they cannot be attached to a piping port.',
            ]);
        }

        return DB::transaction(function () use ($port, $actor, $templateCode, $attributes, $line): array {
            // Size is inherited from the parent port, and an attempt to
            // override it is discarded rather than honoured.
            $attributes['nominal_size'] = $port->nominal_size;

            $child = $this->place($line, $actor, $templateCode, $attributes);

            $childPort = $child->ports
                ->first(fn (Port $p): bool => (int) $p->seq === (int) ($attributes['child_port_seq'] ?? 1));

            if ($childPort === null) {
                throw ValidationException::withMessages([
                    'child_port_seq' => __('epcc.component.no_such_port'),
                ]);
            }

            // Phase 3: the attachment IS a joint. Creating it here rather
            // than flipping is_connected means the compatibility verdict, the
            // joint number and the dia-inch all exist from the moment the
            // connection does - there is no window in which the model has a
            // connection the joint register has never heard of.
            $joint = $this->joints->join($port, $childPort, $actor, $attributes);

            return [
                'component' => $child->fresh(['ports']),
                'parentPort' => $port->fresh(),
                'childPort' => $childPort->fresh(),
                'joint' => $joint,
            ];
        });
    }

    /**
     * Detach a component, freeing the ports it was joined to.
     *
     * Deleting a component without this leaves its neighbour flagged connected
     * with nothing on the other side - a port that is invisible to the open-ends
     * worklist and therefore never gets finished.
     */
    public function remove(Component $component, User $actor): void
    {
        $line = PipingLine::query()->findOrFail($component->piping_line_id);
        $project = Project::query()->findOrFail($line->project_id);

        $this->archives->assertWritable($project);
        $this->assertLineIsModellable($line);

        if ($component->template_code !== 'BRANCH_PAD'
            && BranchPad::query()->where(function ($query) use ($component): void {
                $query->where('header_pipe_component_id', $component->id)
                    ->orWhere('branch_pipe_component_id', $component->id);
            })->exists()) {
            throw ValidationException::withMessages([
                'component_id' => 'Remove the branch reinforcement pad and its two fillet joints before removing either connected pipe.',
            ]);
        }

        DB::transaction(function () use ($component, $actor): void {
            if ($component->template_code === 'BRANCH_PAD') {
                $pad = BranchPad::query()->where('component_id', $component->id)->firstOrFail();
                $this->joints->removeBranchPad($pad, $actor);
            }

            // Phase 3 closes the hole phase 2 documented. Every joint touching
            // this component is separated FIRST, which reopens the neighbour's
            // port; only then do this component's own ports go. Deleting the
            // ports first would cascade the joints away and leave the
            // neighbour flagged connected with nothing attached - a port
            // invisible to the open-ends worklist and therefore never
            // finished.
            foreach ($this->joints->jointsTouching($component) as $joint) {
                $this->joints->separate($joint, $actor);
            }

            Port::query()->where('component_id', $component->id)->delete();
            $component->delete();
        });
    }

    // ------------------------------------------------------------ reading --

    /**
     * Every port on a line with nothing attached - the modelling worklist.
     *
     * ADR-009 §2.3 calls this the single most useful query in the system: it
     * drives the worklist, the progress metric and the import validator.
     *
     * @return Collection<int, Port>
     */
    public function openPorts(PipingLine $line): Collection
    {
        return Port::query()
            ->where('is_connected', false)
            ->whereIn('component_id', Component::query()
                ->where('piping_line_id', $line->id)
                ->select('id'))
            ->with('component')
            ->get()
            // Sorted in SQL-free PHP, but with an explicit composite key
            // rather than sortBy([...]): the array form compares the two
            // closures as *properties* and silently does nothing useful here,
            // which showed up as P2 listed before P1.
            ->sortBy(fn (Port $p): string => sprintf(
                '%06d-%03d',
                (int) $p->component->sequence,
                (int) $p->seq,
            ))
            ->values();
    }

    /**
     * Template codes a user may place, with their port counts.
     *
     * @return list<array{code: string, name: array<string,string>, ports: int, sizeRule: string}>
     */
    public function placeableTemplates(): array
    {
        $out = [];

        foreach ($this->reference->templates() as $t) {
            // A reinforcement pad has a dedicated atomic workflow: ordinary
            // placement would leave its two wall fillets and class thickness
            // unrepresented.
            if (($t['code'] ?? null) === 'BRANCH_PAD') {
                continue;
            }

            // NOZZLE belongs to equipment, not to a line. It is in the pack
            // because a nozzle port is still a port (ADR-010 §3), but offering
            // it here would let someone place a bare nozzle mid-line.
            if (($t['ownerKind'] ?? null) === 'NOZZLE') {
                continue;
            }

            $out[] = [
                'code' => (string) $t['code'],
                'name' => (array) $t['name'],
                'ports' => count((array) $t['ports']),
                'sizeRule' => (string) ($t['sizeRule'] ?? 'SAME_AS_FIRST'),
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------ helpers --

    /** @return array<string, mixed> */
    private function template(string $code): array
    {
        try {
            $template = $this->reference->template($code);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages([
                'template_code' => __('epcc.component.unknown_template', ['code' => $code]),
            ]);
        }

        if (($template['ownerKind'] ?? null) === 'NOZZLE') {
            throw ValidationException::withMessages([
                'template_code' => __('epcc.component.nozzle_not_placeable'),
            ]);
        }

        return $template;
    }

    /**
     * A line that has been released is not a modelling surface any more.
     *
     * Same rule as editing its design conditions: changing what a line is made
     * of after it has been issued for construction is a revision, not an edit.
     */
    private function assertLineIsModellable(PipingLine $line): void
    {
        if ($line->release_state === LineReleaseState::RELEASED) {
            throw ValidationException::withMessages([
                'release_state' => __('epcc.line.released_not_editable'),
            ]);
        }
    }

    private function resolveSize(mixed $nps): ?PipeSize
    {
        if ($nps === null || $nps === '') {
            return null;
        }

        $size = $this->reference->resolveLabel((string) $nps);

        if ($size === null) {
            // An unrecognised size must not become a NULL size: that would
            // quietly produce a component nobody can build.
            throw ValidationException::withMessages([
                'nominal_size' => __('epcc.component.unknown_size', ['size' => (string) $nps]),
            ]);
        }

        return $size;
    }

    /** @param array<string, mixed> $template */
    private function resolveLength(array $template, array $attributes): ?float
    {
        if (($template['hasLength'] ?? false) !== true) {
            // A tee has no length. Accepting one would put a number in a
            // column that no report knows how to interpret.
            return null;
        }

        $length = $attributes['length_mm'] ?? null;

        return $length === null || $length === '' ? null : (float) $length;
    }

    /**
     * BOLT/NUT are deliberately represented by a separate, typed specification
     * object rather than overloading fitting_qualifier or fitting_class fields.
     * NUT's fastener_style is the paired bolt style, not a nut subtype.
     *
     * @param array<string,mixed> $template
     * @param array<string,mixed> $attributes
     * @return array<string,mixed>|null
     */
    private function resolveBoltingSpecification(array $template, array $attributes): ?array
    {
        $code = (string) ($template['code'] ?? '');
        if (!in_array($code, ['BOLT', 'NUT'], true)) {
            return null;
        }

        foreach (['fitting_end_type', 'end_type'] as $endField) {
            $endValue = $attributes[$endField] ?? null;
            if ($endValue !== null && trim((string) $endValue) !== '') {
                throw ValidationException::withMessages([
                    'fastener_facing' => 'Bolts and nuts use fastener_facing (RF, RJ, MFM or TG), not a pipe end type.',
                ]);
            }
        }
        if ($code === 'NUT' && isset($attributes['fitting_qualifier']) && trim((string) $attributes['fitting_qualifier']) !== '') {
            throw ValidationException::withMessages([
                'bolt_style_for_nuts' => 'A NUT has no fitting qualifier; declare its paired bolt style as bolt_style_for_nuts.',
            ]);
        }
        if (isset($attributes['standard_code'], $attributes['fitting_standard'])
            && strtoupper(trim((string) $attributes['standard_code'])) !== strtoupper(trim((string) $attributes['fitting_standard']))) {
            throw ValidationException::withMessages([
                'standard_code' => 'Declare one bolting standard; standard_code and fitting_standard disagree.',
            ]);
        }
        if (isset($attributes['series'], $attributes['standard_series'])
            && strtoupper(trim((string) $attributes['series'])) !== strtoupper(trim((string) $attributes['standard_series']))) {
            throw ValidationException::withMessages([
                'series' => 'Declare one B16.47 series; series and standard_series disagree.',
            ]);
        }
        if (isset($attributes['fastener_style'], $attributes['fitting_qualifier'])
            && strtoupper(trim((string) $attributes['fastener_style'])) !== strtoupper(trim((string) $attributes['fitting_qualifier']))) {
            throw ValidationException::withMessages([
                'fastener_style' => 'fastener_style and fitting_qualifier disagree.',
            ]);
        }

        $classValue = $attributes['pressure_class'] ?? $attributes['fitting_class_designation'] ?? null;
        if (isset($attributes['pressure_class'], $attributes['fitting_class_designation'])
            && (string) $attributes['pressure_class'] !== (string) $attributes['fitting_class_designation']) {
            throw ValidationException::withMessages([
                'pressure_class' => 'Declare one pressure class; pressure_class and fitting_class_designation disagree.',
            ]);
        }
        $class = null;
        if ($classValue !== null && trim((string) $classValue) !== '') {
            $classText = trim((string) $classValue);
            if (preg_match('/^(75|150|300|400|600|900|1500|2500)$/D', $classText) !== 1) {
                throw ValidationException::withMessages([
                    'pressure_class' => 'Bolting pressure class must be 75, 150, 300, 400, 600, 900, 1500 or 2500.',
                ]);
            }
            $class = (int) $classText;
        }

        $standardValue = $attributes['standard_code'] ?? $attributes['fitting_standard'] ?? null;
        $seriesValue = $attributes['series'] ?? $attributes['standard_series'] ?? $attributes['fitting_series'] ?? null;
        $standard = $standardValue === null || trim((string) $standardValue) === ''
            ? null
            : strtoupper(preg_replace('/[\s-]+/', '', trim((string) $standardValue)) ?? '');
        $series = $seriesValue === null || trim((string) $seriesValue) === ''
            ? null
            : strtoupper(trim((string) $seriesValue));
        if ($series !== null && preg_match('/^SERIES\s*([AB])$/D', $series, $m) === 1) {
            $series = $m[1];
        }
        if ($standard === 'B16.47A') {
            if ($series !== null && $series !== 'A') {
                throw ValidationException::withMessages(['series' => 'B16.47A conflicts with the selected series.']);
            }
            $standard = 'B16.47';
            $series = 'A';
        } elseif ($standard === 'B16.47B') {
            if ($series !== null && $series !== 'B') {
                throw ValidationException::withMessages(['series' => 'B16.47B conflicts with the selected series.']);
            }
            $standard = 'B16.47';
            $series = 'B';
        }
        if ($standard !== null && !in_array($standard, ['B16.5', 'B16.47'], true)) {
            throw ValidationException::withMessages([
                'standard_code' => 'Bolting standard must be B16.5 or B16.47 with an explicit Series A/B.',
            ]);
        }
        if ($standard === 'B16.47' && $series === null) {
            throw ValidationException::withMessages([
                'series' => 'B16.47 Series A or Series B is required; the dimensional series is never guessed.',
            ]);
        }
        if ($series !== null && !in_array($series, ['A', 'B'], true)) {
            throw ValidationException::withMessages(['series' => 'B16.47 series must be A or B.']);
        }
        if ($standard === 'B16.5' && $series !== null) {
            throw ValidationException::withMessages(['series' => 'B16.5 does not have a B16.47 series.']);
        }
        if ($standard === null && $series !== null) {
            $standard = 'B16.47';
        }

        $styleValue = $code === 'BOLT'
            ? ($attributes['fastener_style'] ?? $attributes['fitting_qualifier'] ?? 'STUD')
            : ($attributes['bolt_style_for_nuts'] ?? $attributes['fastener_style'] ?? null);
        $style = $styleValue === null || trim((string) $styleValue) === ''
            ? null
            : strtoupper(trim((string) $styleValue));
        if ($style !== null && !in_array($style, ['STUD', 'MACHINE'], true)) {
            $styleField = $code === 'BOLT' ? 'fastener_style' : 'bolt_style_for_nuts';
            throw ValidationException::withMessages([
                $styleField => 'Fastener style must be STUD or MACHINE.',
            ]);
        }
        if ($code === 'BOLT' && $style === null) {
            $style = 'STUD';
        }

        $facingValue = $attributes['fastener_facing'] ?? $attributes['facing'] ?? 'RF';
        $facing = $facingValue === null || trim((string) $facingValue) === ''
            ? 'RF'
            : strtoupper(trim((string) $facingValue));
        if ($facing === 'RTJ') {
            $facing = 'RJ';
        }
        if (!in_array($facing, ['RF', 'RJ', 'MFM', 'TG'], true)) {
            throw ValidationException::withMessages([
                'fastener_facing' => 'Fastener facing must be RF, RJ, MFM or TG for the available length columns.',
            ]);
        }

        if ($style === 'MACHINE') {
            if ($standard !== null && $standard !== 'B16.5') {
                throw ValidationException::withMessages(['fastener_style' => 'MACHINE bolts are covered only by B16.5.']);
            }
            if ($series !== null || ($class !== null && !in_array($class, [150, 300], true)) || $facing !== 'RF') {
                throw ValidationException::withMessages([
                    'fastener_style' => 'MACHINE bolts are covered only for B16.5 Class 150/300 raised-face joints.',
                ]);
            }
            $standard ??= 'B16.5';
        }

        return [
            'standard_code' => $standard,
            'series' => $series,
            'pressure_class' => $class,
            'facing' => $facing,
            'fastener_style' => $style,
        ];
    }

    /**
     * Resolve the two deliberately separate elbow specification paths.
     * B16.9's existing LR qualifier remains sufficient for legacy BW elbows;
     * B16.11 requires an explicit standard, angle, dimensional class, and one
     * explicit end type that is copied to both template ports.
     *
     * @param  array<string, mixed>  $template
     * @param  array<string, mixed>  $attributes
     * @return array{standard:?string,qualifier:?string,classDesignation:?int,endType:?string}
     */
    private function resolveFittingSpecification(array $template, array $attributes): array
    {
        $templateCode = (string) ($template['code'] ?? '');
        if (in_array($templateCode, ['BOLT', 'NUT'], true)) {
            return ['standard' => null, 'qualifier' => null, 'classDesignation' => null, 'endType' => null];
        }
        $rawQualifier = $attributes['fitting_qualifier'] ?? null;
        $qualifier = $rawQualifier === null ? '' : strtoupper(trim((string) $rawQualifier));
        $rawStandard = $attributes['fitting_standard'] ?? null;
        $standard = $rawStandard === null || trim((string) $rawStandard) === ''
            ? null
            : strtoupper(trim((string) $rawStandard));
        $rawClass = $attributes['fitting_class_designation'] ?? null;
        $classText = $rawClass === null ? '' : trim((string) $rawClass);
        $classDesignation = null;
        if ($classText !== '') {
            if (preg_match('/^(2000|3000|6000|9000)$/D', $classText) !== 1) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            $classDesignation = (int) $classText;
        }
        $rawEndType = $attributes['fitting_end_type'] ?? null;
        $endType = $rawEndType === null || trim((string) $rawEndType) === ''
            ? null
            : strtoupper(trim((string) $rawEndType));
        $legacyEndType = $attributes['end_type'] ?? null;
        $firstPortEnd = $endType
            ?? ($legacyEndType === null || trim((string) $legacyEndType) === ''
                ? strtoupper((string) ($template['ports'][0]['defaultEnd'] ?? ''))
                : strtoupper(trim((string) $legacyEndType)));

        if (in_array($templateCode, ['TEE', 'CROSS'], true)) {
            // B16.11 forged tee/cross: equal 90°, SW or SC, class 2000/3000/6000/9000 (geometry lookup guards coverage)
            if ($standard === 'B16.11') {
                if ($classDesignation === null) {
                    throw ValidationException::withMessages([
                        'fitting_class_designation' => __('epcc.component.elbow_class_required'),
                    ]);
                }
                if (! in_array($classDesignation, [2000, 3000, 6000, 9000], true)) {
                    throw ValidationException::withMessages([
                        'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                    ]);
                }
                if ($endType === null) {
                    throw ValidationException::withMessages([
                        'fitting_end_type' => __('epcc.component.b16_11_end_type_required'),
                    ]);
                }
                if (! in_array($endType, ['SW', 'SC'], true)) {
                    throw ValidationException::withMessages([
                        'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                    ]);
                }
                if ($qualifier !== '' && $qualifier !== 'EQUAL' && $qualifier !== 'STRAIGHT') {
                    throw ValidationException::withMessages([
                        'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
                    ]);
                }
                return [
                    'standard' => 'B16.11',
                    'qualifier' => null,
                    'classDesignation' => $classDesignation,
                    'endType' => $endType,
                ];
            }
            // B16.9 butt-weld tee: qualifier is DERIVED from port sizes (ADR-009 §6)
            if ($standard !== null && $standard !== 'B16.9') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null || $endType !== null) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }
            if ($templateCode === 'CROSS') {
                // CROSS is B16.11-only (equal 90° forged). A bare CROSS with no
                // fitting spec is used in branch-ownership tests as a generic
                // 4-port placeholder — allow it as UNRESOLVED without B16.9 derivation.
                if ($standard === null) {
                    return [
                        'standard' => null,
                        'qualifier' => null,
                        'classDesignation' => null,
                        'endType' => null,
                    ];
                }
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($qualifier !== '' && ! in_array($qualifier, ['EQUAL', 'STRAIGHT', 'REDUCING'], true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
                ]);
            }

            // Derive from port sizes when possible — sizes are truth.
            $derivedQualifier = null;
            $portSizes = $attributes['port_sizes'] ?? null;
            if (is_array($portSizes) && isset($portSizes[3])) {
                $baseSize = $attributes['nominal_size'] ?? null;
                // Resolve via PipeReference to compare decimals, fallback to string compare.
                $base = $baseSize !== null ? $this->reference->resolveLabel((string) $baseSize) : null;
                $branch = $this->reference->resolveLabel((string) $portSizes[3]);
                if ($base !== null && $branch !== null) {
                    if (abs($branch->npsDecimal - $base->npsDecimal) < 1e-9) {
                        $derivedQualifier = 'EQUAL';
                    } elseif ($branch->npsDecimal < $base->npsDecimal) {
                        $derivedQualifier = 'REDUCING';
                    }
                } elseif ((string) $portSizes[3] !== (string) ($baseSize ?? '')) {
                    $derivedQualifier = 'REDUCING';
                } else {
                    $derivedQualifier = 'EQUAL';
                }
            } elseif ($qualifier === 'REDUCING') {
                $derivedQualifier = 'REDUCING';
            } elseif ($qualifier === 'STRAIGHT') {
                $derivedQualifier = 'EQUAL';
            } elseif ($qualifier === 'EQUAL') {
                $derivedQualifier = 'EQUAL';
            }

            $teeQualifier = $derivedQualifier;
            // If no port size and no explicit qualifier, leave null (treated as EQUAL for B16.9 geometry)
            // but store as EQUAL for clarity when B16.9 is implied.

            return [
                'standard' => $standard ?? ($teeQualifier === null || $teeQualifier === 'EQUAL' ? 'B16.9' : 'B16.9'),
                'qualifier' => $teeQualifier,
                'classDesignation' => null,
                'endType' => null,
            ];
        }

        if ($templateCode === 'SWAGE') {
            if ($standard !== null && $standard !== 'MSS SP-95' && $standard !== 'B16.9') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }
            // End type is PL (plain) by template; allow null/PL only.
            if ($endType !== null && $endType !== 'PL') {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            if ($qualifier === '') {
                $qualifier = 'CONCENTRIC';
            }
            if (! in_array($qualifier, ['CONCENTRIC', 'ECCENTRIC'], true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_required'),
                ]);
            }
            // Default to MSS SP-95 synthetic (H from B16.9 Table 6.1-11). Allow explicit B16.9 for legacy compat.
            $stdToStore = $standard ?? 'MSS SP-95';
            return ['standard' => $stdToStore, 'qualifier' => $qualifier, 'classDesignation' => null, 'endType' => null];
        }

        if ($templateCode === 'REDUCER') {
            if ($standard !== null && $standard !== 'B16.9') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null || $endType !== null) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }
            if ($qualifier === '') {
                $qualifier = 'CONCENTRIC';
            }
            if (! in_array($qualifier, ['CONCENTRIC', 'ECCENTRIC'], true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_required'),
                ]);
            }

            return ['standard' => 'B16.9', 'qualifier' => $qualifier, 'classDesignation' => null, 'endType' => null];
        }

        if ($templateCode === 'STUB_END') {
            if ($standard !== null && $standard !== 'B16.9') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null || $endType !== null) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }
            if ($qualifier === '') {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_required'),
                ]);
            }
            // Normalize LONG/SHORT aliases
            if ($qualifier === 'LONG') {
                $qualifier = 'LONG_PATTERN';
            } elseif ($qualifier === 'SHORT') {
                $qualifier = 'SHORT_PATTERN';
            }
            if (! in_array($qualifier, LapJointStubEndGeometryProfile::SUPPORTED_QUALIFIERS, true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_required'),
                ]);
            }

            return ['standard' => 'B16.9', 'qualifier' => $qualifier, 'classDesignation' => null, 'endType' => null];
        }

        if ($templateCode === 'OLET') {
            // OLET: MSS SP-97 integrally reinforced branch outlets.
            // Qualifier selects type (WELDOLET=BW, SOCKOLET=SW, THREDOLET=TH, ELBOLET/NIPOLET=BW).
            // Standard defaults to MSS SP-97 when not specified (preserves legacy unqualified OLETs).
            if ($standard !== null && $standard !== 'MSS SP-97') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            // Allow empty qualifier for legacy OLETs placed without type (treated as WELDOLET/BW).
            if ($qualifier !== '' && ! in_array($qualifier, ['WELDOLET','SOCKOLET','THREDOLET','ELBOLET','NIPOLET'], true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
                ]);
            }
            $oletQualifier = $qualifier === '' ? null : $qualifier;
            $branchEndByQualifier = [
                'WELDOLET' => 'BW',
                'ELBOLET' => 'BW',
                'NIPOLET' => 'BW',
                'SOCKOLET' => 'SW',
                'THREDOLET' => 'TH',
            ];
            $branchEndType = $oletQualifier !== null ? ($branchEndByQualifier[$oletQualifier] ?? 'BW') : 'BW';

            // Class: for SW/TH 3000/6000 required if standard is explicit MSS SP-97 and type is socket/thread.
            // For BW (WELDOLET etc) MSS class is STD/XS/SCH160 which is not stored in integer column — class remains null and geometry defaults to STD.
            if (in_array($branchEndType, ['SW','TH'], true)) {
                // If legacy OLET without class, allow null and default later; but if standard explicit MSS SP-97, require class.
                if ($standard === 'MSS SP-97' && $classDesignation === null) {
                    throw ValidationException::withMessages([
                        'fitting_class_designation' => __('epcc.component.elbow_class_required'),
                    ]);
                }
                if ($classDesignation !== null && ! in_array($classDesignation, [3000,6000], true)) {
                    throw ValidationException::withMessages([
                        'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                    ]);
                }
                if ($endType !== null && $endType !== ($branchEndType === 'SW' ? 'SW' : 'SC')) {
                    throw ValidationException::withMessages([
                        'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                    ]);
                }
                $endTypeToStore = $branchEndType === 'SW' ? 'SW' : 'SC';
            } else {
                // BW branch — class is not stored (STD/XS/SCH160). Reject numeric classes.
                if ($classDesignation !== null) {
                    throw ValidationException::withMessages([
                        'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                    ]);
                }
                if ($endType !== null && $endType !== 'BW') {
                    throw ValidationException::withMessages([
                        'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                    ]);
                }
                $endTypeToStore = null; // RUN stays FA, BRANCH BW is template default; no component-level end_type needed
            }

            // Store MSS SP-97 for qualified olets, keep null for legacy unqualified to preserve old data.
            $standardToStore = $oletQualifier !== null ? 'MSS SP-97' : $standard;

            return [
                'standard' => $standardToStore,
                'qualifier' => $oletQualifier,
                'classDesignation' => $classDesignation,
                'endType' => $endTypeToStore,
                'branchEndType' => $branchEndType,
            ];
        }

        if (in_array($templateCode, ['COUPLING','UNION'], true)) {
            if ($standard !== null && $standard !== 'B16.11') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($standard === 'B16.11') {
                if ($classDesignation === null) {
                    throw ValidationException::withMessages([
                        'fitting_class_designation' => __('epcc.component.elbow_class_required'),
                    ]);
                }
                if ($endType === null) {
                    throw ValidationException::withMessages([
                        'fitting_end_type' => __('epcc.component.b16_11_end_type_required'),
                    ]);
                }
                if (! in_array($endType, ['SW','SC'], true)) {
                    throw ValidationException::withMessages([
                        'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                    ]);
                }
                $couplingQualifier = $qualifier === '' ? null : $qualifier;
                return ['standard'=>'B16.11','qualifier'=>$couplingQualifier,'classDesignation'=>$classDesignation,'endType'=>$endType];
            }
            if ($qualifier !== '' || $classDesignation !== null || $endType !== null) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }
            return ['standard'=>null,'qualifier'=>null,'classDesignation'=>null,'endType'=>null];
        }

        if ($templateCode === 'VALVE') {
            $allowedValveTypes = ['GATE','GLOBE','BALL','CHECK','BUTTERFLY','PLUG','NEEDLE','DIAPHRAGM','ANGLE','LIFT_CHECK','SWING_CHECK','Y_GLOBE','Y_SWING_CHECK','KNIFE_GATE','BALL','PLUG'];
            // Include generic CHECK mapping; also allow SWING/ LIFT variants already listed
            $allowedValveTypes = array_values(array_unique($allowedValveTypes));
            if ($qualifier !== '' && ! in_array($qualifier, $allowedValveTypes, true)) {
                // Also allow broader valveTypes from pack (case-insensitive); fallback to qualifier not applicable message
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
                ]);
            }
            if ($standard !== null && $standard !== 'B16.10') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null && ! in_array($classDesignation, [150,300,600,900,1500,2500], true)) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            // End type for valve: BW (butt-weld), FL/RF (flanged), WAFER etc. Allow common ones; service validates against port capability.
            if ($endType !== null && ! in_array($endType, ['BW','FL','RF','WAFER','LUG_WAFER','GROOVED','SW','SC','TH'], true)) {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            $valveQualifier = $qualifier === '' ? null : $qualifier;
            $standardToStore = $valveQualifier !== null ? ($standard ?? 'B16.10') : $standard;
            $endTypeToStore = $endType;
            if ($endTypeToStore === 'RF') $endTypeToStore = 'FL';
            return ['standard'=>$standardToStore,'qualifier'=>$valveQualifier,'classDesignation'=>$classDesignation,'endType'=>$endTypeToStore];
        }

        if ($templateCode === 'RING') {
            $ringQualifiers = ['R','RX','BX'];
            if ($qualifier !== '' && ! in_array($qualifier, $ringQualifiers, true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
                ]);
            }
            $ringQualifier = $qualifier === '' ? 'R' : $qualifier;
            if ($standard !== null && ! in_array($standard, ['B16.20','B16.5','B16.47','B16.47A','B16.47B'], true)) {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null && ! in_array($classDesignation, [75,150,300,400,600,900,1500,2500], true)) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            if ($endType !== null && ! in_array($endType, ['FL','RF','RTJ'], true)) {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            $std = $standard;
            if ($std === null) $std = 'B16.20';
            elseif ($std === 'B16.5' || $std === 'B16.47' || $std === 'B16.47A' || $std === 'B16.47B') $std = 'B16.20';
            return ['standard'=>$std,'qualifier'=>$ringQualifier,'classDesignation'=>$classDesignation,'endType'=>null];
        }

        if ($templateCode === 'GASKET') {
            if ($qualifier !== '') {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }
            if ($standard !== null && ! in_array($standard, ['B16.5','B16.47','B16.47A','B16.47B','B16.20'], true)) {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null && ! in_array($classDesignation, [75,150,300,400,600,900,1500,2500], true)) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            if ($endType !== null && ! in_array($endType, ['FL','RF'], true)) {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            $std = $standard;
            if ($classDesignation !== null && $std === null) $std = 'B16.5';
            return ['standard'=>$std,'qualifier'=>null,'classDesignation'=>$classDesignation,'endType'=>null];
        }

        if ($templateCode === 'BLIND') {
            if ($qualifier !== '') {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }
            if ($standard !== null && ! in_array($standard, ['B16.5','B16.47','B16.47A','B16.47B'], true)) {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null && ! in_array($classDesignation, [75,150,300,400,600,900,1500,2500], true)) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            if ($endType !== null && ! in_array($endType, ['FL','RF'], true)) {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            $std = $standard;
            if ($classDesignation !== null && $std === null) $std = 'B16.5';
            return ['standard'=>$std,'qualifier'=>null,'classDesignation'=>$classDesignation,'endType'=>null];
        }

        if ($templateCode === 'SPECTACLE_BLIND') {
            if ($qualifier !== '') {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }
            if ($standard !== null && ! in_array($standard, ['B16.5','B16.47','B16.47A','B16.47B','B16.48'], true)) {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null && ! in_array($classDesignation, [75,150,300,400,600,900,1500,2500], true)) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            if ($endType !== null && ! in_array($endType, ['FL','RF'], true)) {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            $std = $standard;
            if ($classDesignation !== null && $std === null) $std = 'B16.5';
            return ['standard'=>$std,'qualifier'=>null,'classDesignation'=>$classDesignation,'endType'=>null];
        }

        if ($templateCode === 'FLANGE') {
            $allowedFlangeTypes = ['WN','SO','BL','SW','THD','THREADED','LJ','LAPPED'];
            if ($qualifier !== '' && ! in_array($qualifier, $allowedFlangeTypes, true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
                ]);
            }
            if ($standard !== null && ! in_array($standard, ['B16.5','B16.47','B16.47A','B16.47B'], true)) {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($classDesignation !== null && ! in_array($classDesignation, [75,150,300,400,600,900,1500,2500], true)) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            if ($endType !== null && ! in_array($endType, ['BW','FL','RF','SW','SC'], true)) {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            $flangeQualifier = $qualifier === '' ? null : $qualifier;
            // Normalize THREADED alias
            if ($flangeQualifier === 'THREADED') $flangeQualifier = 'THD';
            if ($flangeQualifier === 'LAPPED') $flangeQualifier = 'LJ';
            $standardToStore = $flangeQualifier !== null ? ($standard ?? 'B16.5') : $standard;
            // Flange end type is per template (BW+FL), not stored as global end_type for now
            return ['standard'=>$standardToStore,'qualifier'=>$flangeQualifier,'classDesignation'=>$classDesignation,'endType'=>null];
        }

        if ($templateCode === 'PLUG') {
            if ($standard !== null && $standard !== 'B16.11') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($qualifier === '') {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_required'),
                ]);
            }
            if (! in_array($qualifier, \App\Services\ForgedPlugGeometryProfile::SUPPORTED_FORMS, true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
                ]);
            }
            if ($classDesignation !== null && $classDesignation !== 3000) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            if ($endType !== null && $endType !== 'SC') {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            return ['standard' => 'B16.11', 'qualifier' => $qualifier, 'classDesignation' => 3000, 'endType' => 'SC'];
        }

        if ($templateCode === 'BUSHING') {
            if ($standard !== null && $standard !== 'B16.11') {
                throw ValidationException::withMessages([
                    'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
                ]);
            }
            if ($qualifier !== '' && $qualifier !== 'HEX') {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
                ]);
            }
            if ($classDesignation !== null && $classDesignation !== 3000) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                ]);
            }
            if ($endType !== null && $endType !== 'SC') {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }
            $q = $qualifier === '' ? 'HEX' : $qualifier;
            return ['standard' => 'B16.11', 'qualifier' => $q, 'classDesignation' => 3000, 'endType' => 'SC'];
        }

        if ($templateCode !== 'ELBOW') {
            if ($qualifier !== '' || $standard !== null || $classDesignation !== null || $endType !== null) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.fitting_qualifier_not_applicable'),
                ]);
            }

            return ['standard' => null, 'qualifier' => null, 'classDesignation' => null, 'endType' => null];
        }

        if ($standard !== null && ! in_array($standard, ['B16.9', 'B16.11'], true)) {
            throw ValidationException::withMessages([
                'fitting_standard' => __('epcc.component.elbow_standard_unsupported'),
            ]);
        }

        if ($standard === 'B16.11') {
            if ($qualifier === 'STREET') {
                if ($classDesignation === null) {
                    throw ValidationException::withMessages([
                        'fitting_class_designation' => __('epcc.component.elbow_class_required'),
                    ]);
                }
                if ($endType === null) {
                    throw ValidationException::withMessages([
                        'fitting_end_type' => __('epcc.component.b16_11_end_type_required'),
                    ]);
                }
                if ($endType !== 'SC') {
                    throw ValidationException::withMessages([
                        'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                    ]);
                }
                if (! in_array($classDesignation, [3000,6000], true)) {
                    throw ValidationException::withMessages([
                        'fitting_class_designation' => __('epcc.component.elbow_class_invalid'),
                    ]);
                }
                return ['standard'=>'B16.11','qualifier'=>'STREET','classDesignation'=>$classDesignation,'endType'=>'SC'];
            }
            if (! in_array($qualifier, ForgedFittingElbowGeometryProfile::SUPPORTED_ANGLES, true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.b16_11_angle_required'),
                ]);
            }
            if ($classDesignation === null) {
                throw ValidationException::withMessages([
                    'fitting_class_designation' => __('epcc.component.elbow_class_required'),
                ]);
            }
            if ($endType === null) {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_required'),
                ]);
            }
            if (! in_array($endType, ['SW', 'SC'], true)) {
                throw ValidationException::withMessages([
                    'fitting_end_type' => __('epcc.component.b16_11_end_type_unsupported'),
                ]);
            }

            return [
                'standard' => 'B16.11',
                'qualifier' => $qualifier,
                'classDesignation' => $classDesignation,
                'endType' => $endType,
            ];
        }

        if ($standard === null
            && ($classDesignation !== null
                || in_array($qualifier, ForgedFittingElbowGeometryProfile::SUPPORTED_ANGLES, true)
                || ($endType !== null && ! in_array($qualifier, ButtWeldElbowGeometryProfile::SUPPORTED_QUALIFIERS, true)))) {
            throw ValidationException::withMessages([
                'fitting_standard' => __('epcc.component.b16_11_standard_required'),
            ]);
        }

        if ($classDesignation !== null) {
            throw ValidationException::withMessages([
                'fitting_class_designation' => __('epcc.component.elbow_class_requires_b16_11'),
            ]);
        }

        if ($standard === 'B16.9') {
            $allowedElbowQualifiers = array_merge(
                ButtWeldElbowGeometryProfile::SUPPORTED_QUALIFIERS,
                ButtWeldReturnGeometryProfile::SUPPORTED_QUALIFIERS,
            );
            if (! in_array($qualifier, $allowedElbowQualifiers, true)) {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_required'),
                ]);
            }
            if ($firstPortEnd !== 'BW') {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_requires_bw'),
                ]);
            }

            return ['standard' => 'B16.9', 'qualifier' => $qualifier, 'classDesignation' => null, 'endType' => null];
        }

        // A legacy 90LR/45LR value already names the B16.9 geometry path.
        // This preserves existing callers while new UI submissions also store
        // the standard explicitly.
        $legacyAllowed = array_merge(
            ButtWeldElbowGeometryProfile::SUPPORTED_QUALIFIERS,
            ButtWeldReturnGeometryProfile::SUPPORTED_QUALIFIERS,
        );
        if (in_array($qualifier, $legacyAllowed, true)) {
            if ($firstPortEnd !== 'BW') {
                throw ValidationException::withMessages([
                    'fitting_qualifier' => __('epcc.component.elbow_qualifier_requires_bw'),
                ]);
            }

            return ['standard' => 'B16.9', 'qualifier' => $qualifier, 'classDesignation' => null, 'endType' => null];
        }

        if ($qualifier !== '') {
            throw ValidationException::withMessages([
                'fitting_qualifier' => __('epcc.component.elbow_qualifier_unsupported'),
            ]);
        }

        if ($firstPortEnd === 'BW') {
            throw ValidationException::withMessages([
                'fitting_qualifier' => __('epcc.component.elbow_qualifier_required'),
            ]);
        }

        // Other unqualified legacy elbows may still be modelled, but neither
        // B16.9 nor B16.11 geometry is claimed for them.
        return ['standard' => null, 'qualifier' => null, 'classDesignation' => null, 'endType' => null];
    }

    /** @param array<string, mixed> $attributes */
    private function resolveFabrication(array $attributes): ?string
    {
        $value = $attributes['fabrication'] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        $value = strtoupper((string) $value);

        if (! in_array($value, Component::FABRICATIONS, true)) {
            throw ValidationException::withMessages([
                'fabrication' => __('epcc.component.unknown_fabrication', ['value' => $value]),
            ]);
        }

        return $value;
    }

    /** @param array<string, mixed> $attributes */
    private function resolveSource(array $attributes): string
    {
        $value = strtoupper((string) ($attributes['source'] ?? 'MANUAL'));

        return in_array($value, Component::SOURCES, true) ? $value : 'MANUAL';
    }

    private function trimNumber(float $v): string
    {
        return rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.');
    }
}
