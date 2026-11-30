<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * S4 — wall surface acceptance.
 *
 * Adds diagnostic_type = WALL_SURFACE for the branch cylindrical wall to
 * header outer surface gap (pose-derived, beta-corrected). Reuses the same
 * max_radial_residual_mm column for the wall gap tolerance; a dedicated
 * WALL_SURFACE row keeps host point-residual and wall gap acceptance
 * separate while sharing the column and positive-check.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Drop old CHECK and add new one with WALL_SURFACE
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            DROP CONSTRAINT IF EXISTS pose_tolerance_type_valid
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_type_valid CHECK (
                diagnostic_type IN ('TWO_PORT','BRANCH_BETA','BRANCH_STATION','HOST_SURFACE','WALL_SURFACE')
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            DROP CONSTRAINT IF EXISTS pose_tolerance_type_valid
        SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE project_pose_tolerance_rules
            ADD CONSTRAINT pose_tolerance_type_valid CHECK (
                diagnostic_type IN ('TWO_PORT','BRANCH_BETA','BRANCH_STATION','HOST_SURFACE')
            )
        SQL);
        // Remove any WALL_SURFACE rows that would violate the down constraint
        DB::table('project_pose_tolerance_rules')->where('diagnostic_type', 'WALL_SURFACE')->delete();
    }
};
