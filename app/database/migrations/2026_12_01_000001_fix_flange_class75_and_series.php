<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE components DROP CONSTRAINT IF EXISTS components_fitting_qualifier_scope_valid');
        DB::statement(<<<'SQL'
            ALTER TABLE components
            ADD CONSTRAINT components_fitting_qualifier_scope_valid CHECK (
                (
                    template_code = 'ELBOW'
                    AND (
                        (
                            fitting_standard IS NULL
                            AND fitting_class_designation IS NULL
                            AND (
                                fitting_qualifier IS NULL
                                OR fitting_qualifier IN ('90LR', '45LR', '90SR', '180LR', '180SR', '90_3D', '45_3D', 'REDUCING')
                            )
                        )
                        OR (
                            fitting_standard = 'B16.9'
                            AND fitting_class_designation IS NULL
                            AND fitting_qualifier IN ('90LR', '45LR', '90SR', '180LR', '180SR', '90_3D', '45_3D', 'REDUCING')
                        )
                        OR (
                            fitting_standard = 'B16.11'
                            AND fitting_class_designation IN (2000, 3000, 6000, 9000)
                            AND fitting_qualifier IN ('45', '90', 'STREET')
                        )
                    )
                )
                OR (
                    template_code = 'TEE'
                    AND fitting_class_designation IS NULL
                    AND (
                        (fitting_standard IS NULL AND fitting_qualifier IS NULL)
                        OR (fitting_standard = 'B16.9' AND fitting_qualifier IS NULL)
                        OR (fitting_standard = 'B16.9' AND fitting_qualifier IN ('EQUAL', 'STRAIGHT'))
                        OR (fitting_standard = 'B16.9' AND fitting_qualifier = 'REDUCING')
                        OR (fitting_standard IS NULL AND fitting_qualifier IN ('EQUAL', 'STRAIGHT', 'REDUCING'))
                    )
                )
                OR (
                    template_code = 'REDUCER'
                    AND fitting_standard = 'B16.9'
                    AND fitting_class_designation IS NULL
                    AND fitting_qualifier IN ('CONCENTRIC', 'ECCENTRIC')
                )
                OR (
                    template_code = 'STUB_END'
                    AND fitting_standard = 'B16.9'
                    AND fitting_class_designation IS NULL
                    AND fitting_qualifier IN ('LONG_PATTERN', 'SHORT_PATTERN', 'LONG', 'SHORT')
                )
                OR (
                    template_code = 'VALVE'
                    AND (fitting_standard IS NULL OR fitting_standard = 'B16.10')
                    AND (fitting_class_designation IS NULL OR fitting_class_designation IN (150, 300, 600, 900, 1500, 2500))
                    AND (
                        fitting_qualifier IS NULL
                        OR fitting_qualifier IN ('GATE','GLOBE','BALL','CHECK','BUTTERFLY','PLUG','NEEDLE','DIAPHRAGM','ANGLE','LIFT_CHECK','SWING_CHECK','Y_GLOBE','Y_SWING_CHECK','KNIFE_GATE')
                    )
                )
                OR (
                    template_code = 'OLET'
                    AND (fitting_standard IS NULL OR fitting_standard = 'MSS SP-97')
                    AND (fitting_class_designation IS NULL OR fitting_class_designation IN (3000, 6000))
                    AND (
                        fitting_qualifier IS NULL
                        OR fitting_qualifier IN ('WELDOLET','SOCKOLET','THREDOLET','ELBOLET','NIPOLET')
                    )
                )
                OR (
                    template_code = 'FLANGE'
                    AND (fitting_standard IS NULL OR fitting_standard IN ('B16.5','B16.47','B16.47A','B16.47B'))
                    AND (fitting_class_designation IS NULL OR fitting_class_designation IN (75, 150, 300, 400, 600, 900, 1500, 2500))
                    AND (
                        fitting_qualifier IS NULL
                        OR fitting_qualifier IN ('WN','SO','BL','SW','THD','LJ')
                    )
                )
                OR (
                    template_code IN ('COUPLING','UNION')
                    AND (
                        (fitting_standard IS NULL AND fitting_class_designation IS NULL AND fitting_qualifier IS NULL)
                        OR (
                            fitting_standard = 'B16.11'
                            AND fitting_class_designation IN (2000, 3000, 6000, 9000)
                            AND (fitting_qualifier IS NULL OR LENGTH(fitting_qualifier) BETWEEN 1 AND 16)
                        )
                    )
                )
                OR (
                    template_code NOT IN ('ELBOW', 'TEE', 'REDUCER', 'STUB_END', 'VALVE', 'OLET', 'FLANGE', 'COUPLING', 'UNION')
                    AND fitting_standard IS NULL
                    AND fitting_class_designation IS NULL
                    AND fitting_qualifier IS NULL
                )
            )
        SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE components DROP CONSTRAINT IF EXISTS components_fitting_qualifier_scope_valid');
        DB::statement(<<<'SQL'
            ALTER TABLE components
            ADD CONSTRAINT components_fitting_qualifier_scope_valid CHECK (
                (
                    template_code = 'ELBOW'
                    AND (
                        (
                            fitting_standard IS NULL
                            AND fitting_class_designation IS NULL
                            AND (
                                fitting_qualifier IS NULL
                                OR fitting_qualifier IN ('90LR', '45LR', '90SR', '180LR', '180SR', '90_3D', '45_3D', 'REDUCING')
                            )
                        )
                        OR (
                            fitting_standard = 'B16.9'
                            AND fitting_class_designation IS NULL
                            AND fitting_qualifier IN ('90LR', '45LR', '90SR', '180LR', '180SR', '90_3D', '45_3D', 'REDUCING')
                        )
                        OR (
                            fitting_standard = 'B16.11'
                            AND fitting_class_designation IN (2000, 3000, 6000, 9000)
                            AND fitting_qualifier IN ('45', '90', 'STREET')
                        )
                    )
                )
                OR (
                    template_code = 'TEE'
                    AND fitting_class_designation IS NULL
                    AND (
                        (fitting_standard IS NULL AND fitting_qualifier IS NULL)
                        OR (fitting_standard = 'B16.9' AND fitting_qualifier IS NULL)
                        OR (fitting_standard = 'B16.9' AND fitting_qualifier IN ('EQUAL', 'STRAIGHT'))
                        OR (fitting_standard = 'B16.9' AND fitting_qualifier = 'REDUCING')
                        OR (fitting_standard IS NULL AND fitting_qualifier IN ('EQUAL', 'STRAIGHT', 'REDUCING'))
                    )
                )
                OR (
                    template_code = 'REDUCER'
                    AND fitting_standard = 'B16.9'
                    AND fitting_class_designation IS NULL
                    AND fitting_qualifier IN ('CONCENTRIC', 'ECCENTRIC')
                )
                OR (
                    template_code = 'STUB_END'
                    AND fitting_standard = 'B16.9'
                    AND fitting_class_designation IS NULL
                    AND fitting_qualifier IN ('LONG_PATTERN', 'SHORT_PATTERN', 'LONG', 'SHORT')
                )
                OR (
                    template_code = 'VALVE'
                    AND (fitting_standard IS NULL OR fitting_standard = 'B16.10')
                    AND (fitting_class_designation IS NULL OR fitting_class_designation IN (150, 300, 600, 900, 1500, 2500))
                    AND (
                        fitting_qualifier IS NULL
                        OR fitting_qualifier IN ('GATE','GLOBE','BALL','CHECK','BUTTERFLY','PLUG','NEEDLE','DIAPHRAGM','ANGLE','LIFT_CHECK','SWING_CHECK','Y_GLOBE','Y_SWING_CHECK','KNIFE_GATE')
                    )
                )
                OR (
                    template_code = 'OLET'
                    AND (fitting_standard IS NULL OR fitting_standard = 'MSS SP-97')
                    AND (fitting_class_designation IS NULL OR fitting_class_designation IN (3000, 6000))
                    AND (
                        fitting_qualifier IS NULL
                        OR fitting_qualifier IN ('WELDOLET','SOCKOLET','THREDOLET','ELBOLET','NIPOLET')
                    )
                )
                OR (
                    template_code = 'FLANGE'
                    AND (fitting_standard IS NULL OR fitting_standard IN ('B16.5','B16.47'))
                    AND (fitting_class_designation IS NULL OR fitting_class_designation IN (150, 300, 400, 600, 900, 1500, 2500))
                    AND (
                        fitting_qualifier IS NULL
                        OR fitting_qualifier IN ('WN','SO','BL','SW','THD','LJ')
                    )
                )
                OR (
                    template_code IN ('COUPLING','UNION')
                    AND (
                        (fitting_standard IS NULL AND fitting_class_designation IS NULL AND fitting_qualifier IS NULL)
                        OR (
                            fitting_standard = 'B16.11'
                            AND fitting_class_designation IN (2000, 3000, 6000, 9000)
                            AND (fitting_qualifier IS NULL OR LENGTH(fitting_qualifier) BETWEEN 1 AND 16)
                        )
                    )
                )
                OR (
                    template_code NOT IN ('ELBOW', 'TEE', 'REDUCER', 'STUB_END', 'VALVE', 'OLET', 'FLANGE', 'COUPLING', 'UNION')
                    AND fitting_standard IS NULL
                    AND fitting_class_designation IS NULL
                    AND fitting_qualifier IS NULL
                )
            )
        SQL);
    }
};
