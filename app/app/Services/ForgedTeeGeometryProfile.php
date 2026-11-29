<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\ForgedFittingDimensions;
use InvalidArgumentException;

/**
 * Port geometry for ASME B16.11-2021 forged tees and crosses.
 *
 * B16.11 tees/crosses are equal (branch == run). Table 6.1-1 (socket-weld)
 * and Table 6.1-3 (threaded) give a single centre-to-end/bottom dimension A
 * that applies to every outlet of the fitting.
 *
 * SW: datum is the socket bottom, using tabulated A directly. J is kept as
 * provenance. No A-J offset or weld-gap is applied — same contract as the
 * forged elbow profile (ADR-061).
 *
 * Threaded: datum is the threaded end plane, using tabulated A directly (for
 * 90° tees the same symbol A as elbows; C is only for 45° elbows and never
 * used for tees/crosses).
 *
 * Local frame:
 *  - anchor is run port 1 at [0,0,0]; +X points along the run toward port 2.
 *  - +Y is the branch direction (clocked by roll).
 *  - TEE: 3 ports — RUN 1 at origin outward -X, RUN 2 at [2A,0,0] outward +X,
 *    BRANCH 3 at [A, A, 0] outward +Y.
 *  - CROSS: 4 ports — same plus BRANCH 4 at [A, -A, 0] outward -Y.
 *
 * The profile is sourced: it never interpolates across NPS/class and never
 * synthesizes inch/mm.
 */
final class ForgedTeeGeometryProfile
{
    public const PROFILE_ID_TEE = 'ASME_B16_11_FORGED_TEE_THREE_PORTS_V1';

    public const PROFILE_ID_CROSS = 'ASME_B16_11_FORGED_CROSS_FOUR_PORTS_V1';

    public const PROFILE_REVISION = '1';

    /**
     * Resolve a B16.11 forged TEE (equal, 90°).
     *
     * @return array<string,mixed>
     */
    public static function resolveTee(
        ?string $endType,
        ?int $classDesignation,
        ?string $nps,
        ForgedFittingDimensions $dimensions,
    ): array {
        return self::resolve('TEE', $endType, $classDesignation, $nps, $dimensions);
    }

    /**
     * Resolve a B16.11 forged CROSS (equal, 90°).
     *
     * @return array<string,mixed>
     */
    public static function resolveCross(
        ?string $endType,
        ?int $classDesignation,
        ?string $nps,
        ForgedFittingDimensions $dimensions,
    ): array {
        return self::resolve('CROSS', $endType, $classDesignation, $nps, $dimensions);
    }

    /**
     * @return array<string,mixed>
     */
    private static function resolve(
        string $fitting, // TEE | CROSS
        ?string $endType,
        ?int $classDesignation,
        ?string $nps,
        ForgedFittingDimensions $dimensions,
    ): array {
        $fitting = strtoupper(trim($fitting));
        $endType = $endType === null || trim($endType) === '' ? null : strtoupper(trim($endType));
        $classDesignation = $classDesignation !== null && $classDesignation > 0 ? $classDesignation : null;
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);
        $profileId = $fitting === 'CROSS' ? self::PROFILE_ID_CROSS : self::PROFILE_ID_TEE;

        $base = [
            'profile_id' => $profileId,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => true,
            'profile_parameters' => [
                'geometry_contract' => $endType === 'SW'
                    ? 'B16_11_SW_SOCKET_BOTTOM_TEE_BRANCH_Y_V1'
                    : ($endType === 'SC' ? 'B16_11_THREADED_END_PLANE_TEE_BRANCH_Y_V1' : 'B16_11_FORGED_TEE_PORT_DATUM_UNRESOLVED_V1'),
                'fitting' => $fitting,
                'fitting_standard' => 'B16.11',
                'standard_code' => 'B16.11',
                'standard_edition_year' => 2021,
                'end_type' => $endType,
                'end_configuration' => match ($endType) {
                    'SW' => 'SOCKET_WELD_BOTH_ENDS',
                    'SC' => 'THREADED_BOTH_ENDS',
                    default => null,
                },
                'class_designation' => $classDesignation,
                'branch_angle_deg' => 90.0,
                'branch_angle_label' => '90°',
                'bend_plane_local' => 'LOCAL_XY',
                'anchor_port_seq' => 1,
                'reference_source' => $dimensions->source(),
            ],
        ];

