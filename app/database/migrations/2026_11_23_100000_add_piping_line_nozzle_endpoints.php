<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ADR-010 §3 — line endpoint upgrade from free text to FK (P2).
 *
 * Until now a piping line terminated at free-text from_ref / to_ref.
 * With equipment and nozzle ports proven (2026-11-04 migration), a line
 * can land on something real: a nozzle. The two columns here hold that,
 * nullable by design so existing rows and "future package X" free text
 * keep working without a backfill.
 *
 * When a FK is set the corresponding *_ref is cleared — the nozzle is the
 * truth and keeping both would let them diverge. When both are null the line
 * is an internal run; when both FKs are set they must differ.
 *
 * A nozzle may terminate many lines, so no unique is wanted. Deleting a
 * nozzle must not delete the line register — SET NULL, not CASCADE.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('piping_lines', function (Blueprint $t): void {
            $t->uuid('from_nozzle_id')->nullable()->after('to_ref');
            $t->uuid('to_nozzle_id')->nullable()->after('from_nozzle_id');

            $t->foreign('from_nozzle_id')->references('id')->on('equipment_nozzles')->nullOnDelete();
            $t->foreign('to_nozzle_id')->references('id')->on('equipment_nozzles')->nullOnDelete();

            $t->index(['project_id', 'from_nozzle_id'], 'piping_lines_from_nozzle_idx');
            $t->index(['project_id', 'to_nozzle_id'], 'piping_lines_to_nozzle_idx');
        });

        DB::unprepared(<<<'SQL'
ALTER TABLE piping_lines ADD CONSTRAINT piping_lines_nozzle_ends_distinct CHECK (
    from_nozzle_id IS NULL OR to_nozzle_id IS NULL OR from_nozzle_id <> to_nozzle_id
);
SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE piping_lines DROP CONSTRAINT IF EXISTS piping_lines_nozzle_ends_distinct');
        Schema::table('piping_lines', function (Blueprint $t): void {
            $t->dropIndex('piping_lines_to_nozzle_idx');
            $t->dropIndex('piping_lines_from_nozzle_idx');
            $t->dropForeign(['to_nozzle_id']);
            $t->dropForeign(['from_nozzle_id']);
            $t->dropColumn(['to_nozzle_id', 'from_nozzle_id']);
        });
    }
};
