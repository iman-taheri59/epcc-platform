<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * S2 — per-type engineering acceptance tolerances for pose-derived diagnostics.
 *
 * Each row is a project-scoped, type-scoped tolerance (type = diagnostic family)
 * with an explicit source citation (e.g. B31.3 para 328.4.3). Without a row the
 * corresponding diagnostic remains UNASSESSED (ADR-061 §5). With a row it can
 * become PASS/FAIL.
 *
 * Seed defaults are B31.3-derived where the Code is specific:
 *  - 328.4.3 Hi-Lo: 1.6mm (gap)
 *  - 335.1.1 flange lateral: 1.5mm / rotational 3mm (point_to_axis / radial)
 *  No global tolerance is invented for angular deviations; projects supply
 *  their WPS-driven values.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_pose_tolerance_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('project_id');
            $table->uuid('company_id');
            $table->string('diagnostic_type', 32); // TWO_PORT | BRANCH_BETA | BRANCH_STATION | HOST_SURFACE

            // TWO_PORT (explicit two-port gap/axis)
            $table->decimal('max_gap_mm', 10, 3)->nullable();
            $table->decimal('max_axis_deviation_deg', 8, 3)->nullable();

            // BRANCH_BETA (pose-derived beta delta)
            $table->decimal('max_beta_delta_deg', 8, 3)->nullable();

            // BRANCH_STATION (projection overrun + perpendicular distance)
            $table->decimal('max_station_overrun_mm', 10, 3)->nullable();
            $table->decimal('max_point_to_axis_mm', 10, 3)->nullable();
            $table->decimal('max_station_delta_mm', 10, 3)->nullable();

            // HOST_SURFACE (radial residual to nominal cylinder)
            $table->decimal('max_radial_residual_mm', 10, 3)->nullable();

            $table->string('source_ref', 256);
            $table->string('source_edition', 32)->nullable();
            $table->text('notes')->nullable();

            $table->uuid('created_by')->nullable();
            $table->uuid('updated_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();

            $table->foreign('project_id')->references('id')->on('projects')->restrictOnDelete();
            $table->foreign('company_id')->references('id')->on('companies')->restrictOnDelete();
            $table->unique(['project_id', 'diagnostic_type'], 'pose_tolerance_project_type_unique');
            $table->index(['project_id', 'diagnostic_type'], 'pose_tolerance_project_type_idx');
        });

        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_type_valid CHECK (
                diagnostic_type IN ('TWO_PORT','BRANCH_BETA','BRANCH_STATION','HOST_SURFACE')
            )
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_source_nonempty CHECK (length(btrim(source_ref)) > 0)
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_gap_positive CHECK (
                max_gap_mm IS NULL OR max_gap_mm > 0
            )
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_axis_positive CHECK (
                max_axis_deviation_deg IS NULL OR max_axis_deviation_deg > 0
            )
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_beta_positive CHECK (
                max_beta_delta_deg IS NULL OR max_beta_delta_deg > 0
            )
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_station_overrun_positive CHECK (
                max_station_overrun_mm IS NULL OR max_station_overrun_mm > 0
            )
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_point_to_axis_positive CHECK (
                max_point_to_axis_mm IS NULL OR max_point_to_axis_mm > 0
            )
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_radial_positive CHECK (
                max_radial_residual_mm IS NULL OR max_radial_residual_mm > 0
            )
        SQL);
        // At least one tolerance column must be set per row
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_at_least_one CHECK (
                max_gap_mm IS NOT NULL
                OR max_axis_deviation_deg IS NOT NULL
                OR max_beta_delta_deg IS NOT NULL
                OR max_station_overrun_mm IS NOT NULL
                OR max_point_to_axis_mm IS NOT NULL
                OR max_station_delta_mm IS NOT NULL
                OR max_radial_residual_mm IS NOT NULL
            )
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_station_delta_positive CHECK (
                max_station_delta_mm IS NULL OR max_station_delta_mm > 0
            )
        SQL);

        foreach (['project_pose_tolerance_rules'] as $table) {
            DB::unprepared("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::unprepared("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");

            DB::unprepared(<<<SQL
                CREATE POLICY {$table}_tenant_isolation ON {$table}
                USING (
                    (
                        NULLIF(current_setting('epcc.project_id', true), '') IS NULL
                        OR {$table}.project_id = NULLIF(current_setting('epcc.project_id', true), '')::uuid
                    )
                    AND EXISTS (
                        SELECT 1 FROM project_company pc
                        WHERE pc.project_id = {$table}.project_id
                          AND pc.company_id = NULLIF(current_setting('epcc.company_id', true), '')::uuid
                    )
                )
                WITH CHECK (
                    company_id = NULLIF(current_setting('epcc.company_id', true), '')::uuid
                    AND EXISTS (
                        SELECT 1 FROM project_company pc
                        WHERE pc.project_id = {$table}.project_id
                          AND pc.company_id = NULLIF(current_setting('epcc.company_id', true), '')::uuid
                    )
                )
            SQL);

            DB::unprepared(<<<SQL
                CREATE POLICY {$table}_archive_freeze ON {$table}
                AS RESTRICTIVE FOR ALL
                USING (true)
                WITH CHECK (epcc_project_is_writable(project_id))
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('project_pose_tolerance_rules');
    }
};
