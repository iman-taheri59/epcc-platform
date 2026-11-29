<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** S2 — allow PASS/FAIL to be persisted as a diagnostic verdict when a per-type tolerance rule exists (ADR-061 §5). */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE joint_geometry_diagnostic_revisions DROP CONSTRAINT IF EXISTS joint_geom_diag_state_valid');

        DB::statement(<<<'SQL'
            ALTER TABLE joint_geometry_diagnostic_revisions
            ADD CONSTRAINT joint_geom_diag_state_valid CHECK (
                diagnostic_status IN ('UNASSESSED', 'UNRESOLVED', 'STALE', 'PASS', 'FAIL')
                AND length(btrim(diagnostic_reason)) > 0
                AND jsonb_typeof(source_snapshot) = 'object'
                AND jsonb_typeof(diagnostic_snapshot) = 'object'
                AND diagnostic_snapshot->>'status' = diagnostic_status
                AND diagnostic_snapshot->>'reason' = diagnostic_reason
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE joint_geometry_diagnostic_revisions DROP CONSTRAINT IF EXISTS joint_geom_diag_state_valid');

        DB::statement(<<<'SQL'
            ALTER TABLE joint_geometry_diagnostic_revisions
            ADD CONSTRAINT joint_geom_diag_state_valid CHECK (
                diagnostic_status IN ('UNASSESSED', 'UNRESOLVED', 'STALE')
                AND length(btrim(diagnostic_reason)) > 0
                AND jsonb_typeof(source_snapshot) = 'object'
                AND jsonb_typeof(diagnostic_snapshot) = 'object'
                AND diagnostic_snapshot->>'status' = diagnostic_status
                AND diagnostic_snapshot->>'reason' = diagnostic_reason
            )
        SQL);
    }
};
