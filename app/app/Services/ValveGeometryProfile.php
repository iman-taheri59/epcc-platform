<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\ValveDimensions;
use InvalidArgumentException;

/**
 * Linear two-port geometry for valves (ASME B16.10 face-to-face / end-to-end).
 *
 * A valve is a tagged, directional component (INLET→OUTLET) whose length is
 * not a fabrication spool but a standard-defined distance between its two
 * connection planes. For straight patterns the length is A (RF flanged) or B
 * (BW), for angle patterns D/E (centre-to-face/end). This profile treats
 * straight valves as linear: origin at inlet face/centre, outlet along +X.
 *
 * Angle valves (ANGLE, Y_GLOBE etc.) are geometrically an elbow: they will be
 * handled as a separate profile if needed; for now they resolve as UNRESOLVED
 * when the symbol is D/E unless the caller explicitly requests angle geometry.
 */
final class ValveGeometryProfile
{
    public const STRAIGHT_PROFILE_ID = 'ASME_B16_10_VALVE_STRAIGHT_TWO_PORTS_V1';
    public const ANGLE_PROFILE_ID = 'ASME_B16_10_VALVE_ANGLE_TWO_PORTS_V1';
    public const PROFILE_REVISION = '1';

    /** @return array<string,mixed> */
    public static function resolve(
        ?string $valveType,
        ?string $pressureClass,
        ?string $nps,
        ?string $endType,
        ValveDimensions $dimensions,
        ?string $pattern = null,
        ?string $symbol = null,
    ): array {
        $valveType = $valveType === null || trim($valveType)==='' ? null : strtoupper(trim($valveType));
        $pressureClass = $pressureClass === null || trim((string)$pressureClass)==='' ? null : trim((string)$pressureClass);
        $nps = $nps === null || trim($nps)==='' ? null : trim($nps);
        $endType = $endType === null || trim($endType)==='' ? null : strtoupper(trim($endType));
        $pattern = $pattern === null || trim($pattern)==='' ? null : strtoupper(trim($pattern));
        $symbol = $symbol === null || trim($symbol)==='' ? null : strtoupper(trim($symbol));

        $isAngleSymbol = in_array($symbol, ['D','E'], true);
        $isAngleValveType = in_array($valveType, ['ANGLE','Y_GLOBE','Y_SWING_CHECK'], true);
        $isAngle = $isAngleSymbol || $isAngleValveType;
        $profileId = $isAngle ? self::ANGLE_PROFILE_ID : self::STRAIGHT_PROFILE_ID;

        $base = [
            'profile_id' => $profileId,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => $isAngle ? 'B16_10_VALVE_ANGLE_CENTRE_TO_FACE_V1' : 'B16_10_VALVE_STRAIGHT_FACE_TO_FACE_V1',
                'fitting_standard' => 'B16.10',
                'standard_code' => 'B16.10',
                'standard_edition_year' => 2022,
                'valve_type' => $valveType,
                'pressure_class' => $pressureClass,
                'end_type' => $endType,
                'pattern' => $pattern,
                'symbol' => $symbol,
                'reference_source' => $dimensions->source(),
            ],
        ];

        if ($valveType===null || $pressureClass===null || $nps===null || $endType===null) {
            $reason = $valveType===null ? 'VALVE_TYPE_REQUIRED' : ($pressureClass===null ? 'PRESSURE_CLASS_REQUIRED' : ($nps===null ? 'MISSING_NPS' : 'END_TYPE_REQUIRED'));
            return self::unresolved($base, $reason);
        }
        if ($endType === 'FL') $endType = 'RF';

        $lookup = $dimensions->lookup($valveType, $pressureClass, $nps, $endType, $pattern, $symbol);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string)($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }
        $row = $lookup['row'];
        $mm = $row['mm'] ?? null;
        $length = self::positiveFinite($mm, 'Valve face-to-face');

        $base['profile_parameters'] += [
            'nps' => $row['nps'],
            'dn' => $row['dn'] ?? null,
            'length_mm' => $length,
            'symbol_resolved' => $row['symbol'],
            'end_type_resolved' => $row['endType'],
            'source_table' => $row['sourceTable'] ?? null,
            'reference_row' => $row,
        ];

        if ($isAngle) {
            // Angle valve: centre at origin? For now model as elbow 90: inlet along -X, outlet along +Y
            // D is centre-to-face (RF), E is centre-to-end (BW)
            return $base + [
                'status' => 'RESOLVED',
                'ports' => [
                    ['seq'=>1,'role'=>'INLET','point_local_mm'=>[-$length,0,0],'outward_direction_local'=>[-1,0,0]],
                    ['seq'=>2,'role'=>'OUTLET','point_local_mm'=>[0,$length,0],'outward_direction_local'=>[0,1,0]],
                ],
            ];
        }

        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq'=>1,'role'=>'INLET','point_local_mm'=>[0,0,0],'outward_direction_local'=>[-1,0,0]],
                ['seq'=>2,'role'=>'OUTLET','point_local_mm'=>[$length,0,0],'outward_direction_local'=>[1,0,0]],
            ],
        ];
    }

    /** Resolve from a Component (infers valveType/class/NPS/end) */
    public static function resolveForComponent(
        \App\Models\Component $component,
        ValveDimensions $dimensions,
    ): array {
        $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
        $inlet = $ports->first(fn($p): bool => (string)$p->role === 'INLET');
        $nps = $inlet?->nominal_size ?? $component->nominal_size;
        $endType = $inlet?->end_type ?? 'FL';
        // Valve type from qualifier (GATE etc.) — Component templates use GATE/GLOBE/BALL/CHECK etc.
        $rawQualifier = strtoupper(trim((string)($component->fitting_qualifier ?? '')));
        // Map CHECK generic to SWING_CHECK for lookup (pack has specific)
        $valveTypeMap = [
            'CHECK' => 'SWING_CHECK',
            'GATE' => 'GATE',
            'GLOBE' => 'GLOBE',
            'BALL' => 'BALL',
            'BUTTERFLY' => 'BUTTERFLY',
            'PLUG' => 'PLUG',
            'NEEDLE' => null, // not in B16.10, will be UNRESOLVED
            'DIAPHRAGM' => null,
        ];
        $valveType = $valveTypeMap[$rawQualifier] ?? ($rawQualifier !== '' ? $rawQualifier : null);
        if ($valveType === null && $rawQualifier !== '') {
            // Try as is
            $valveType = $rawQualifier;
        }
        $pressureClass = $component->fitting_class_designation !== null ? (string)$component->fitting_class_designation : null;
        // If class is like 150, keep; if null, unresolved
        // Pattern not stored yet; keep null to allow any
        return self::resolve($valveType, $pressureClass, $nps, $endType, $dimensions);
    }

    /** @param array<string,mixed> $p @return array<string,mixed> */
    private static function unresolved(array $p, string $reason): array
    {
        return $p + ['status'=>'UNRESOLVED','reason'=>$reason,'ports'=>[]];
    }

    private static function positiveFinite(mixed $v, string $label): float
    {
        if ((! is_int($v) && ! is_float($v)) || ! is_finite((float)$v) || (float)$v <=0) throw new InvalidArgumentException($label.' must be finite and positive.');
        return (float)$v;
    }
}
