<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Linear two-port geometry for ASME B16.20 ring-joint gaskets (FL-FL).
 *
 * Ring is an inter-flange metallic sealing element (oval/octagonal R, pressure-
 * energized RX, BX). Origin at left FL face centre, +X toward right FL face.
 * Thickness is the ring height (not including groove). No B16.20 table is
 * transcribed yet — synthetic heights per profile are used until a primary
 * B16.20 transcription exists:
 *   R  -> 14.29 mm (9/16\" typical octagonal, e.g. R24)
 *   RX -> 19.05 mm (3/4\" typical RX)
 *   BX -> 22.23 mm (7/8\" typical BX)
 * These keep the profile RESOLVED for any valid size without inventing a
 * pressure-specific height per ring number. A future B16.20 pack will refine
 * per-ring-number (R11..R105) heights from Table 2-3.
 *
 * Port outward normals: left -X, right +X. Roll has no effect (axisymmetric
 * for R, and BX/RX clocking is not modelled as port rotation).
 */
final class RingGeometryProfile
{
    public const PROFILE_ID = 'RING_FL_TWO_PORTS_V1';
    public const PROFILE_REVISION = '1';
    public const SUPPORTED_QUALIFIERS = ['R', 'RX', 'BX'];

    private const THICKNESS_BY_QUALIFIER = [
        'R' => 14.29,
        'RX' => 19.05,
        'BX' => 22.23,
    ];

    /** @return array<string,mixed> */
    public static function resolve(?string $nps, ?string $qualifier = null): array
    {
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);
        $qualifier = $qualifier === null || trim($qualifier) === '' ? 'R' : strtoupper(trim($qualifier));

        if (! in_array($qualifier, self::SUPPORTED_QUALIFIERS, true)) {
            $qualifier = 'R';
        }

        $thickness = self::THICKNESS_BY_QUALIFIER[$qualifier] ?? 14.29;

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'RING_FL_THICKNESS_V1',
                'end_type_large' => 'FL',
                'end_type_small' => 'FL',
                'ring_profile' => $qualifier,
                'nominal_thickness_mm' => $thickness,
                'thickness_note' => 'Synthetic — B16.20 primary ring height per ring number pending (Table 2-3)',
                'nps' => $nps,
                'standard_code' => 'B16.20',
                'standard_edition_year' => 2023,
            ],
        ];

        if ($nps === null) {
            return $base + ['status' => 'UNRESOLVED', 'reason' => 'MISSING_NPS', 'ports' => []];
        }

        // If qualifier was not in supported set originally, the caller should have been rejected at
        // ComponentService, but we still produce a synthetic R as fallback; mark status RESOLVED.
        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq' => 1, 'role' => 'RUN', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
                ['seq' => 2, 'role' => 'RUN', 'point_local_mm' => [$thickness, 0.0, 0.0], 'outward_direction_local' => [1.0, 0.0, 0.0]],
            ],
        ];
    }

    public static function resolveForComponent(\App\Models\Component $component): array
    {
        $qualifier = $component->fitting_qualifier;
        $qualifier = $qualifier === null || trim((string) $qualifier) === '' ? 'R' : strtoupper(trim((string) $qualifier));
        return self::resolve($component->nominal_size, $qualifier);
    }
}
