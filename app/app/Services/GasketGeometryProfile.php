<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Linear two-port geometry for gaskets (FL-FL).
 *
 * Gasket is an inter-flange sealing element: origin at left FL face centre,
 * +X toward right FL face. Thickness is the compressed/ nominal thickness.
 * No B16.20 table is used yet — synthetic constant 3.0 mm (ring/spiral typical
 * 1.5-6 mm) is used until a primary B16.20 transcription exists. This keeps
 * the profile RESOLVED for any valid size without inventing pressure-specific
 * thickness.
 *
 * Port outward normals: left -X, right +X. Roll has no effect (axisymmetric).
 */
final class GasketGeometryProfile
{
    public const PROFILE_ID = 'GASKET_FL_TWO_PORTS_V1';
    public const PROFILE_REVISION = '1';

    /** @return array<string,mixed> */
    public static function resolve(?string $nps): array
    {
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'GASKET_FL_THICKNESS_V1',
                'end_type_large' => 'FL',
                'end_type_small' => 'FL',
                'nominal_thickness_mm' => 3.0,
                'thickness_note' => 'Synthetic — B16.20 primary thickness pending',
                'nps' => $nps,
            ],
        ];

        if ($nps === null) {
            return $base + ['status' => 'UNRESOLVED', 'reason' => 'MISSING_NPS', 'ports' => []];
        }

        $t = 3.0;

        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq' => 1, 'role' => 'RUN', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
                ['seq' => 2, 'role' => 'RUN', 'point_local_mm' => [$t, 0.0, 0.0], 'outward_direction_local' => [1.0, 0.0, 0.0]],
            ],
        ];
    }
}
