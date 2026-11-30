<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\ForgedFittingDimensions;
use App\Support\Reference\PipeReference;
use InvalidArgumentException;

/**
 * Two-port linear geometry for ASME B16.11-2021 Table 6.1-6 hex bushings.
 *
 * Hex bushings are the only B16.11 bushing form (HEX_PLUG_BUSHING row). They
 * are threaded (SC) Class 3000, NPS 1/8..4, and are *reducing*: LARGE external
 * thread at seq 1 and SMALL internal thread at seq 2. Table gives for each
 * nominal size (external):
 *  - F = nominal width across flats
 *  - H = min hex height as plug
 *  - G = min hex height as bushing (missing for 1/8, falls back to H)
 *
 * Geometry contract: linear along +X. LARGE port at origin outward -X,
 * SMALL port at [G,0,0] outward +X. Body length = G (or H when G absent).
 * There is no socket depth or weld gap model. The profile is sourced: it
 * never interpolates across NPS/class and never synthesizes inch/mm.
 * The bushing is reducing: documented constraint LARGE npsDecimal > SMALL
 * npsDecimal; otherwise UNRESOLVED (SIZE_RULE violated).
 */
final class ForgedBushingGeometryProfile
{
    public const PROFILE_ID = 'ASME_B16_11_HEX_BUSHING_TWO_PORTS_V1';
    public const PROFILE_REVISION = '1';

    /**
     * @return array<string,mixed>
     */
    public static function resolve(
        ?string $largeNps,
        ?string $smallNps,
        ForgedFittingDimensions $dimensions,
        PipeReference $pipe,
    ): array {
        $largeNps = $largeNps === null || trim($largeNps) === '' ? null : trim($largeNps);
        $smallNps = $smallNps === null || trim($smallNps) === '' ? null : trim($smallNps);

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'B16_11_HEX_BUSHING_REDUCING_LINEAR_V1',
                'fitting' => 'HEX_PLUG_BUSHING',
                'fitting_standard' => 'B16.11',
                'standard_code' => 'B16.11',
                'standard_edition_year' => 2021,
                'end_type' => 'SC',
                'end_configuration' => 'THREADED_BOTH_ENDS',
                'class_designation' => 3000,
                'plug_form' => 'HEX',
                'size_rule' => 'LARGE_GT_SMALL',
                'source_table' => 'Table 6.1-6',
                'reference_source' => $dimensions->source(),
            ],
        ];

        if ($largeNps === null || $largeNps === '') {
            return self::unresolved($base, 'LARGE_NPS_REQUIRED');
        }
        if ($smallNps === null || $smallNps === '') {
            return self::unresolved($base, 'SMALL_NPS_REQUIRED');
        }

        $largeSize = $pipe->resolveLabel($largeNps);
        $smallSize = $pipe->resolveLabel($smallNps);
        if ($largeSize === null || $smallSize === null) {
            return self::unresolved($base, 'SIZE_NOT_IN_PIPE_REFERENCE');
        }
        if ($largeSize->nps !== $largeNps || $smallSize->nps !== $smallNps) {
            // Non-canonical label (e.g. 1.25 vs 1 1/4) — require canonical.
            return self::unresolved($base, 'NPS_LABEL_NOT_CANONICAL');
        }
        if ($largeSize->npsDecimal <= $smallSize->npsDecimal) {
            return self::unresolved($base, 'SIZE_RULE_LARGE_MUST_EXCEED_SMALL');
        }

        $lookup = $dimensions->lookupPlug('HEX_PLUG_BUSHING', $largeNps);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }

        $row = $lookup['row'];
        if (! isset($row['nominalWidthFlatsFmm'], $row['minHexHeightPlugHmm'])) {
            return self::unresolved($base, 'BUSHING_DIMENSION_ROW_INVALID');
        }

        $f = self::positiveFinite($row['nominalWidthFlatsFmm'], 'Hex bushing nominalWidthFlats F');
        $h = self::positiveFinite($row['minHexHeightPlugHmm'], 'Hex bushing minHexHeight H');
        $gRaw = $row['minHexHeightBushingGmm'] ?? null;
        $g = $gRaw !== null ? self::positiveFinite($gRaw, 'Hex bushing minHexHeight G') : null;

        $bodyLength = $g ?? $h;

        $base['profile_parameters'] += [
            'nps_large' => $row['nps'],
            'nps_small' => $smallSize->nps,
            'nps_large_dec' => $largeSize->npsDecimal,
            'nps_small_dec' => $smallSize->npsDecimal,
            'nominal_width_flats_F_mm' => $f,
            'min_hex_height_plug_H_mm' => $h,
            'min_hex_height_bushing_G_mm' => $g,
            'body_length_mm' => $bodyLength,
            'body_length_source_symbol' => $g !== null ? 'G' : 'H',
            'reference_row' => $row,
        ];

        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq' => 1, 'role' => 'LARGE', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
                ['seq' => 2, 'role' => 'SMALL', 'point_local_mm' => [$bodyLength, 0.0, 0.0], 'outward_direction_local' => [1.0, 0.0, 0.0]],
            ],
        ];
    }

    /** @param array<string,mixed> $p @return array<string,mixed> */
    private static function unresolved(array $p, string $reason): array
    {
        return $p + ['status' => 'UNRESOLVED', 'reason' => $reason, 'ports' => []];
    }

    private static function positiveFinite(mixed $v, string $label): float
    {
        if ((! is_int($v) && ! is_float($v)) || ! is_finite((float) $v) || (float) $v <= 0) {
            throw new InvalidArgumentException($label . ' must be finite and positive.');
        }
        return (float) $v;
    }
}
