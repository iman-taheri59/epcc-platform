<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\RingJointGasketDimensions;

/**
 * Linear two-port geometry for ASME B16.20 ring-joint gaskets (FL-FL).
 *
 * Ring is an inter-flange metallic sealing element (oval/octagonal R, pressure-
 * energized RX, BX). Origin at left FL face centre, +X toward right FL face.
 * Thickness is the ring height (octagonal H for R, H for RX/BX) from B16.20-2023 Tables RJ-5-1/RJ-5-3/RJ-5-5.
 * When a RingJointGasketDimensions pack is available and a ring number or mapped NPS×Class
 * for style R resolves, the per-ring height is used (e.g., R-11 H 0.38in/9.7mm, R-23 H 0.63in/16.0mm).
 * Fallback synthetic heights per profile (R 14.29, RX 19.05, BX 22.23 mm) are retained only when
 * the pack is absent or the size/class is outside coverage (UNRESOLVED vs synthetic is call-site choice).
 *
 * Port outward normals: left -X, right +X. Roll has no effect (axisymmetric
 * for R, and BX/RX clocking is not modelled as port rotation).
 * Wiring: Component fitting_qualifier (R/RX/BX) + fitting_class_designation (75..2500) + nominal_size
 * → ringNumber via RingJointGasketDimensions (R: NPS×Class→R, RX: R→RX same suffix, BX: direct ringNumber).
 * Direct ringNumber can also be supplied in tag/external_ref (e.g., "BX-150" or "RX-20") and is preferred
 * when present; otherwise NPS×Class mapping is used for R/RX.
 */
final class RingGeometryProfile
{
    public const PROFILE_ID = 'RING_FL_TWO_PORTS_V1';
    public const PROFILE_REVISION = '2';
    public const SUPPORTED_QUALIFIERS = ['R', 'RX', 'BX'];

    private const THICKNESS_BY_QUALIFIER = [
        'R' => 14.29,
        'RX' => 19.05,
        'BX' => 22.23,
    ];

    /** @return array<string,mixed> */
    public static function resolve(
        ?string $nps,
        ?string $qualifier = null,
        ?RingJointGasketDimensions $dimensions = null,
        ?int $class = null,
        ?string $ringNumber = null,
    ): array {
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);
        $qualifier = $qualifier === null || trim($qualifier) === '' ? 'R' : strtoupper(trim($qualifier));
        $ringNumber = $ringNumber === null || trim($ringNumber) === '' ? null : strtoupper(trim((string) $ringNumber));
        // Normalize ringNumber like R11 -> R-11
        if ($ringNumber !== null && preg_match('/^(R|RX|BX)(\d+)$/', $ringNumber, $m)) {
            $ringNumber = $m[1] . '-' . $m[2];
        }

