<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FlangeDimensions;

/**
 * Single-port geometry for blind / spade (FL) closures.
 *
 * Local origin is the FL face centre; +X points into the blind body (i.e.
 * outward normal is -X, matching CAP). If a B16.5/47 blind thickness tf is
 * available for the given NPS/class/standard, it is reported as body_length
 * reference point but the port itself is always at the origin.
 *
 * Without rating the profile is still RESOLVED (port at origin) but body
 * extent is UNRESOLVED — this mirrors CAP V3 where thickness is optional.
 */
final class BlindGeometryProfile
{
    public const PROFILE_ID = 'BLIND_FL_SINGLE_PORT_V1';
    public const PROFILE_REVISION = '1';

    /** @return array<string,mixed> */
    public static function resolve(?string $nps, ?int $class, ?string $flangeType, FlangeDimensions $dimensions, ?string $series = null, ?string $standard = null): array
    {
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);
        $flangeType = $flangeType === null || trim($flangeType) === '' ? 'BL' : strtoupper(trim($flangeType));
        $series = $series === null || trim($series) === '' ? null : strtoupper(trim($series));
        $standard = $standard === null || trim($standard) === '' ? null : strtoupper(trim($standard));

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'BLIND_FL_SINGLE_PORT_V1',
                'end_type' => 'FL',
                'flange_type' => $flangeType,
                'pressure_class' => $class,
                'flange_series' => $series,
                'standard_code' => $standard ?? 'B16.5',
                'nps' => $nps,
                'reference_source' => $dimensions->source(),
            ],
        ];

        $profile = $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq' => 1, 'role' => 'RUN', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
            ],
        ];

        if ($nps === null) {
            return $base + ['status' => 'UNRESOLVED', 'reason' => 'MISSING_NPS', 'ports' => []];
        }

        // If rating not supplied, remain RESOLVED but without body reference — still placeable.
        if ($class === null) {
            $profile['profile_parameters']['body_extent_status'] = 'UNRESOLVED';
            $profile['profile_parameters']['body_extent_reason'] = 'CLASS_REQUIRED_FOR_THICKNESS';
            return $profile;
        }

        $lookup = $dimensions->lookup($nps, $class, 'BL', $series, $standard ?? 'B16.5');
        if (($lookup['status'] ?? null) === 'AVAILABLE' && is_array($lookup['row'] ?? null)) {
            $row = $lookup['row'];
            $tf = $row['tfMm'] ?? null;
            if (is_numeric($tf) && (float) $tf > 0) {
                $profile['profile_parameters']['body_extent_status'] = 'RESOLVED';
                $profile['profile_parameters']['body_length_mm'] = (float) $tf;
                $profile['profile_parameters']['body_length_field'] = 'tfMm';
                $profile['profile_parameters']['reference_row'] = $row;
                $profile['profile_parameters']['standard_code'] = $row['standard'] ?? $standard ?? 'B16.5';
                $profile['reference_points'] = ['blind_face' => [(float) $tf, 0.0, 0.0]];
            } else {
                $profile['profile_parameters']['body_extent_status'] = 'UNRESOLVED';
                $profile['profile_parameters']['body_extent_reason'] = 'FLANGE_LENGTH_NOT_TABULATED';
            }
        } else {
            $profile['profile_parameters']['body_extent_status'] = 'UNRESOLVED';
            $profile['profile_parameters']['body_extent_reason'] = (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED');
        }

        return $profile;
    }

    public static function resolveForComponent(\App\Models\Component $component, FlangeDimensions $dimensions): array
    {
        $nps = $component->nominal_size;
        $class = $component->fitting_class_designation !== null ? (int) $component->fitting_class_designation : null;
        $rawStd = $component->fitting_standard !== null ? strtoupper(trim((string) $component->fitting_standard)) : null;
        $series = null;
        $standard = $rawStd;
        if ($rawStd === 'B16.47A') { $standard = 'B16.47'; $series = 'A'; }
        elseif ($rawStd === 'B16.47B') { $standard = 'B16.47'; $series = 'B'; }
        return self::resolve($nps, $class, 'BL', $dimensions, $series, $standard);
    }
}
