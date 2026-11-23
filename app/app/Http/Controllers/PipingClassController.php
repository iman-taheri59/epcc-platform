<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PipingClass;
use App\Models\Project;
use App\Services\PipingClassService;
use App\Support\Piping\BranchConnectionType;
use App\Support\Piping\BranchReinforcement;
use App\Support\Piping\FluidServiceCategory;
use App\Support\Piping\P2pKind;
use App\Support\Piping\PipingRuleKind;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * P-31 PMS authoring UI — Draft-only, project-bound, tenant-checked.
 * P1 backend already exists (ADR-008); this controller only exposes it
 * without duplicating EXCLUDE/gap/pad logic — the service is the authority.
 */
final class PipingClassController extends Controller
{
    public function __construct(
        private readonly PipingClassService $classes,
        private readonly TenantContext $tenant,
    ) {}

    public function index(Request $request, string $projectCode): View
    {
        $lang = $this->lang($request);
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        [$items, $canManage] = $this->tenant->runAs(
            $user->company_id,
            fn (): array => [
                PipingClass::where('project_id', $project->id)->orderBy('code')->get(),
                $user->company_id === $project->owner_company_id && $project->archived_at === null,
            ],
            $project->id,
        );

        return view('piping.classes.index', [
            'lang' => $lang,
            'dir' => $lang === 'fa' ? 'rtl' : 'ltr',
            'user' => $user,
            'project' => $project,
            'classes' => $items,
            'canManage' => $canManage,
        ]);
    }

    public function show(Request $request, string $projectCode, string $classId): View
    {
        $lang = $this->lang($request);
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        [$klass, $rules, $branchRules, $canManage] = $this->tenant->runAs(
            $user->company_id,
            function () use ($project, $classId, $user): array {
                $k = PipingClass::where('project_id', $project->id)->whereKey($classId)->firstOrFail();
                return [
                    $k,
                    $k->rules()->orderByRaw('lower(dn_range) ASC, rule_kind ASC')->get(),
                    $k->branchRules()->orderByRaw('lower(header_range) ASC, lower(branch_range) ASC')->get(),
                    $user->company_id === $project->owner_company_id && $project->archived_at === null && ! $k->isPublished(),
                ];
            },
            $project->id,
        );

        return view('piping.classes.show', [
            'lang' => $lang,
            'dir' => $lang === 'fa' ? 'rtl' : 'ltr',
            'user' => $user,
            'project' => $project,
            'klass' => $klass,
            'rules' => $rules,
            'branchRules' => $branchRules,
            'canManage' => $canManage,
            'ruleKinds' => PipingRuleKind::ALL,
            'branchTypes' => BranchConnectionType::ALL,
            'p2pKinds' => P2pKind::ALL,
            'reinforcements' => BranchReinforcement::ALL,
            'fluidCategories' => FluidServiceCategory::ALL,
        ]);
    }