        if (! in_array($qualifier, self::SUPPORTED_QUALIFIERS, true)) {
            $qualifier = 'R';
        }

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'RING_FL_THICKNESS_V1',
                'end_type_large' => 'FL',
                'end_type_small' => 'FL',
                'ring_profile' => $qualifier,
                'ring_number' => $ringNumber,
                'nps' => $nps,
                'pressure_class' => $class,
                'standard_code' => 'B16.20',
                'standard_edition_year' => 2023,
            ],
        ];

        if ($nps === null) {
            return $base + [
                'status' => 'UNRESOLVED',
                'reason' => 'MISSING_NPS',
                'ports' => [],
                'profile_parameters' => $base['profile_parameters'] + [
                    'nominal_thickness_mm' => null,
                    'thickness_note' => 'UNRESOLVED — MISSING_NPS',
                ],
            ];
        }

        // If dimensions pack is available, try per-ring resolution.
        if ($dimensions !== null) {
            $lookup = null;
            $resolvedRingNumber = $ringNumber;
            $resolvedRow = null;
            $lookupReason = null;

            if ($ringNumber !== null) {
                // Direct ring number lookup (preferred)
                $res = $dimensions->lookupByRingNumber($ringNumber);
                if (($res['status'] ?? null) === 'AVAILABLE') {
                    $resolvedRow = $res['row'];
                    $resolvedRingNumber = $resolvedRow['ringNumber'];
                    $thickness = (float) $resolvedRow['nominalThicknessMm'];
                    $thicknessIn = (float) ($resolvedRow['nominalThicknessIn'] ?? $thickness / 25.4);
                    $base['profile_parameters']['ring_number'] = $resolvedRingNumber;
                    $base['profile_parameters']['ring_profile'] = $resolvedRow['style'];
                    $base['profile_parameters']['nominal_thickness_mm'] = $thickness;
                    $base['profile_parameters']['nominal_thickness_in'] = $thicknessIn;
                    $base['profile_parameters']['thickness_note'] = 'B16.20 ' . ($resolvedRow['sourceTable'] ?? 'Table I-2/I-3/I-4') . ' per-ring height (' . $resolvedRingNumber . ' H)';
                    $base['profile_parameters']['reference_row'] = $resolvedRow;
                    $base['profile_parameters']['reference_source'] = $res['source'];
                    // Enrich with pitch etc for downstream
                    $base['profile_parameters']['pitch_dia_in'] = $resolvedRow['pitchDiaIn'] ?? $resolvedRow['odIn'] ?? null;
                    $base['profile_parameters']['pitch_dia_mm'] = $resolvedRow['pitchDiaMm'] ?? $resolvedRow['odMm'] ?? null;
                    $base['profile_parameters']['source_table'] = $resolvedRow['sourceTable'] ?? null;
                    return $base + [
                        'status' => 'RESOLVED',
                        'ports' => [
                            ['seq' => 1, 'role' => 'RUN', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
                            ['seq' => 2, 'role' => 'RUN', 'point_local_mm' => [$thickness, 0.0, 0.0], 'outward_direction_local' => [1.0, 0.0, 0.0]],
                        ],
                    ];
                }
                $lookupReason = $res['reason'] ?? 'RING_NUMBER_NOT_COVERED';
            } elseif ($qualifier === 'R' && $class !== null) {
                // R style: NPS×Class → R-number → dimensions
                $res = $dimensions->lookupByFlange($nps, $class, 'R');
                if (($res['status'] ?? null) === 'AVAILABLE') {
                    $resolvedRow = $res['row'];
                    $resolvedRingNumber = $res['ringNumber'];
                    $thickness = (float) $resolvedRow['nominalThicknessMm'];
                    $thicknessIn = (float) ($resolvedRow['nominalThicknessIn'] ?? $thickness / 25.4);
                    $base['profile_parameters']['ring_number'] = $resolvedRingNumber;
                    $base['profile_parameters']['nominal_thickness_mm'] = $thickness;
                    $base['profile_parameters']['nominal_thickness_in'] = $thicknessIn;
                    $base['profile_parameters']['thickness_note'] = 'B16.20 ' . ($resolvedRow['sourceTable'] ?? 'Table I-2') . ' per-ring height via NPS×Class (' . $nps . ' Class ' . $class . ' → ' . $resolvedRingNumber . ')';
                    $base['profile_parameters']['reference_row'] = $resolvedRow;
                    $base['profile_parameters']['reference_source'] = $res['source'];
                    $base['profile_parameters']['pitch_dia_in'] = $resolvedRow['pitchDiaIn'] ?? null;
                    $base['profile_parameters']['pitch_dia_mm'] = $resolvedRow['pitchDiaMm'] ?? null;
                    $base['profile_parameters']['source_table'] = $resolvedRow['sourceTable'] ?? null;
                    return $base + [
                        'status' => 'RESOLVED',
                        'ports' => [
                            ['seq' => 1, 'role' => 'RUN', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
                            ['seq' => 2, 'role' => 'RUN', 'point_local_mm' => [$thickness, 0.0, 0.0], 'outward_direction_local' => [1.0, 0.0, 0.0]],
                        ],
                    ];
                }
                // For RX qualifier with NPS×Class, try to map via R then translate to RX-
                if ($qualifier === 'RX') {
                    // This branch is actually unreachable because qualifier R check above, but keep for RX fallback
                }
                $lookupReason = $res['reason'] ?? 'SIZE_CLASS_NOT_COVERED';
            } elseif ($qualifier === 'RX' && $class !== null) {
                // RX via NPS×Class: map to R-number then try RX- same suffix
                $rRes = $dimensions->lookupByFlange($nps, $class, 'R');
                if (($rRes['status'] ?? null) === 'AVAILABLE') {
                    $rNumber = $rRes['ringNumber']; // e.g., R-23
                    $rxNumber = preg_replace('/^R-/', 'RX-', $rNumber);
                    $rxRes = $dimensions->lookupByRingNumber($rxNumber);
                    if (($rxRes['status'] ?? null) === 'AVAILABLE') {
                        $resolvedRow = $rxRes['row'];
                        $resolvedRingNumber = $rxRes['row']['ringNumber'];
                        $thickness = (float) $resolvedRow['nominalThicknessMm'];
                        $thicknessIn = (float) ($resolvedRow['nominalThicknessIn'] ?? $thickness / 25.4);
                        $base['profile_parameters']['ring_number'] = $resolvedRingNumber;
                        $base['profile_parameters']['nominal_thickness_mm'] = $thickness;
                        $base['profile_parameters']['nominal_thickness_in'] = $thicknessIn;
                        $base['profile_parameters']['thickness_note'] = 'B16.20 ' . ($resolvedRow['sourceTable'] ?? 'Table I-3') . ' per-ring height via NPS×Class RX (' . $nps . ' Class ' . $class . ' → ' . $resolvedRingNumber . ' derived from ' . $rNumber . ')';
                        $base['profile_parameters']['reference_row'] = $resolvedRow;
                        $base['profile_parameters']['reference_source'] = $rxRes['source'];
                        $base['profile_parameters']['derived_from_r'] = $rNumber;
                        return $base + [
                            'status' => 'RESOLVED',
                            'ports' => [
                                ['seq' => 1, 'role' => 'RUN', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
                                ['seq' => 2, 'role' => 'RUN', 'point_local_mm' => [$thickness, 0.0, 0.0], 'outward_direction_local' => [1.0, 0.0, 0.0]],
                            ],
                        ];
                    }
                }
                $lookupReason = $rRes['reason'] ?? 'RX_MAPPING_NOT_AVAILABLE';
            } elseif ($qualifier === 'BX') {
                // BX has no B16.5 mapping; require ringNumber
                $lookupReason = 'RING_NUMBER_REQUIRED_FOR_BX';
            } else {
                $lookupReason = $lookupReason ?? 'UNRESOLVED';
            }

            // If we reached here, per-ring lookup was attempted but failed.
            // Return UNRESOLVED with reason so caller knows why. Keep synthetic as fallback only when
            // dimensions is absent (legacy) — not when per-ring is requested and fails.
            $reason = $lookupReason ?? 'SIZE_CLASS_NOT_COVERED';
            // If nps is present but lookup failed, mark UNRESOLVED, not synthetic.
            // This preserves the contract that per-ring is tried first.
            return $base + [
                'status' => 'UNRESOLVED',
                'reason' => $reason,
                'ports' => [],
                'profile_parameters' => $base['profile_parameters'] + [
                    'nominal_thickness_mm' => null,
                    'thickness_note' => 'UNRESOLVED — ' . $reason . ' (per-ring B16.20 lookup failed)',
                    'lookup_attempted_ring' => $resolvedRingNumber,
                ],
            ];
        }

        // Fallback synthetic (no dimensions pack or legacy call without class/ringNumber)
        $thickness = self::THICKNESS_BY_QUALIFIER[$qualifier] ?? 14.29;
        $base['profile_parameters']['ring_number'] = $ringNumber;
        $base['profile_parameters']['nominal_thickness_mm'] = $thickness;
        $base['profile_parameters']['thickness_note'] = $dimensions === null
            ? 'Synthetic — B16.20 primary ring height per ring number pending (Table I-2/I-3/I-4) or pack not injected'
            : 'Synthetic — per-ring lookup not attempted (missing class/ringNumber), fallback H';

        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq' => 1, 'role' => 'RUN', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
                ['seq' => 2, 'role' => 'RUN', 'point_local_mm' => [$thickness, 0.0, 0.0], 'outward_direction_local' => [1.0, 0.0, 0.0]],
            ],
        ];
    }

    public static function resolveForComponent(\App\Models\Component $component, ?RingJointGasketDimensions $dimensions = null): array
    {
        $qualifier = $component->fitting_qualifier;
        $qualifier = $qualifier === null || trim((string) $qualifier) === '' ? 'R' : strtoupper(trim((string) $qualifier));
        $class = $component->fitting_class_designation !== null ? (int) $component->fitting_class_designation : null;

        // Direct ringNumber: check tag / external_ref for a ring-number token (e.g., "R-23", "RX-20", "BX-150").
        // This is how BX (and explicit RX/R) are selected, since B16.5 flange mapping only covers R.
        // Also honors a qualifier that itself looks like a ring number (defensive; ComponentService currently restricts to R/RX/BX).
        $ringNumber = null;
        $candidates = [
            $component->tag ?? null,
            $component->external_ref ?? null,
            // Allow qualifier-as-ringNumber for callers that bypass ComponentService validation (tests, imports)
            $component->fitting_qualifier ?? null,
        ];
        foreach ($candidates as $candidate) {
            if ($candidate === null) continue;
            $text = strtoupper(trim((string) $candidate));
            if (preg_match('/\b(R|RX|BX)-?0*(\d+)\b/', $text, $m)) {
                // m[1]=letters, m[2]=digits without leading zeros
                $digits = ltrim($m[2], '0');
                if ($digits === '') $digits = '0';
                $ringNumber = $m[1] . '-' . $digits;
                // If ringNumber came from qualifier, use its letters as style
                if ($candidate === $component->fitting_qualifier && in_array($m[1], ['R','RX','BX'], true)) {
                    $qualifier = $m[1];
                }
                break;
            }
        }

        return self::resolve($component->nominal_size, $qualifier, $dimensions, $class, $ringNumber);
    }
}
