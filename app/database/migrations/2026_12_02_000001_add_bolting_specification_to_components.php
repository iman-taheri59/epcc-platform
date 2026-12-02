<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('components', function (Blueprint $table): void {
            // Bolt/Nut joint inputs are not fitting qualifiers or pipe-end specs.
            // Keeping them in one explicit JSON object also preserves the old
            // fitting_qualifier_scope_valid contract unchanged.
            $table->jsonb('bolting_specification')->nullable();
        });

        DB::statement(<<<'SQL'
            ALTER TABLE components
            ADD CONSTRAINT components_bolting_specification_valid CHECK (
                bolting_specification IS NULL
                OR (
                    template_code IN ('BOLT', 'NUT')
                    AND jsonb_typeof(bolting_specification) = 'object'
                    AND (
                        bolting_specification->>'fastener_style' IS NULL
                        OR bolting_specification->>'fastener_style' IN ('STUD', 'MACHINE')
                    )
                    AND (
                        template_code <> 'BOLT'
                        OR COALESCE(bolting_specification->>'fastener_style', '') IN ('STUD', 'MACHINE')
                    )
                    AND (
                        bolting_specification->>'standard_code' IS NULL
                        OR bolting_specification->>'standard_code' IN ('B16.5', 'B16.47')
                    )
                    AND (
                        bolting_specification->>'series' IS NULL
                        OR bolting_specification->>'series' IN ('A', 'B')
                    )
                    AND (
                        bolting_specification->>'pressure_class' IS NULL
                        OR bolting_specification->>'pressure_class' IN ('75', '150', '300', '400', '600', '900', '1500', '2500')
                    )
                    AND (
                        bolting_specification->>'facing' IS NULL
                        OR bolting_specification->>'facing' IN ('RF', 'RJ', 'MFM', 'TG')
                    )
                    AND (
                        bolting_specification->>'standard_code' IS DISTINCT FROM 'B16.47'
                        OR bolting_specification->>'series' IN ('A', 'B')
                    )
                    AND (
                        bolting_specification->>'standard_code' IS DISTINCT FROM 'B16.5'
                        OR bolting_specification->>'series' IS NULL
                    )
                )
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE components DROP CONSTRAINT IF EXISTS components_bolting_specification_valid');
        Schema::table('components', function (Blueprint $table): void {
            $table->dropColumn('bolting_specification');
        });
    }
};