        // Tees/crosses are 90° only; reuse elbow lookup with 90° angle.
        $lookup = $dimensions->lookupElbow($endType, $classDesignation, $nps, '90');
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }

        $row = $lookup['row'];
        $angleValue = $row['bendDimensions']['90'] ?? null;
        if (! is_array($angleValue)) {
            return self::unresolved($base, 'ANGLE_DIMENSION_NOT_IN_REFERENCE_ROW');
        }

        $distanceMm = null;
        $portDatum = null;
        $socketDepthMm = null;

        if ($endType === 'SC') {
            if (($angleValue['dimension'] ?? null) !== 'CENTRE_TO_END'
                || ($angleValue['symbol'] ?? null) !== 'A') {
                throw new InvalidArgumentException('The B16.11 threaded tee/cross row must contain centre-to-end A.');
            }
            $distanceMm = self::positiveFinite($angleValue['mm'] ?? null, 'The B16.11 threaded centre-to-end A');
            $portDatum = 'THREADED_END_PLANE';
        } elseif ($endType === 'SW') {
            if (($angleValue['dimension'] ?? null) !== 'CENTRE_TO_BOTTOM_OF_SOCKET'
                || ($angleValue['symbol'] ?? null) !== 'A') {
                throw new InvalidArgumentException('The B16.11 socket-weld tee/cross row must contain centre-to-bottom-of-socket A.');
            }
            $distanceMm = self::positiveFinite($angleValue['mm'] ?? null, 'The B16.11 socket-weld centre-to-bottom A');
            $socketDepthMm = self::positiveFinite($row['socketDepthMinMm'] ?? null, 'The B16.11 minimum socket depth J');
            $portDatum = 'SOCKET_BOTTOM';
        } else {
            return self::unresolved($base, 'END_CONFIGURATION_NOT_COVERED');
        }

        $base['profile_parameters'] += [
            'nps' => $row['nps'],
            'port_datum' => $portDatum,
            'centre_to_end_mm' => $distanceMm,
            'dimension' => $angleValue['dimension'],
            'dimension_symbol' => $angleValue['symbol'],
            'dimension_mm' => (float) $angleValue['mm'],
            'source_table' => $row['sourceTable'],
            'reference_row' => $row,
        ];
        if ($endType === 'SW') {
            $base['profile_parameters'] += [
                'socket_depth_min_mm' => $socketDepthMm,
                'socket_depth_symbol' => 'J',
                'socket_port_datum_contract' => 'SOCKET_BOTTOM_AT_TABLE_A_NO_A_MINUS_J_OFFSET',
                'pre_weld_gap_applied' => false,
            ];
        }

        // Geometry: run length = 2*A, branch offset = A perpendicular to run.
        $a = $distanceMm;
        $ports = [
            [
                'seq' => 1,
                'role' => 'RUN',
                'point_local_mm' => [0.0, 0.0, 0.0],
                'outward_direction_local' => [-1.0, 0.0, 0.0],
            ],
            [
                'seq' => 2,
                'role' => 'RUN',
                'point_local_mm' => [$a * 2.0, 0.0, 0.0],
                'outward_direction_local' => [1.0, 0.0, 0.0],
            ],
            [
                'seq' => 3,
                'role' => 'BRANCH',
                'point_local_mm' => [$a, $a, 0.0],
                'outward_direction_local' => [0.0, 1.0, 0.0],
            ],
        ];
        if ($fitting === 'CROSS') {
            $ports[] = [
                'seq' => 4,
                'role' => 'BRANCH',
                'point_local_mm' => [$a, -$a, 0.0],
                'outward_direction_local' => [0.0, -1.0, 0.0],
            ];
        }

        return $base + [
            'status' => 'RESOLVED',
            'ports' => $ports,
        ];
    }

    /** @param array<string,mixed> $profile @return array<string,mixed> */
    private static function unresolved(array $profile, string $reason): array
    {
        return $profile + ['status' => 'UNRESOLVED', 'reason' => $reason, 'ports' => []];
    }

    private static function positiveFinite(mixed $value, string $label): float
    {
        if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value) || (float) $value <= 0.0) {
            throw new InvalidArgumentException($label . ' must be finite and positive.');
        }
        return (float) $value;
    }
}
