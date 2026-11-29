<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FlangeDimensions;
use InvalidArgumentException;

/**
 * Geometry for B16.5 / B16.47 flanges (WN, SO, BL etc.) - length is hub/face thickness.
 *
 * Flange is a two-port component (BW -> FL) whose length is the "length through hub" Y
 * for hubbed flanges, or tf for blind. This profile treats it as linear: origin at BW weld end,
 * FL face at +X at distance Y (or tf for blind). For WN, Y includes hub + thickness.
 *
 * B16.5 (1/2-24, 150-2500) and B16.47 (26-60, Series A/B) share the same contract.
 * Pack is dual-unit (mm + inch); this profile resolves length in MM (coordinate_unit
 * stays MM) but reference_row carries both …Mm and …In for downstream consumers.
 * Series is inferred from component when available; default for ambiguous B16.47 sizes is Series A (SP-44).
 */
final class FlangeGeometryProfile
{
    public const PROFILE_ID = 'ASME_B16_5_47_FLANGE_TWO_PORTS_V1';
    public const PROFILE_REVISION = '2';

    /** @return array<string,mixed> */
    public static function resolve(
        ?string $nps,
        ?int $class,
        ?string $flangeType,
        FlangeDimensions $dimensions,
        ?string $series = null,
        ?string $standard = null,
    ): array {
        $nps = $nps === null || trim($nps)==='' ? null : trim($nps);
        $flangeType = $flangeType === null || trim($flangeType)==='' ? null : strtoupper(trim($flangeType));
        $series = $series === null || trim($series)==='' ? null : strtoupper(trim($series));
        $standard = $standard === null || trim($standard)==='' ? null : strtoupper(trim($standard));

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0,0.0,0.0],
            'primary_axis_local' => [1.0,0.0,0.0],
            'clocking_datum_local' => [0.0,1.0,0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'B16_5_47_FLANGE_LENGTH_THROUGH_HUB_V1',
                'fitting_standard' => $standard ?? 'B16.5',
                'standard_code' => $standard ?? 'B16.5',
                'standard_edition_year' => 2025,
                'flange_type' => $flangeType,
                'pressure_class' => $class,
                'flange_series' => $series,
                'reference_source' => $dimensions->source(),
            ],
        ];

        if ($nps===null || $class===null || $flangeType===null) {
            $reason = $nps===null ? 'MISSING_NPS' : ($class===null ? 'CLASS_REQUIRED' : 'FLANGE_TYPE_REQUIRED');
            return self::unresolved($base,$reason);
        }

        $lookup = $dimensions->lookup($nps,$class,$flangeType,$series,$standard);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string)($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }
        $row = $lookup['row'];

        // Enrich base with resolved standard/series from row if caller didn't specify
        $resolvedStandard = $row['standard'] ?? $standard ?? 'B16.5';
        $resolvedSeries = $row['series'] ?? $series;
        $base['profile_parameters']['standard_code'] = $resolvedStandard;
        $base['profile_parameters']['fitting_standard'] = $resolvedStandard;
        $base['profile_parameters']['flange_series'] = $resolvedSeries;
        if ($resolvedStandard === 'B16.47') {
            $base['profile_parameters']['standard_edition_year'] = 2020;
        }

        // Select length based on flange type
        $length = null;
        $field = null;
        switch ($flangeType) {
            case 'WN':
                $length = $row['lengthThroughHubWnMm'] ?? $row['lengthThroughHubThreadedMm'] ?? null;
                $field = 'lengthThroughHubWnMm';
                break;
            case 'SO':
            case 'SW':
            case 'THD':
            case 'THREADED':
                $length = $row['lengthThroughHubThreadedMm'] ?? null;
                $field = 'lengthThroughHubThreadedMm';
                break;
            case 'LJ':
            case 'LAP':
                $length = $row['lengthThroughHubLappedMm'] ?? null;
                $field = 'lengthThroughHubLappedMm';
                break;
            case 'BL':
            case 'BLIND':
                $length = $row['tfMm'] ?? null;
                $field = 'tfMm';
                break;
            default:
                return self::unresolved($base, 'FLANGE_TYPE_NOT_SUPPORTED');
        }

        if ($length === null || ! is_numeric($length) || (float)$length <=0) {
            return self::unresolved($base, 'FLANGE_LENGTH_NOT_TABULATED');
        }
        $length = (float)$length;

        $base['profile_parameters'] += [
            'nps' => $row['nps'],
            'dn' => $row['dn'] ?? null,
            'length_mm' => $length,
            'length_field' => $field,
            'od_mm' => $row['odMm'] ?? null,
            'tf_mm' => $row['tfMm'] ?? null,
            'source_table' => $row['sourceTable'] ?? null,
            'reference_row' => $row,
        ];

        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq'=>1,'role'=>'RUN','point_local_mm'=>[0,0,0],'outward_direction_local'=>[-1,0,0]],
                ['seq'=>2,'role'=>'RUN','point_local_mm'=>[$length,0,0],'outward_direction_local'=>[1,0,0]],
            ],
        ];
    }

    public static function resolveForComponent(
        \App\Models\Component $component,
        FlangeDimensions $dimensions,
    ): array {
        $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
        $nps = $component->nominal_size;
        $class = $component->fitting_class_designation !== null ? (int)$component->fitting_class_designation : null;
        $flangeType = $component->fitting_qualifier !== null ? strtoupper(trim((string)$component->fitting_qualifier)) : null;
        // Try to infer series/standard from component's fitting_standard if it encodes series (e.g., B16.47A)
        $rawStd = $component->fitting_standard !== null ? strtoupper(trim((string)$component->fitting_standard)) : null;
        $series = null;
        $standard = $rawStd;
        if ($rawStd === 'B16.47A') { $standard='B16.47'; $series='A'; }
        elseif ($rawStd === 'B16.47B') { $standard='B16.47'; $series='B'; }
        // Future: if component gains a dedicated flange_series column, read it here:
        // $series = $component->flange_series ?? $series;

        return self::resolve($nps,$class,$flangeType,$dimensions,$series,$standard);
    }

    private static function unresolved(array $p, string $reason): array
    {
        return $p + ['status'=>'UNRESOLVED','reason'=>$reason,'ports'=>[]];
    }
}
