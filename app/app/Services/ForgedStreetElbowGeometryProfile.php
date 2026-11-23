<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\ForgedFittingDimensions;
use InvalidArgumentException;

/**
 * Port geometry for B16.11 threaded street elbows (Table 6.1-4).
 *
 * Street elbow has one female (threaded) port and one male (external thread)
 * port. The table gives centre-to-female A and centre-to-male J separately,
 * plus band H and wall G1/G2 provenance. Like the regular elbow profile,
 * the local origin is the female port centre and +X points toward the
 * centre. The male port is offset by J along the bend direction.
 */
final class ForgedStreetElbowGeometryProfile
{
    public const PROFILE_ID = 'ASME_B16_11_STREET_ELBOW_TWO_PORTS_V1';

    public const PROFILE_REVISION = '1';

    public static function resolve(
        ?int $classDesignation,
        ?string $nps,
        ForgedFittingDimensions $dimensions,
    ): array {
        $classDesignation = $classDesignation !== null && $classDesignation > 0 ? $classDesignation : null;
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => true,
            'profile_parameters' => [
                'geometry_contract' => 'B16_11_STREET_ELBOW_FEMALE_A_MALE_J_V1',
                'fitting_standard' => 'B16.11',
                'standard_code' => 'B16.11',
                'standard_edition_year' => 2021,
                'fitting' => 'STREET_ELBOW',
                'end_configuration' => 'THREADED_BOTH_ENDS',
                'class_designation' => $classDesignation,
                'bend_angle_deg' => 90.0,
                'bend_angle_label' => '90°',
                'bend_plane_local' => 'LOCAL_XY',
                'anchor_port_seq' => 1,
                'reference_source' => $dimensions->source(),
            ],
        ];

        $lookup = $dimensions->lookupStreetElbow($classDesignation, $nps);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }

        $row = $lookup['row'];
        $distanceFemale = self::positiveFinite($row['centerToFemaleEndAMm'] ?? null, 'Street elbow centre-to-female A');
        $distanceMale = self::positiveFinite($row['centerToMaleEndJmm'] ?? null, 'Street elbow centre-to-male J');

        $cosine = 0.0;
        $sine = 1.0;

        $base['profile_parameters'] += [
            'nps' => $row['nps'],
            'port_datum_female' => 'THREADED_END_PLANE',
            'port_datum_male' => 'THREAD_MALE_END_PLANE',
            'center_to_female_mm' => $distanceFemale,
            'center_to_male_mm' => $distanceMale,
            'outside_band_H_mm' => $row['outsideDiaBandHmm'] ?? null,
            'min_wall_G1_mm' => $row['minWallG1Mm'] ?? null,
            'min_wall_G2_mm' => $row['minWallG2Mm'] ?? null,
            'dimension_A' => 'CENTRE_TO_FEMALE_END',
            'dimension_J' => 'CENTRE_TO_MALE_END',
            'source_table' => $row['sourceTable'],
            'reference_row' => $row,
        ];

        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                [
                    'seq' => 1,
                    'role' => 'RUN',
                    'port_type' => 'FEMALE',
                    'point_local_mm' => [0.0, 0.0, 0.0],
                    'outward_direction_local' => [-1.0, 0.0, 0.0],
                ],
                [
                    'seq' => 2,
                    'role' => 'RUN',
                    'port_type' => 'MALE',
                    'point_local_mm' => [
                        $distanceFemale + $distanceMale * $cosine,
                        $distanceMale * $sine,
                        0.0,
                    ],
                    'outward_direction_local' => [$cosine, $sine, 0.0],
                ],
            ],
        ];
    }

    /** @param array<string,mixed> $profile @return array<string,mixed> */
    private static function unresolved(array $profile, string $reason): array
    {
        return $profile + ['status'=>'UNRESOLVED','reason'=>$reason,'ports'=>[]];
    }

    private static function positiveFinite(mixed $value, string $label): float
    {
        if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value) || (float) $value <= 0.0) {
            throw new InvalidArgumentException($label.' must be finite and positive.');
        }
        return (float) $value;
    }
}
