<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FittingDimensions;
use InvalidArgumentException;

/**
 * Source-backed local port geometry for ASME B16.9 lap joint stub ends (Table 6.1-9).
 *
 * Table 6.1-9 tabulates per NPS:
 *  - barrel outside diameter Max/Min (mm)
 *  - long pattern length F (mm) and short pattern length F (mm)
 *  - fillet radius R (mm) and lap diameter G (mm)
 *  - lap thickness T is not tabulated; not less than pipe wall (B16.9 Note 2).
 *
 * Geometry model:
 *  - Local origin at the barrel weld centre (port 1). Local +X points from
 *    the barrel toward the lap face. The lap sits at [F,0,0].
 *  - Ports: seq1 RUN (barrel, BW) at [0,0,0] outward [-1,0,0],
 *           seq2 RUN (lap, FL-facing) at [F,0,0] outward [+1,0,0].
 *  - The stub end is axisymmetric; roll does not affect port geometry.
 *  - G, R and the barrel OD range are carried as reference parameters for
 *    downstream MTO / clash consumers — they do not create a third port.
 */
final class LapJointStubEndGeometryProfile
{
    public const LONG_PATTERN_PROFILE_ID = 'ASME_B16_9_LAP_JOINT_STUB_END_LONG_TWO_PORTS_V1';
    public const SHORT_PATTERN_PROFILE_ID = 'ASME_B16_9_LAP_JOINT_STUB_END_SHORT_TWO_PORTS_V1';

    public const PROFILE_REVISION = '1';

    public const SUPPORTED_QUALIFIERS = ['LONG_PATTERN', 'SHORT_PATTERN', 'LONG', 'SHORT'];

    /**
     * Resolve one stub-end instance from the pinned B16.9 dimension reference.
     *
     * @return array<string, mixed>
     */
    public static function resolve(
        ?string $qualifier,
        ?string $nps,
        FittingDimensions $dimensions,
    ): array {
        $rawQualifier = $qualifier;
        $qualifier = $qualifier === null || trim($qualifier) === ''
            ? null
            : strtoupper(trim($qualifier));
        // Normalize short aliases LONG/SHORT -> LONG_PATTERN/SHORT_PATTERN
        $qualifier = match ($qualifier) {
            'LONG' => 'LONG_PATTERN',
            'SHORT' => 'SHORT_PATTERN',
            default => $qualifier,
        };
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);

        $isLong = $qualifier === 'LONG_PATTERN';
        $isShort = $qualifier === 'SHORT_PATTERN';
        $isSupported = $isLong || $isShort;

        $profileId = $isLong ? self::LONG_PATTERN_PROFILE_ID : ($isShort ? self::SHORT_PATTERN_PROFILE_ID : self::LONG_PATTERN_PROFILE_ID);

        $profile = [
            'profile_id' => $profileId,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'B16_9_LAP_JOINT_STUB_END_F_V1',
                'fitting_qualifier' => $qualifier,
                'raw_qualifier' => $rawQualifier,
                'anchor_port_seq' => 1,
                'reference_source' => $dimensions->source(),
            ],
        ];

        if ($qualifier === null) {
            return self::unresolved($profile, 'MISSING_QUALIFIER');
        }
        if (! $isSupported) {
            return self::unresolved($profile, 'QUALIFIER_NOT_COVERED');
        }
        if ($nps === null) {
            return self::unresolved($profile, 'MISSING_NPS');
        }

        $lookup = $dimensions->lookup('STUB_END', $qualifier, $nps);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($profile, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }

        $row = $lookup['row'];
        $f = $row['mm'] ?? null;
        $barrelMax = $row['barrelOdMaxMm'] ?? null;
        $barrelMin = $row['barrelOdMinMm'] ?? null;
        $r = $row['filletRmm'] ?? null;
        $g = $row['lapDiaGmm'] ?? null;

        foreach (['F' => $f, 'barrelOdMax' => $barrelMax, 'barrelOdMin' => $barrelMin, 'R' => $r, 'G' => $g] as $field => $value) {
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value) || (float) $value <= 0.0) {
                throw new InvalidArgumentException("The B16.9 stub-end {$field} must be finite and positive.");
            }
        }
        if (($row['dimension'] ?? null) !== 'LENGTH' || ($row['symbol'] ?? null) !== 'F' || ($row['sourceTable'] ?? null) !== 'Table 6.1-9') {
            throw new InvalidArgumentException('The B16.9 stub-end geometry profile requires Table 6.1-9 LENGTH F.');
        }
        if ((float) $barrelMin >= (float) $barrelMax) {
            throw new InvalidArgumentException('Stub-end barrel Min must be < Max.');
        }

        $fFloat = (float) $f;

        $profile['profile_parameters'] += [
            'nps' => $row['nps'],
            'pattern_length_F_mm' => $fFloat,
            'dimension' => $row['dimension'],
            'dimension_symbol' => $row['symbol'],
            'source_table' => $row['sourceTable'],
            'barrel_od_max_mm' => (float) $barrelMax,
            'barrel_od_min_mm' => (float) $barrelMin,
            'fillet_R_mm' => (float) $r,
            'lap_G_mm' => (float) $g,
            'standard_code' => $lookup['source']['standard']['code'] ?? 'B16.9',
            'standard_edition_year' => $lookup['source']['standard']['editionYear'] ?? null,
            'reference_row' => $row,
        ];

        return $profile + [
            'status' => 'RESOLVED',
            'ports' => [
                [
                    'seq' => 1,
                    'role' => 'RUN',
                    'point_local_mm' => [0.0, 0.0, 0.0],
                    'outward_direction_local' => [-1.0, 0.0, 0.0],
                ],
                [
                    'seq' => 2,
                    'role' => 'RUN',
                    'point_local_mm' => [$fFloat, 0.0, 0.0],
                    'outward_direction_local' => [1.0, 0.0, 0.0],
                ],
            ],
        ];
    }

    /** @param array<string, mixed> $profile @return array<string, mixed> */
    private static function unresolved(array $profile, string $reason): array
    {
        return $profile + [
            'status' => 'UNRESOLVED',
            'reason' => $reason,
            'ports' => [],
        ];
    }
}
