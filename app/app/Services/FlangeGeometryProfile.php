<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FlangeDimensions;
use InvalidArgumentException;

/**
 * Geometry for B16.5 flanges (WN, SO, BL etc.) - length is hub/face thickness.
 *
 * Flange is a two-port component (BW -> FL) whose length is the "length through hub" Y
 * for hubbed flanges, or tf for blind. This profile treats it as linear: origin at BW weld end,
 * FL face at +X at distance Y (or tf for blind). For WN, Y includes hub + thickness.
 */
final class FlangeGeometryProfile
{
    public const PROFILE_ID = 'ASME_B16_5_FLANGE_TWO_PORTS_V1';
    public const PROFILE_REVISION = '1';

    /** @return array<string,mixed> */
    public static function resolve(
        ?string $nps,
        ?int $class,
        ?string $flangeType,
        FlangeDimensions $dimensions,
    ): array {
        $nps = $nps === null || trim($nps)==='' ? null : trim($nps);
        $flangeType = $flangeType === null || trim($flangeType)==='' ? null : strtoupper(trim($flangeType));

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0,0.0,0.0],
            'primary_axis_local' => [1.0,0.0,0.0],
            'clocking_datum_local' => [0.0,1.0,0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'B16_5_FLANGE_LENGTH_THROUGH_HUB_V1',
                'fitting_standard' => 'B16.5',
                'standard_code' => 'B16.5',
                'standard_edition_year' => 2025,
                'flange_type' => $flangeType,
                'pressure_class' => $class,
                'reference_source' => $dimensions->source(),
            ],
        ];

        if ($nps===null || $class===null || $flangeType===null) {
            $reason = $nps===null ? 'MISSING_NPS' : ($class===null ? 'CLASS_REQUIRED' : 'FLANGE_TYPE_REQUIRED');
            return self::unresolved($base,$reason);
        }

        $lookup = $dimensions->lookup($nps,$class,$flangeType);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string)($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }
        $row = $lookup['row'];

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
        // Flange ports: one BW, one FL. Use component nominal_size.
        $nps = $component->nominal_size;
        $class = $component->fitting_class_designation !== null ? (int)$component->fitting_class_designation : null;
        $flangeType = $component->fitting_qualifier !== null ? strtoupper(trim((string)$component->fitting_qualifier)) : null;
        // Map qualifier aliases: THD -> THREADED, etc. Already handled in switch
        return self::resolve($nps,$class,$flangeType,$dimensions);
    }

    private static function unresolved(array $p, string $reason): array
    {
        return $p + ['status'=>'UNRESOLVED','reason'=>$reason,'ports'=>[]];
    }
}
