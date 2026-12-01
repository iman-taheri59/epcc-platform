<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FittingDimensions;
use App\Support\Reference\PipeReference;
use InvalidArgumentException;

/**
 * Source-backed local port geometry for MSS SP-95 swage nipples.
 *
 * Swage is the plain-end (PL) reducing counterpart to the butt-weld reducer:
 * two-port linear, LARGE at origin outward -X, SMALL at +X at distance H.
 * For CONCENTRIC the ports are coaxial; for ECCENTRIC the small bore is offset
 * by (OD_large - OD_small)/2 along +Y (flat side), identical to B16.9 reducer
 * eccentric math but with PL ends.
 *
 * Current reference source is B16.9 Table 6.1-11 H (fitting-dimensions pack)
 * used as synthetic MSS SP-95 length pending a primary MSS SP-95 transcription.
 * The pack is labelled MSS SP-95 and the lookup is via FittingDimensions REDUCER
 * H — this keeps the "no interpolation, exact rows" rule: outside the H table
 * the profile is UNRESOLVED.
 *
 * @see ButtWeldReducerGeometryProfile for the BW equivalent.
 */
final class SwageGeometryProfile
{
    public const CONCENTRIC_PROFILE_ID = 'MSS_SP_95_SWAGE_CONCENTRIC_TWO_PORTS_V1';
    public const ECCENTRIC_PROFILE_ID = 'MSS_SP_95_SWAGE_ECCENTRIC_TWO_PORTS_V1';
    public const PROFILE_REVISION = '1';
    public const SUPPORTED_QUALIFIERS = ['CONCENTRIC', 'ECCENTRIC'];

    /**
     * @return array<string,mixed>
     */
    public static function resolve(
        ?string $largeNps,
        ?string $smallNps,
        ?string $qualifier,
        FittingDimensions $dimensions,
        PipeReference $pipe,
    ): array {
        $largeNps = $largeNps === null || trim($largeNps) === '' ? null : trim($largeNps);
        $smallNps = $smallNps === null || trim($smallNps) === '' ? null : trim($smallNps);
        $qualifier = $qualifier === null || trim($qualifier) === '' ? null : strtoupper(trim($qualifier));

        $profileId = match ($qualifier) {
            'ECCENTRIC' => self::ECCENTRIC_PROFILE_ID,
            default => self::CONCENTRIC_PROFILE_ID,
        };

        $profile = [
            'profile_id' => $profileId,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => $qualifier === 'ECCENTRIC',
            'profile_parameters' => [
                'geometry_contract' => $qualifier === 'ECCENTRIC'
                    ? 'MSS_SP_95_SWAGE_ECCENTRIC_H_WITH_FLAT_OFFSET_V1'
                    : 'MSS_SP_95_SWAGE_CONCENTRIC_H_V1',
                'fitting_qualifier' => $qualifier,
                'fitting_standard' => 'MSS SP-95',
                'standard_code' => 'MSS SP-95',
                'standard_edition_year' => 2019,
                'anchor_port_seq' => 1,
                'anchor_port_role' => 'LARGE',
                'bend_plane_local' => $qualifier === 'ECCENTRIC' ? 'LOCAL_XY' : null,
                'end_type_large' => 'PL',
                'end_type_small' => 'PL',
                'reference_source' => $dimensions->source(),
                'length_source_table' => 'Table 6.1-11 (B16.9 H synthetic for MSS SP-95)',
                'length_source_note' => 'Synthetic — MSS SP-95 primary transcription pending; H from B16.9 Table 6.1-11 used as length',
            ],
        ];

        if ($qualifier === null || !in_array($qualifier, self::SUPPORTED_QUALIFIERS, true)) {
            return self::unresolved($profile, $qualifier === null ? 'MISSING_QUALIFIER' : 'QUALIFIER_NOT_COVERED');
        }
        if ($largeNps === null) {
            return self::unresolved($profile, 'MISSING_LARGE_NPS');
        }

        // Guard LARGE > SMALL via PipeReference decimals before lookup, matching BUSHING pattern.
        if ($smallNps !== null) {
            $largeSize = $pipe->resolveLabel($largeNps);
            $smallSize = $pipe->resolveLabel($smallNps);
            if ($largeSize === null || $smallSize === null) {
                return self::unresolved($profile, 'SIZE_NOT_IN_PIPE_REFERENCE');
            }
            if ($largeSize->npsDecimal <= $smallSize->npsDecimal) {
                return self::unresolved($profile, 'SIZE_RULE_LARGE_MUST_EXCEED_SMALL');
            }
        }

        // Length from B16.9 REDUCER H — synthetic for MSS SP-95 until primary SP-95 pack exists.
        $lookup = $dimensions->lookup('REDUCER', $qualifier, $largeNps);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || !is_array($lookup['row'] ?? null)) {
            return self::unresolved($profile, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }

        $row = $lookup['row'];
        $hMm = $row['mm'] ?? null;
        if ((!is_int($hMm) && !is_float($hMm)) || !is_finite((float) $hMm) || (float) $hMm <= 0.0) {
            throw new InvalidArgumentException('The swage length H must be finite and positive.');
        }
        if (($row['dimension'] ?? null) !== 'LENGTH'
            || ($row['symbol'] ?? null) !== 'H'
            || ($row['sourceTable'] ?? null) !== 'Table 6.1-11') {
            throw new InvalidArgumentException('The swage geometry profile requires Table 6.1-11 H row.');
        }

        $h = (float) $hMm;
        $profile['profile_parameters'] += [
            'large_nps' => $row['nps'],
            'small_nps' => $smallNps,
            'end_to_end_h_mm' => $h,
            'dimension' => $row['dimension'],
            'dimension_symbol' => $row['symbol'],
            'source_table' => $row['sourceTable'],
            'reference_row' => $row,
        ];

        $offsetY = 0.0;
        if ($qualifier === 'ECCENTRIC') {
            if ($smallNps === null) {
                return self::unresolved($profile, 'ECCENTRIC_REQUIRES_SMALL_NPS');
            }
            $largeSize = $pipe->resolveLabel($largeNps);
            $smallSize = $pipe->resolveLabel($smallNps);
            if ($largeSize === null || $smallSize === null) {
                return self::unresolved($profile, 'ECCENTRIC_SIZE_NOT_IN_REFERENCE');
            }
            if ($smallSize->odMm >= $largeSize->odMm) {
                return self::unresolved($profile, 'ECCENTRIC_SMALL_MUST_BE_SMALLER');
            }
            $offsetY = ($largeSize->odMm - $smallSize->odMm) / 2.0;
            $profile['profile_parameters']['eccentric_offset_y_mm'] = $offsetY;
            $profile['profile_parameters']['large_od_mm'] = $largeSize->odMm;
            $profile['profile_parameters']['small_od_mm'] = $smallSize->odMm;
        }

        return $profile + [
            'status' => 'RESOLVED',
            'ports' => [
                [
                    'seq' => 1,
                    'role' => 'LARGE',
                    'point_local_mm' => [0.0, 0.0, 0.0],
                    'outward_direction_local' => [-1.0, 0.0, 0.0],
                ],
                [
                    'seq' => 2,
                    'role' => 'SMALL',
                    'point_local_mm' => [$h, $offsetY, 0.0],
                    'outward_direction_local' => [1.0, 0.0, 0.0],
                ],
            ],
        ];
    }

    /** @param array<string,mixed> $profile @return array<string,mixed> */
    private static function unresolved(array $profile, string $reason): array
    {
        return $profile + [
            'status' => 'UNRESOLVED',
            'reason' => $reason,
            'ports' => [],
        ];
    }
}
