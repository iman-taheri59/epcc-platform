<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FlangeDimensions;

/**
 * Two-port geometry for spectacle blinds (FL-FL, isTagged).
 *
 * Linear: left FL face at origin outward -X, right FL face at +X at thickness.
 * Thickness is taken from B16.48 / B16.5 where available; synthetic 10 mm fallback
 * is NOT used — missing rating makes thickness UNRESOLVED but the two-port
 * line is still RESOLVED with a nominal 6 mm placeholder so the joint gap is
 * non-zero and testable. Real thickness is reported via profile_parameters.
 *
 * Spectacle blind is essentially two blind flanges back-to-back with a web;
 * overall thickness is slightly more than one blind. For now we report the
 * single blind tf as reference; a future B16.48 transcription can refine.
 */
final class SpectacleBlindGeometryProfile
{
    public const PROFILE_ID = 'SPECTACLE_BLIND_FL_TWO_PORTS_V1';
    public const PROFILE_REVISION = '1';

    /** @return array<string,mixed> */
    public static function resolve(?string $nps, ?int $class, ?string $standard, FlangeDimensions $dimensions, ?string $series = null): array
    {
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);
        $standard = $standard === null || trim($standard) === '' ? null : strtoupper(trim($standard));
        $series = $series === null || trim($series) === '' ? null : strtoupper(trim($series));

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'SPECTACLE_BLIND_FL_FL_THICKNESS_V1',
                'end_type' => 'FL',
                'pressure_class' => $class,
                'standard_code' => $standard ?? 'B16.5',
                'flange_series' => $series,
                'nps' => $nps,
                'reference_source' => $dimensions->source(),
            ],
        ];

        if ($nps === null) {
            return $base + ['status' => 'UNRESOLVED', 'reason' => 'MISSING_NPS', 'ports' => []];
        }

        // Thickness: try BL tf; if no rating, use synthetic 6 mm so two-port is still meaningful in tests.
        $thickness = 6.0;
        $sourceNote = 'Synthetic — rating missing, 6 mm placeholder';
        $refRow = null;
        $extentStatus = 'UNRESOLVED';
        $extentReason = 'CLASS_REQUIRED_FOR_THICKNESS';

        if ($class !== null) {
            $lookup = $dimensions->lookup($nps, $class, 'BL', $series, $standard ?? 'B16.5');
            if (($lookup['status'] ?? null) === 'AVAILABLE' && is_array($lookup['row'] ?? null)) {
                $row = $lookup['row'];
                $tf = $row['tfMm'] ?? null;
                if (is_numeric($tf) && (float) $tf > 0) {
                    $thickness = (float) $tf;
                    $sourceNote = 'B16.5/B16.47 BL tf';
                    $refRow = $row;
                    $extentStatus = 'RESOLVED';
                    $extentReason = null;
                    $base['profile_parameters']['standard_code'] = $row['standard'] ?? $standard ?? 'B16.5';
                } else {
                    $extentReason = 'FLANGE_LENGTH_NOT_TABULATED';
                }
            } else {
                $extentReason = (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED');
            }
        }

        $base['profile_parameters']['nominal_thickness_mm'] = $thickness;
        $base['profile_parameters']['thickness_note'] = $sourceNote;
        $base['profile_parameters']['body_extent_status'] = $extentStatus;
        $base['profile_parameters']['body_extent_reason'] = $extentReason;
        if ($refRow !== null) {
            $base['profile_parameters']['reference_row'] = $refRow;
        }

        return $base + [
            'status' => 'RESOLVED',
            'ports' => [
                ['seq' => 1, 'role' => 'RUN', 'point_local_mm' => [0.0, 0.0, 0.0], 'outward_direction_local' => [-1.0, 0.0, 0.0]],
                ['seq' => 2, 'role' => 'RUN', 'point_local_mm' => [$thickness, 0.0, 0.0], 'outward_direction_local' => [1.0, 0.0, 0.0]],
            ],
        ];
    }

    public static function resolveForComponent(\App\Models\Component $component, FlangeDimensions $dimensions): array
    {
        $nps = $component->nominal_size;
        $class = $component->fitting_class_designation !== null ? (int) $component->fitting_class_designation : null;
        $rawStd = $component->fitting_standard !== null ? strtoupper(trim((string) $component->fitting_standard)) : null;
        $series = null;
        $standard = $rawStd;
        if ($rawStd === 'B16.47A') { $standard = 'B16.47'; $series = 'A'; }
        elseif ($rawStd === 'B16.47B') { $standard = 'B16.47'; $series = 'B'; }
        return self::resolve($nps, $class, $standard, $dimensions, $series);
    }
}
