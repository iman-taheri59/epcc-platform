<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\OletDimensions;
use InvalidArgumentException;

/**
 * Branch outlet (olet) geometry — MSS SP-97 integrally reinforced.
 *
 * Unlike elbows/couplings which are two-port in-line fittings, an olet
 * welds its contoured saddle to the *wall* of the header pipe. The local
 * origin is the saddle crotch (lowest point of the fitting on the header
 * OD). The fitting is a single outward branch: height A (or C for socket
 * 90°) measured along the branch axis from crotch to the outlet face.
 *
 * For 45° outlets, MSS gives a range A Min/A Max (Top to Run along the
 * 45° axis); the profile exposes both and uses the mid for port placement.
 * Socket outlines add B Min. (minimum socket depth per B16.11).
 *
 * This profile is declared `attachesToBody=true` in the component template:
 * seq 1 RUN (FA) is the wall attachment, seq 2 BRANCH is the free outlet.
 * The pose service places the origin at the header wall and orients the
 * branch per the stored manual angles (azimuth/inclination/roll), exactly as
 * for tees/elbows but with a wall root.
 */
final class OletGeometryProfile
{
    public const PROFILE_ID = 'MSS_SP_97_OLET_BRANCH_OUTLET_V1';

    public const PROFILE_REVISION = '1';

    /** @return array<string,mixed> */
    public static function resolve(
        ?string $outletNps,
        ?int $angleDeg,
        ?string $endType,
        ?string $classDesignation,
        OletDimensions $dimensions,
        ?string $variant = null,
        ?string $headerNps = null,
    ): array {
        $angleDeg = $angleDeg !== null && in_array($angleDeg, [90,45], true) ? $angleDeg : null;
        $endType = $endType === null || trim($endType)==='' ? null : strtoupper(trim($endType));
        $classDesignation = $classDesignation === null || trim((string)$classDesignation)==='' ? null : strtoupper(trim((string)$classDesignation));
        $outletNps = $outletNps === null || trim($outletNps)==='' ? null : trim($outletNps);
        $headerNps = $headerNps === null || trim($headerNps)==='' ? null : trim($headerNps);
        $variant = $variant === null || trim($variant)==='' ? null : ucfirst(strtolower(trim($variant)));

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [0.0, 1.0, 0.0],
            'clocking_datum_local' => [1.0, 0.0, 0.0],
            'roll_affects_port_geometry' => true,
            'attaches_to_body' => true,
            'profile_parameters' => [
                'geometry_contract' => 'MSS_SP_97_OLET_WALL_BRANCH_V1',
                'fitting_standard' => 'MSS SP-97',
                'standard_code' => 'MSS SP-97',
                'standard_edition_year' => 2012,
                'branch_angle_deg' => $angleDeg,
                'end_type' => $endType,
                'class_designation' => $classDesignation,
                'variant' => $variant,
                'outlet_nps' => $outletNps,
                'header_nps' => $headerNps,
                'reference_source' => $dimensions->source(),
            ],
        ];

        // Infer variant for 90 BW if header provided
        if ($angleDeg===90 && $endType==='BW' && $variant===null && $headerNps!==null && $outletNps!==null) {
            // Normalize NPS via dimensions pipe reference would, but simple string compare for Full vs Reducing
            // If same string, treat as Full else Reducing. Canonical check happens in lookup.
            // Let dimensions decide; we just hint.
            // We don't set variant here; lookup will try Reducing then Full.
        }

        if ($outletNps===null || $angleDeg===null || $endType===null || $classDesignation===null) {
            $reason = $outletNps===null ? 'MISSING_OUTLET_NPS' : ($angleDeg===null ? 'ANGLE_REQUIRED' : ($endType===null ? 'END_TYPE_REQUIRED' : 'CLASS_REQUIRED'));
            return self::unresolved($base, $reason);
        }