    public function store(Request $request, string $projectCode): RedirectResponse
    {
        $lang = $this->lang($request);
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_fa' => ['required', 'string', 'max:120'],
            'span_from' => ['required', 'integer', 'min:1'],
            'span_to' => ['required', 'integer', 'min:2'],
        ]);

        try {
            $klass = $this->tenant->runAs(
                $user->company_id,
                fn () => $this->classes->create($project, $user, $data['code'], $data['name_en'], $data['name_fa'], (int) $data['span_from'], (int) $data['span_to'], $lang),
                $project->id,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect("/projects/{$projectCode}/piping/classes/{$klass->id}?lang={$lang}")
            ->with('status', __('piping_class.created'));
    }

    public function updateDesignBasis(Request $request, string $projectCode, string $classId): RedirectResponse
    {
        $lang = $this->lang($request);
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        $data = $request->validate([
            'design_pressure_mpa' => ['required', 'numeric', 'gt:0'],
            'design_temperature_c' => ['required', 'numeric'],
        ]);

        $klass = $this->tenant->runAs(
            $user->company_id,
            fn () => PipingClass::where('project_id', $project->id)->whereKey($classId)->firstOrFail(),
            $project->id,
        );

        try {
            $this->tenant->runAs(
                $user->company_id,
                fn () => $this->classes->setDesignBasis($project, $user, $klass, (float) $data['design_pressure_mpa'], (float) $data['design_temperature_c'], $lang),
                $project->id,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect("/projects/{$projectCode}/piping/classes/{$classId}?lang={$lang}")
            ->with('status', __('piping_class.design_basis_saved'));
    }

    public function updateFluidService(Request $request, string $projectCode, string $classId): RedirectResponse
    {
        $lang = $this->lang($request);
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        $data = $request->validate([
            'fluid_service_category' => ['required', 'string'],
        ]);

        $klass = $this->tenant->runAs(
            $user->company_id,
            fn () => PipingClass::where('project_id', $project->id)->whereKey($classId)->firstOrFail(),
            $project->id,
        );

        try {
            $this->tenant->runAs(
                $user->company_id,
                fn () => $this->classes->setFluidServiceCategory($project, $user, $klass, $data['fluid_service_category'], $lang),
                $project->id,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect("/projects/{$projectCode}/piping/classes/{$classId}?lang={$lang}")
            ->with('status', __('piping_class.fluid_saved'));
    }

    public function storeRule(Request $request, string $projectCode, string $classId): RedirectResponse
    {
        $lang = $this->lang($request);
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        $data = $request->validate([
            'rule_kind' => ['required', 'string'],
            'dn_from' => ['required', 'integer', 'min:1'],
            'dn_to' => ['required', 'integer', 'min:2'],
            'value_json' => ['required', 'string'],
            'note_en' => ['nullable', 'string', 'max:500'],
            'note_fa' => ['nullable', 'string', 'max:500'],
        ]);

        $klass = $this->tenant->runAs(
            $user->company_id,
            fn () => PipingClass::where('project_id', $project->id)->whereKey($classId)->firstOrFail(),
            $project->id,
        );

        $value = json_decode($data['value_json'], true);
        if (! is_array($value)) {
            return back()->withErrors(['value_json' => __('piping_class.invalid_json')])->withInput();
        }

        try {
            $this->tenant->runAs(
                $user->company_id,
                fn () => $this->classes->addRule($project, $user, $klass, $data['rule_kind'], (int) $data['dn_from'], (int) $data['dn_to'], $value, $lang, $data['note_en'] ?? null, $data['note_fa'] ?? null),
                $project->id,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect("/projects/{$projectCode}/piping/classes/{$classId}?lang={$lang}#rules")
            ->with('status', __('piping_class.rule_added'));
    }

    public function storeBranchRule(Request $request, string $projectCode, string $classId): RedirectResponse
    {
        $lang = $this->lang($request);
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        $data = $request->validate([
            'header_from' => ['required', 'integer', 'min:1'],
            'header_to' => ['required', 'integer', 'min:2'],
            'branch_from' => ['required', 'integer', 'min:1'],
            'branch_to' => ['required', 'integer', 'min:2'],
            'component_type' => ['required', 'string'],
            'p2p_kind' => ['nullable', 'string'],
            'reinforcement' => ['required', 'string'],
            'pad_thickness' => ['nullable', 'numeric'],
            'priority' => ['nullable', 'integer'],
            'value_json' => ['nullable', 'string'],
        ]);

        $klass = $this->tenant->runAs(
            $user->company_id,
            fn () => PipingClass::where('project_id', $project->id)->whereKey($classId)->firstOrFail(),
            $project->id,
        );

        $value = null;
        if (($data['value_json'] ?? '') !== '' && $data['value_json'] !== null) {
            $decoded = json_decode($data['value_json'], true);
            if (! is_array($decoded)) {
                return back()->withErrors(['value_json' => __('piping_class.invalid_json')])->withInput();
            }
            $value = $decoded;
        }

        try {
            $this->tenant->runAs(
                $user->company_id,
                fn () => $this->classes->addBranchRule(
                    $project, $user, $klass,
                    (int) $data['header_from'], (int) $data['header_to'],
                    (int) $data['branch_from'], (int) $data['branch_to'],
                    $data['component_type'], $lang,
                    ($data['p2p_kind'] ?? null) ?: null,
                    $data['reinforcement'],
                    ($data['pad_thickness'] ?? null) !== null && ($data['pad_thickness'] ?? null) !== '' ? (float) ($data['pad_thickness'] ?? null) : null,
                    $value,
                    null,
                    isset($data['priority']) && $data['priority'] !== null && $data['priority'] !== '' ? (int) $data['priority'] : 0,
                ),
                $project->id,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect("/projects/{$projectCode}/piping/classes/{$classId}?lang={$lang}#branch")
            ->with('status', __('piping_class.branch_added'));
    }

    public function publish(Request $request, string $projectCode, string $classId): RedirectResponse
    {
        $lang = $this->lang($request);
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        $klass = $this->tenant->runAs(
            $user->company_id,
            fn () => PipingClass::where('project_id', $project->id)->whereKey($classId)->firstOrFail(),
            $project->id,
        );

        try {
            $this->tenant->runAs(
                $user->company_id,
                fn () => $this->classes->publish($project, $user, $klass, $lang),
                $project->id,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect("/projects/{$projectCode}/piping/classes/{$classId}?lang={$lang}")
            ->with('status', __('piping_class.published'));
    }

    private function resolveProject($user, string $projectCode): Project
    {
        $project = Project::where('code', $projectCode)->first();
        abort_if($project === null, 404);
        $participates = $project->owner_company_id === $user->company_id
            || DB::table('project_company')->where('project_id', $project->id)->where('company_id', $user->company_id)->exists();
        abort_if(! $participates || $user->membershipFor($project->id) === null, 404);
        return $project;
    }

    private function lang(Request $request): string
    {
        return $request->query('lang') === 'en' ? 'en' : 'fa';
    }
}
