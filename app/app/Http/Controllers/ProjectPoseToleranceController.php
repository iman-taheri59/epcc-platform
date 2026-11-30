<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\ProjectPoseToleranceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Project-scoped, per-type engineering acceptance tolerances (S2, ADR-061 §5).
 *
 * Without a rule the diagnostic stays UNASSESSED; with a rule it becomes PASS/FAIL.
 * Every row carries an explicit source citation (e.g. B31.3 para 328.4.3).
 */
final class ProjectPoseToleranceController extends Controller
{
    public function __construct(
        private readonly ProjectPoseToleranceService $tolerances,
    ) {}

    public function upsert(Request $request, string $projectCode): RedirectResponse
    {
        $lang = $request->query('lang') === 'fa' ? 'fa' : 'en';
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        $data = $request->validate([
            'diagnostic_type' => ['required', 'string', 'in:TWO_PORT,BRANCH_BETA,BRANCH_STATION,HOST_SURFACE,WALL_SURFACE'],
            'source_ref' => ['required', 'string', 'max:256'],
            'source_edition' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'max_gap_mm' => ['nullable', 'numeric', 'gt:0'],
            'max_axis_deviation_deg' => ['nullable', 'numeric', 'gt:0'],
            'max_beta_delta_deg' => ['nullable', 'numeric', 'gt:0'],
            'max_station_overrun_mm' => ['nullable', 'numeric', 'gt:0'],
            'max_point_to_axis_mm' => ['nullable', 'numeric', 'gt:0'],
            'max_station_delta_mm' => ['nullable', 'numeric', 'gt:0'],
            'max_radial_residual_mm' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $toleranceKeys = [
            'max_gap_mm',
            'max_axis_deviation_deg',
            'max_beta_delta_deg',
            'max_station_overrun_mm',
            'max_point_to_axis_mm',
            'max_station_delta_mm',
            'max_radial_residual_mm',
        ];
        $tolerances = [];
        foreach ($toleranceKeys as $k) {
            if (array_key_exists($k, $data)) {
                $tolerances[$k] = $data[$k];
            }
        }

        try {
            $this->tolerances->upsert(
                $project,
                $user,
                $data['diagnostic_type'],
                $tolerances,
                $data['source_ref'],
                $data['source_edition'] ?? null,
                $data['notes'] ?? null,
                $lang,
            );
        } catch (ValidationException $e) {
            return redirect($this->backTo($projectCode, $lang, $request))
                ->withInput()
                ->withErrors($e->errors());
        }

        return redirect($this->backTo($projectCode, $lang, $request))
            ->with('status', $lang === 'fa'
                ? 'تلرانس '.$data['diagnostic_type'].' ثبت شد.'
                : 'Tolerance '.$data['diagnostic_type'].' saved.');
    }

    public function destroy(Request $request, string $projectCode, string $diagnosticType): RedirectResponse
    {
        $lang = $request->query('lang') === 'fa' ? 'fa' : 'en';
        $user = $request->user();
        $project = $this->resolveProject($user, $projectCode);

        try {
            $this->tolerances->delete($project, $user, $diagnosticType, $lang);
        } catch (ValidationException $e) {
            return redirect($this->backTo($projectCode, $lang, $request))
                ->withErrors($e->errors());
        }

        return redirect($this->backTo($projectCode, $lang, $request))
            ->with('status', $lang === 'fa'
                ? 'تلرانس '.$diagnosticType.' حذف شد.'
                : 'Tolerance '.$diagnosticType.' removed.');
    }

    private function backTo(string $projectCode, string $lang, Request $request): string
    {
        $query = ['lang' => $lang];
        if ($request->has('sid')) {
            $query['sid'] = $request->query('sid');
        }
        // Return to piping model if line_id present, otherwise project page
        $lineId = $request->input('piping_line_id') ?? $request->query('line');
        if (is_string($lineId) && $lineId !== '') {
            return "/projects/{$projectCode}/piping/{$lineId}/model?".http_build_query($query);
        }
        return "/projects/{$projectCode}?".http_build_query($query);
    }

    private function resolveProject($user, string $projectCode): Project
    {
        $project = Project::where('code', $projectCode)->first();
        abort_if($project === null, 404);
        $participates = $project->owner_company_id === $user->company_id
            || DB::table('project_company')
                ->where('project_id', $project->id)
                ->where('company_id', $user->company_id)
                ->exists();
        abort_if(! $participates || $user->membershipFor($project->id) === null, 404);
        return $project;
    }
}
