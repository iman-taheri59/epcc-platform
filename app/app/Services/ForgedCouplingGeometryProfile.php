<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\ForgedFittingDimensions;
use InvalidArgumentException;

/**
 * Linear two-port geometry for B16.11 couplings (Tables 6.1-2/5).
 *
 * Full / half couplings and threaded bosses share the same tabulated
 * end-to-end W. The local origin is port 1's centre; +X points toward
 * port 2. Caps (single-port) are not handled here — use a single-port
 * profile (cap/plug) instead.
 */
final class ForgedCouplingGeometryProfile
{
    public const PROFILE_ID = 'ASME_B16_11_COUPLING_TWO_PORTS_V1';

    public const PROFILE_REVISION = '1';

    /** @return array<string,mixed> */
    public static function resolve(
        ?string $endType,
        ?int $classDesignation,
        ?string $nps,
        ForgedFittingDimensions $dimensions,
    ): array {
        $endType = $endType === null || trim($endType) === '' ? null : strtoupper(trim($endType));
        $classDesignation = $classDesignation !== null && $classDesignation > 0 ? $classDesignation : null;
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
                'geometry_contract' => $endType === 'SW' ? 'B16_11_SOCKET_COUPLING_W_LINEAR_V1' : 'B16_11_THREADED_COUPLING_W_LINEAR_V1',
                'fitting_standard' => 'B16.11',
                'standard_code' => 'B16.11',
                'standard_edition_year' => 2021,
                'end_type' => $endType,
                'end_configuration' => match($endType) {
                    'SW' => 'SOCKET_WELD_BOTH_ENDS',
                    'SC' => 'THREADED_BOTH_ENDS',
                    default => null,
                },
                'class_designation' => $classDesignation,
                'reference_source' => $dimensions->source(),
            ],
        ];

        $lookup = $dimensions->lookupCoupling($endType, $classDesignation, $nps);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }

        $row = $lookup['row'];
        $lengthMm = $row['endToEndCouplingWmm'] ?? $row['endToEndCapPmm'] ?? $row['endToEndCoupletMmm'] ?? null;
        if ($lengthMm === null) {
            return self::unresolved($base, 'COUPLING_LENGTH_NOT_TABULATED_FOR_SOCKET_TABLE_6_1_2');
        }

        $lengthMm = self::positiveFinite($lengthMm, 'Coupling end-to-end W/P/M');

        $base['profile_parameters'] += [
            'nps' => $row['nps'],
            'body_length_mm' => $lengthMm,
            'outside_dia_mm' => $row['outsideDiaDmm'] ?? $row['outsideDiaCoupletEmm'] ?? null,
            'source_table' => $row['sourceTable'],
            'reference_row' => $row,
        ];

        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq'=>1,'role'=>'RUN','point_local_mm'=>[0.0,0.0,0.0],'outward_direction_local'=>[-1.0,0.0,0.0]],
                ['seq'=>2,'role'=>'RUN','point_local_mm'=>[$lengthMm,0.0,0.0],'outward_direction_local'=>[1.0,0.0,0.0]],
            ],
        ];
    }

    /** @param array<string,mixed> $p @return array<string,mixed> */
    private static function unresolved(array $p, string $reason): array
    {
        return $p + ['status'=>'UNRESOLVED','reason'=>$reason,'ports'=>[]];
    }

    private static function positiveFinite(mixed $v, string $label): float
    {
        if ((! is_int($v) && ! is_float($v)) || ! is_finite((float)$v) || (float)$v <= 0) throw new InvalidArgumentException($label.' must be finite and positive.');
        return (float)$v;
    }
}
