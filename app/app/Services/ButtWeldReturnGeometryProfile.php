<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FittingDimensions;
use InvalidArgumentException;

/**
 * Source-backed local port geometry for ASME B16.9 returns (180°).
 *
 * Covers:
 *  - Table 6.1-3 Long Radius Returns (LONG_RADIUS_180, qualifiers 180LR)
 *  - Table 6.1-5 Short Radius 180° Returns (SHORT_RADIUS_180, qualifiers 180SR)
 *
 * The local origin is port 1's centre. Local +X points from port 1 toward
 * port 2 (centre-to-centre O). Both ports face the same direction (-Y) as
 * the 180° U-bend returns on itself; the back of the bend lies at +Y with
 * back-to-face K measured from the port faces to the extreme fibre.
 *
 * Ports: seq1 RUN at [0,0,0] outward [0,-1,0], seq2 RUN at [O,0,0] outward
 * [0,-1,0]. Roll about the primary axis (X) clocks the bend plane.
 */
final class ButtWeldReturnGeometryProfile
{
    public const LONG_RADIUS_PROFILE_ID = 'ASME_B16_9_BW_RETURN_LR_180_TWO_PORTS_V1';
    public const SHORT_RADIUS_PROFILE_ID = 'ASME_B16_9_BW_RETURN_SR_180_TWO_PORTS_V1';

    public const PROFILE_REVISION = '1';

    public const SUPPORTED_QUALIFIERS = ['180LR', '180SR'];

    /**
     * Resolve one BW return instance from the pinned B16.9 dimension reference.
     *
     * @return array<string, mixed>
     */
    public static function resolve(
        ?string $qualifier,
        ?string $nps,
        FittingDimensions $dimensions,
    ): array {
        $qualifier = $qualifier === null || trim($qualifier) === ''
            ? null
            : strtoupper(trim($qualifier));
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);

        $isLong = $qualifier === '180LR';
        $isShort = $qualifier === '180SR';
        $isSupported = $isLong || $isShort;

        $profileId = $isLong ? self::LONG_RADIUS_PROFILE_ID : ($isShort ? self::SHORT_RADIUS_PROFILE_ID : self::LONG_RADIUS_PROFILE_ID);
        $packQualifier = match ($qualifier) {
            '180LR' => 'LONG_RADIUS_180',
            '180SR' => 'SHORT_RADIUS_180',
            default => null,
        };

        $profile = [
            'profile_id' => $profileId,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => true,
            'profile_parameters' => [
                'geometry_contract' => 'B16_9_BW_RETURN_180_CENTRE_TO_CENTRE_O_V1',
                'fitting_qualifier' => $qualifier,
                'pack_qualifier' => $packQualifier,
                'bend_angle_deg' => 180.0,
                'bend_plane_local' => 'LOCAL_XY',
                'anchor_port_seq' => 1,
                'reference_source' => $dimensions->source(),
            ],
        ];

        if ($qualifier === null) {
            return self::unresolved($profile, 'MISSING_QUALIFIER');
        }
        if (! $isSupported) {
            return self::unresolved($profile, $qualifier === '45' ? 'RADIUS_UNSPECIFIED' : 'QUALIFIER_NOT_COVERED');
        }
        if ($nps === null) {
            return self::unresolved($profile, 'MISSING_NPS');
        }

        $lookup = $dimensions->lookup('ELBOW', $packQualifier, $nps);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($profile, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }

        $row = $lookup['row'];
        $centerToCenterO = $row['mm'] ?? null;
        $backToFaceK = $row['backToFaceKmm'] ?? null;
        if ((! is_int($centerToCenterO) && ! is_float($centerToCenterO)) || ! is_finite((float) $centerToCenterO) || (float) $centerToCenterO <= 0.0) {
            throw new InvalidArgumentException('The B16.9 return centre-to-centre O must be finite and positive.');
        }
        if ((! is_int($backToFaceK) && ! is_float($backToFaceK)) || ! is_finite((float) $backToFaceK) || (float) $backToFaceK <= 0.0) {
            throw new InvalidArgumentException('The B16.9 return back-to-face K must be finite and positive.');
        }
        if (($row['dimension'] ?? null) !== 'CENTRE_TO_CENTRE' || ($row['symbol'] ?? null) !== 'O') {
            throw new InvalidArgumentException('The B16.9 return geometry profile requires Table 6.1-3/5 CENTRE_TO_CENTRE O.');
        }
        $expectedTable = $isLong ? 'Table 6.1-3' : 'Table 6.1-5';
        if (($row['sourceTable'] ?? null) !== $expectedTable) {
            throw new InvalidArgumentException('The B16.9 return geometry source table mismatch.');
        }

        $o = (float) $centerToCenterO;
        $k = (float) $backToFaceK;

        $profile['profile_parameters'] += [
            'nps' => $row['nps'],
            'center_to_center_O_mm' => $o,
            'back_to_face_K_mm' => $k,
            'dimension' => $row['dimension'],
            'dimension_symbol' => $row['symbol'],
            'back_dimension_symbol' => 'K',
            'source_table' => $row['sourceTable'],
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
                    'outward_direction_local' => [0.0, -1.0, 0.0],
                ],
                [
                    'seq' => 2,
                    'role' => 'RUN',
                    'point_local_mm' => [$o, 0.0, 0.0],
                    'outward_direction_local' => [0.0, -1.0, 0.0],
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