        $lookup = $dimensions->lookupOutlet($outletNps, $angleDeg, $endType, $classDesignation, $variant);
        // If BW 90 and variant not specified and header provided, try to infer correctly via dedicated 90Bw path
        if (($lookup['status'] ?? null) !== 'AVAILABLE' && $angleDeg===90 && $endType==='BW' && $headerNps!==null) {
            $alt = $dimensions->lookup90Bw($outletNps, $classDesignation, $headerNps, $variant);
            if (($alt['status'] ?? null)==='AVAILABLE') $lookup = $alt;
        }
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string)($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }
        $row = $lookup['row'];

        // Height handling per table
        $bMin = $row['bMinMm'] ?? null;
        $cMax = $row['cMaxMm'] ?? null;
        $a = $row['aMm'] ?? null;
        $aMin = $row['aMinMm'] ?? null;
        $aMax = $row['aMaxMm'] ?? null;

        $height = null;
        $heightMin = null;
        $heightMax = null;
        $socketDepth = null;

        if ($angleDeg===90) {
            if ($endType==='SW') {
                // Table A4: C Max is height, B Min is socket depth
                $height = self::positiveFinite($cMax, 'Olet 90 SW C Max');
                $socketDepth = self::positiveFinite($bMin, 'Olet 90 SW B Min');
            } elseif ($endType==='TH' || $endType==='BW') {
                $height = self::positiveFinite($a, 'Olet 90 A');
                if ($bMin !== null) $socketDepth = (float)$bMin;
            }
        } else { // 45
            if ($endType==='BW') {
                // Table A5: A Min / A Max
                $heightMin = self::positiveFinite($aMin, 'Olet 45 BW A Min');
                $heightMax = self::positiveFinite($aMax, 'Olet 45 BW A Max');
                $height = ($heightMin + $heightMax) / 2.0;
            } elseif ($endType==='TH') {
                $heightMin = self::positiveFinite($aMin, 'Olet 45 TH A Min');
                $heightMax = self::positiveFinite($aMax, 'Olet 45 TH A Max');
                $height = ($heightMin + $heightMax) / 2.0;
            } elseif ($endType==='SW') {
                $heightMin = self::positiveFinite($aMin, 'Olet 45 SW A Min');
                $heightMax = self::positiveFinite($aMax, 'Olet 45 SW A Max');
                $height = ($heightMin + $heightMax) / 2.0;
                $socketDepth = self::positiveFinite($bMin, 'Olet 45 SW B Min');
            }
        }

        // Direction vectors: 90° branch along +Y, 45° along 45° in XY (+X,+Y) plane
        if ($angleDeg===90) {
            $dir = [0.0, 1.0, 0.0];
            $point = [0.0, $height, 0.0];
        } else {
            $c45 = 0.7071067811865475; // cos45 = sin45
            $dir = [$c45, $c45, 0.0];
            $point = [$height * $c45, $height * $c45, 0.0];
            // For 45° run axis is along X, so branch is angled 45° from run.
            // Anchor still at wall.
        }

        $base['profile_parameters'] += [
            'outlet_dn' => $row['outletDn'] ?? null,
            'source_table' => $row['sourceTable'],
            'branch_height_mm' => $height,
            'branch_height_min_mm' => $heightMin,
            'branch_height_max_mm' => $heightMax,
            'socket_depth_min_mm' => $socketDepth,
            'c_max_mm' => $cMax,
            'a_mm' => $a,
            'reference_row' => $row,
        ];

        // Ports: seq1 RUN is wall attachment (FA), seq2 BRANCH is free outlet.
        // RUN outward is into header (-Y for 90, -dir for 45). But for wall
        // attachment the relevant orientation is the branch outward; RUN
        // port marks the saddle.
        $runOutward = $angleDeg===90 ? [0.0, -1.0, 0.0] : [-$dir[0], -$dir[1], 0.0];
        // Branch outward is along dir
        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                [
                    'seq' => 1,
                    'role' => 'RUN',
                    'attaches_to_body' => true,
                    'point_local_mm' => [0.0, 0.0, 0.0],
                    'outward_direction_local' => $runOutward,
                    'end_type' => 'FA',
                ],
                [
                    'seq' => 2,
                    'role' => 'BRANCH',
                    'point_local_mm' => $point,
                    'outward_direction_local' => $dir,
                    'branch_height_mm' => $height,
                ],
            ],
        ];
    }

    /** Resolve from a Component (uses its ports to infer header/branch). */
    public static function resolveForComponent(
        \App\Models\Component $component,
        OletDimensions $dimensions,
    ): array {
        $ports = $component->relationLoaded('ports') ? $component->getRelation('ports') : $component->ports()->get();
        $runPort = $ports->first(fn($p): bool => (string)$p->role === 'RUN');
        $branchPort = $ports->first(fn($p): bool => (string)$p->role === 'BRANCH');
        $outletNps = $branchPort?->nominal_size ?? $component->nominal_size;
        $headerNps = $runPort?->nominal_size ?? null;

        // Determine endType from qualifier or branch port end_type
        $qualifier = strtoupper(trim((string)($component->fitting_qualifier ?? '')));
        $endMap = [
            'WELDOLET' => 'BW',
            'ELBOLET' => 'BW',
            'NIPOLET' => 'BW',
            'SOCKOLET' => 'SW',
            'THREDOLET' => 'TH',
        ];
        $endType = $endMap[$qualifier] ?? null;
        if ($endType===null) {
            $branchEndRaw = strtoupper(trim((string)($branchPort?->end_type ?? '')));
            $endType = match($branchEndRaw) {
                'BW' => 'BW',
                'SW' => 'SW',
                'SC','TH' => 'TH',
                'FA' => null,
                default => null,
            };
        }
        // Default: weldolet BW if still null
        if ($endType===null) $endType = 'BW';

        // Class designation: for BW STD/XS, for TH/SW 3000/6000
        $rawClass = $component->fitting_class_designation;
        $classDesignation = null;
        if ($rawClass !== null) {
            $classDesignation = (string)$rawClass;
            // For olets, class 3000/6000 numeric else MSS BW string
            // If stored integer 3000 for TH/SW that's fine; for BW the pack expects STD/XS/SCH160
            // Currently Component stores integer, so BW case would be unmapped.
            // Infer: if BW and numeric class provided, map to STD? But better treat numeric as mismatch and default.
            if ($endType==='BW' && in_array($classDesignation, ['3000','6000'], true)) {
                // Numeric on BW likely not intended; fall back to STD
                $classDesignation = 'STD';
            }
        }
        if ($classDesignation===null) {
            $classDesignation = match($endType) {
                'BW' => 'STD',
                'SW','TH' => '3000',
            };
        }
        // Normalize BW 45 special class
        if ($endType==='BW' && $classDesignation==='STD' && self::looksLike45($component)) {
            $classDesignation = 'STD/XS';
        }

        $angleDeg = 90;
        // ELBOLET and NIPOLET historically could be 45? For now keep 90 unless qualifier indicates 45
        // We treat 45 only if an explicit angle attribute exists; check for branch angle metadata in component remark? Not.
        // Allow 45 if branchPort end_type suggests? No. Keep 90 default; 45 is reachable via direct resolve() with angle 45.
        if (in_array($qualifier, ['ELBOLET'], true) && self::looksLike45($component)) {
            $angleDeg = 45;
        }

        $variant = null;
        if ($endType==='BW' && $angleDeg===90) {
            // Infer Reducing vs Full from header vs outlet equality
            if ($headerNps!==null && $outletNps!==null) {
                // Use canonical compare via string equality; proper canonical would need PipeReference but approximate
                $variant = (trim((string)$headerNps) === trim((string)$outletNps)) ? 'Full' : 'Reducing';
            }
        }

        return self::resolve($outletNps, $angleDeg, $endType, $classDesignation, $dimensions, $variant, $headerNps);
    }

    private static function looksLike45(\App\Models\Component $component): bool
    {
        // Heuristic: check if component has any stored angle hint. Currently no column, so false.
        // Reserved for future where fitting_qualifier might carry _45 suffix or a JSON attribute.
        $q = strtoupper((string)($component->fitting_qualifier ?? ''));
        if (str_contains($q, '45')) return true;
        return false;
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
