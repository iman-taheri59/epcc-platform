<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\EquipmentNozzle;
use App\Models\PipingClass;
use App\Models\PipingLine;
use App\Models\Project;
use App\Models\Subsystem;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\AuthSeeder;
use Database\Seeders\EpccDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\ApprovedPmsClassFixture;
use Tests\TestCase;

/**
 * ADR-010 §3 — line endpoints as nozzle FKs (P2).
 *
 * A line used to start and end at free text. Now it can land on a real
 * nozzle. The two layers are independent: from_nozzle_id / to_nozzle_id hold
 * the FK when the engineer knows the equipment; from_ref / to_ref remain for
 * "future package X" and for legacy rows. A nozzle FK clears the matching
 * free-text column so the two cannot diverge.
 */
final class PipingLineEquipmentEndpointTest extends TestCase
{
    private TenantContext $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate:fresh', ['--force' => true]);
        $this->seed(EpccDemoSeeder::class);
        $this->seed(AuthSeeder::class);
        $this->tenant = app(TenantContext::class);
    }

    private function project(): Project
    {
        return Project::where('code', 'PH-14')->firstOrFail();
    }

    private function otherProject(): Project
    {
        return Project::where('code', 'BB-2')->firstOrFail();
    }

    private function user(string $email): User
    {
        return $this->tenant->forIdentityLookup(fn () => User::where('email', $email)->firstOrFail());
    }

    private function pm(): User
    {
        return $this->user('rezaei@pars.example');
    }

    private function owner(): User
    {
        return $this->user('karimi@nioc.example');
    }

    private function subsystem(): Subsystem
    {
        return $this->tenant->runAs(
            $this->project()->owner_company_id,
            fn () => Subsystem::where('project_id', $this->project()->id)->orderBy('code')->firstOrFail(),
            $this->project()->id,
        );
    }

    private function ensurePipingReady(): PipingClass
    {
        $project = $this->project();
        $owner = $this->owner();

        return $this->tenant->runAs(
            $project->owner_company_id,
            function () use ($project, $owner): PipingClass {
                app(\App\Services\PipingLineService::class)->configFor($project)->update([
                    'services' => ['P', 'HC'],
                    'coatings' => ['CT1'],
                ]);

                $class = PipingClass::firstOrCreate(
                    ['project_id' => $project->id, 'code' => 'A1'],
                    ['company_id' => $project->owner_company_id, 'description_en' => 'CS 150#'],
                );

                return ApprovedPmsClassFixture::ensure($project, $owner, $class);
            },
            $project->id,
        );
    }

    /** @return array{equipment: Equipment, nozzle: EquipmentNozzle} */
    private function equipmentWithNozzle(string $tag = 'V-101', string $nozzleTag = 'N-1', array $nozzleOverrides = []): array
    {
        $project = $this->project();
        $pm = $this->pm();

        $equipment = $this->tenant->runAs($pm->company_id, function () use ($project, $pm, $tag): Equipment {
            DB::select("SELECT set_config('epcc.result_actor_id', ?, true)", [$pm->id]);

            return Equipment::create([
                'id' => (string) Str::uuid(),
                'project_id' => $project->id,
                'company_id' => $pm->company_id,
                'subsystem_id' => $this->subsystem()->id,
                'tag_number' => $tag,
                'equipment_type' => 'VESSEL',
                'name_en' => 'Vessel '.$tag,
                'name_fa' => 'مخزن '.$tag,
                'state' => 'PLANNED',
                'created_by' => $pm->id,
            ]);
        }, $project->id);

        $nozzle = $this->tenant->runAs($pm->company_id, function () use ($project, $pm, $equipment, $nozzleTag, $nozzleOverrides): EquipmentNozzle {
            return app(\App\Services\EquipmentService::class)->addNozzle($project, $pm, $equipment->id, array_merge([
                'tag' => $nozzleTag,
                'nozzle_type' => 'PROCESS',
                'nps_label' => '6"',
                'end_type' => 'FL',
                'rating' => 'CL150',
                'facing' => 'RF',
            ], $nozzleOverrides));
        }, $project->id);

        return ['equipment' => $equipment, 'nozzle' => $nozzle];
    }

    /** @return array{equipment: Equipment, nozzle: EquipmentNozzle} */
    private function equipmentWithNozzleAs(User $actor, string $tag = 'V-101', string $nozzleTag = 'N-1', array $nozzleOverrides = []): array
    {
        $project = $this->project();

        $equipment = $this->tenant->runAs($actor->company_id, function () use ($project, $actor, $tag): Equipment {
            DB::select("SELECT set_config('epcc.result_actor_id', ?, true)", [$actor->id]);

            return Equipment::create([
                'id' => (string) Str::uuid(),
                'project_id' => $project->id,
                'company_id' => $actor->company_id,
                'subsystem_id' => $this->subsystem()->id,
                'tag_number' => $tag,
                'equipment_type' => 'VESSEL',
                'name_en' => 'Vessel '.$tag,
                'name_fa' => 'مخزن '.$tag,
                'state' => 'PLANNED',
                'created_by' => $actor->id,
            ]);
        }, $project->id);

        $nozzle = $this->tenant->runAs($actor->company_id, function () use ($project, $actor, $equipment, $nozzleTag, $nozzleOverrides): EquipmentNozzle {
            return app(\App\Services\EquipmentService::class)->addNozzle($project, $actor, $equipment->id, array_merge([
                'tag' => $nozzleTag,
                'nozzle_type' => 'PROCESS',
                'nps_label' => '6"',
                'end_type' => 'FL',
                'rating' => 'CL150',
                'facing' => 'RF',
            ], $nozzleOverrides));
        }, $project->id);

        return ['equipment' => $equipment, 'nozzle' => $nozzle];
    }

    private function nozzleOnOtherProject(): EquipmentNozzle
    {
        $other = $this->otherProject();
        // Pars (rezaei) IS a contractor on BB-2; Arvand (hosseini) is only on KISH-1 and would hit RLS.
        $pm = $this->pm();

        $facility = $this->tenant->runAs($pm->company_id, function () use ($other, $pm) {
            DB::select("SELECT set_config('epcc.result_actor_id', ?, true)", [$pm->id]);

            $fac = \App\Models\Facility::create([
                'id' => (string) Str::uuid(),
                'project_id' => $other->id,
                'company_id' => $pm->company_id,
                'code' => 'BB-PL-99',
                'name_en' => 'BB-2 plant',
                'name_fa' => 'واحد BB-2',
                'kind' => \App\Support\FacilityKind::PLANT,
            ]);

            $system = \App\Models\System::create([
                'id' => (string) Str::uuid(),
                'project_id' => $other->id,
                'company_id' => $pm->company_id,
                'code' => 'BB-SYS-99',
                'name_en' => 'Foreign system',
                'name_fa' => 'سیستم بیگانه',
            ]);

            $sub = Subsystem::create([
                'id' => (string) Str::uuid(),
                'project_id' => $other->id,
                'company_id' => $pm->company_id,
                'facility_id' => $fac->id,
                'system_id' => $system->id,
                'code' => 'BB-SUB-99',
                'name_en' => 'Foreign subsystem',
                'name_fa' => 'زیرسیستم بیگانه',
                'discipline' => 'PIPING',
            ]);

            $equipment = Equipment::create([
                'id' => (string) Str::uuid(),
                'project_id' => $other->id,
                'company_id' => $pm->company_id,
                'subsystem_id' => $sub->id,
                'tag_number' => 'V-999',
                'equipment_type' => 'VESSEL',
                'name_en' => 'Foreign vessel',
                'name_fa' => 'مخزن بیگانه',
                'state' => 'PLANNED',
                'created_by' => $pm->id,
            ]);

            $nozzle = app(\App\Services\EquipmentService::class)->addNozzle($other, $pm, $equipment->id, [
                'tag' => 'N-99',
                'nozzle_type' => 'PROCESS',
                'nps_label' => '6"',
                'end_type' => 'FL',
                'rating' => 'CL150',
            ]);

            return $nozzle;
        }, $other->id);

        return $facility;
    }

    public function test_creating_a_line_with_a_nozzle_fk_shows_in_register_and_clears_free_text(): void
    {
        $project = $this->project();
        $owner = $this->owner();
        $class = $this->ensurePipingReady();
        ['nozzle' => $nozzle] = $this->equipmentWithNozzle('V-101', 'N-1');

        $this->actingAs($owner)->post("/projects/{$project->code}/piping?lang=en", [
            'subsystem_id' => $this->subsystem()->id,
            'nominal_size' => '6',
            'service_code' => 'P',
            'piping_class_id' => $class->id,
            'from_nozzle_id' => $nozzle->id,
            'from_ref' => 'should be cleared',
            'to_ref' => 'field stub',
        ])->assertRedirect();

        $line = $this->tenant->runAs($owner->company_id, fn () => PipingLine::where('project_id', $project->id)->orderByDesc('created_at')->firstOrFail(), $project->id);

        $this->assertSame($nozzle->id, $line->from_nozzle_id);
        $this->assertNull($line->from_ref, 'Nozzle FK must clear matching free text.');
        $this->assertSame('field stub', $line->to_ref);
        $this->assertNull($line->to_nozzle_id);

        // Register renders the nozzle.
        $this->actingAs($owner)->get("/projects/{$project->code}/piping?lang=en")
            ->assertOk()
            ->assertSee('V-101:N-1');
    }

    public function test_updating_endpoints_to_a_nozzle_clears_the_old_free_text(): void
    {
        $project = $this->project();
        $owner = $this->owner();
        $class = $this->ensurePipingReady();
        ['nozzle' => $nozzle] = $this->equipmentWithNozzle('V-102', 'N-2');

        $this->actingAs($owner)->post("/projects/{$project->code}/piping?lang=en", [
            'subsystem_id' => $this->subsystem()->id,
            'nominal_size' => '6',
            'service_code' => 'P',
            'piping_class_id' => $class->id,
            'from_ref' => 'E-101',
        ])->assertRedirect();

        $line = $this->tenant->runAs($owner->company_id, fn () => PipingLine::where('project_id', $project->id)->orderByDesc('created_at')->firstOrFail(), $project->id);
        $this->assertSame('E-101', $line->from_ref);

        $this->actingAs($owner)->post("/projects/{$project->code}/piping/{$line->id}/endpoints?lang=en", [
            'from_nozzle_id' => $nozzle->id,
        ])->assertRedirect();

        $fresh = $this->tenant->runAs($owner->company_id, fn () => PipingLine::findOrFail($line->id), $project->id);
        $this->assertSame($nozzle->id, $fresh->from_nozzle_id);
        $this->assertNull($fresh->from_ref);
    }

    public function test_same_nozzle_on_both_ends_is_refused(): void
    {
        $project = $this->project();
        $owner = $this->owner();
        $class = $this->ensurePipingReady();
        ['nozzle' => $nozzle] = $this->equipmentWithNozzle('V-103', 'N-1');

        $this->actingAs($owner)->post("/projects/{$project->code}/piping?lang=en", [
            'subsystem_id' => $this->subsystem()->id,
            'nominal_size' => '6',
            'service_code' => 'P',
            'piping_class_id' => $class->id,
            'from_nozzle_id' => $nozzle->id,
            'to_nozzle_id' => $nozzle->id,
        ])->assertSessionHasErrors(['to_nozzle_id']);

        $count = $this->tenant->runAs($owner->company_id, fn () => PipingLine::where('project_id', $project->id)->where('from_nozzle_id', $nozzle->id)->count(), $project->id);
        $this->assertSame(0, (int) $count);
    }

    public function test_a_nozzle_from_another_project_is_refused(): void
    {
        $project = $this->project();
        $owner = $this->owner();
        $class = $this->ensurePipingReady();
        $foreignNozzle = $this->nozzleOnOtherProject();

        $this->actingAs($owner)->post("/projects/{$project->code}/piping?lang=en", [
            'subsystem_id' => $this->subsystem()->id,
            'nominal_size' => '6',
            'service_code' => 'P',
            'piping_class_id' => $class->id,
            'from_nozzle_id' => $foreignNozzle->id,
        ])->assertSessionHasErrors(['from_nozzle_id']);
    }

    public function test_free_text_still_works_when_no_nozzle_is_chosen(): void
    {
        $project = $this->project();
        $owner = $this->owner();
        $class = $this->ensurePipingReady();

        $this->actingAs($owner)->post("/projects/{$project->code}/piping?lang=en", [
            'subsystem_id' => $this->subsystem()->id,
            'nominal_size' => '6',
            'service_code' => 'P',
            'piping_class_id' => $class->id,
            'from_ref' => 'future package X',
            'to_ref' => 'battery limit',
        ])->assertRedirect();

        $line = $this->tenant->runAs($owner->company_id, fn () => PipingLine::where('project_id', $project->id)->orderByDesc('created_at')->firstOrFail(), $project->id);
        $this->assertSame('future package X', $line->from_ref);
        $this->assertSame('battery limit', $line->to_ref);
        $this->assertNull($line->from_nozzle_id);
        $this->assertNull($line->to_nozzle_id);
    }

    public function test_piping_index_exposes_nozzle_selector_and_preserves_lang(): void
    {
        $project = $this->project();
        $owner = $this->owner();
        $this->equipmentWithNozzle('V-104', 'N-1');

        $this->actingAs($owner)->get("/projects/{$project->code}/piping?lang=fa")
            ->assertOk()
            ->assertSee('V-104:N-1');
    }

    public function test_schedule_shows_rating_warning_when_nozzle_is_welded(): void
    {
        $project = $this->project();
        $owner = $this->owner();
        // Equipment owned by the same company as the pipe so the subsequent JointService port update passes RLS WITH CHECK (company_id).
        ['equipment' => $eq, 'nozzle' => $nozzle] = $this->equipmentWithNozzleAs($owner, 'V-105', 'N-1', ['end_type' => 'BW', 'rating' => 'CL300', 'facing' => 'RF']);

        // Weld a pipe to the nozzle via JointService (the real path).
        $line = $this->tenant->runAs($owner->company_id, function () use ($project, $owner): PipingLine {
            $lines = app(\App\Services\PipingLineService::class);
            $lines->configFor($project)->update(['services' => ['P'], 'coatings' => ['CT1']]);
            $class = \App\Models\PipingClass::firstOrCreate(
                ['project_id' => $project->id, 'code' => 'A1'],
                ['company_id' => $owner->company_id, 'description_en' => 'CS 150#'],
            );
            ApprovedPmsClassFixture::ensure($project, $owner, $class);

            return $lines->create(
                Subsystem::where('code', 'PH-14-SS-2201')->firstOrFail(),
                $owner,
                ['nominal_size' => '6', 'service_code' => 'P', 'piping_class_id' => $class->id],
            );
        }, $project->id);

        $this->tenant->runAs($owner->company_id, function () use ($owner, $line, $nozzle): void {
            \Illuminate\Support\Facades\DB::select("SELECT set_config('epcc.result_actor_id', ?, true)", [$owner->id]);
            $pipePort = app(\App\Services\ComponentService::class)->place($line, $owner, 'PIPE')->ports->first()->id;
            $nozzlePort = DB::table('ports')->where('nozzle_id', $nozzle->id)->value('id');
            app(\App\Services\JointService::class)->join(
                \App\Models\Port::query()->findOrFail($pipePort),
                \App\Models\Port::query()->findOrFail($nozzlePort),
                $owner,
            );
        }, $project->id);

        $schedule = $this->tenant->runAs($owner->company_id, fn () => app(\App\Services\EquipmentService::class)->nozzleSchedule($eq->id), $project->id);

        $this->assertCount(1, $schedule);
        $this->assertSame($line->line_number, $schedule[0]['connected_line']);
        $this->assertTrue($schedule[0]['rating_warning'], 'A connected nozzle carrying a rating must surface a verification warning.');
    }
}
