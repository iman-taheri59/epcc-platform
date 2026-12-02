<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Component;
use App\Support\Reference\FlangeBolting;

/** A portless, nominal cylindrical model of one B16.5/B16.47 bolt or stud. */
final class BoltGeometryProfile
{
    public const PROFILE_ID = 'BOLTING_BOLT_V1';

    public const PROFILE_REVISION = '1';

    public const SUPPORTED_STYLES = ['STUD', 'MACHINE'];

    /**
     * Resolve one bolt's nominal envelope and its per-joint take-off floor.
     * Length is explicitly the accepted pack's unverified screening minimum,
     * not a vendor-ready length for an arbitrary gasket stack-up.
     *
     * @return array<string,mixed>
     */
    public static function resolve(
        ?string $nps,
        ?int $class,
        ?FlangeBolting $bolting,
        ?string $fastenerStyle = 'STUD',
        ?string $standard = null,
        ?string $series = null,
        ?string $facing = 'RF',
    ): array {
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);
        $style = $fastenerStyle === null || trim($fastenerStyle) === '' ? 'STUD' : strtoupper(trim($fastenerStyle));
        $facing = $facing === null || trim($facing) === '' ? 'RF' : strtoupper(trim($facing));
        if ($facing === 'RTJ') {
            $facing = 'RJ';
        }

        $base = [
            'profile_id' => self::PROFILE_ID,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'ports' => [],
            'profile_parameters' => [
                'geometry_contract' => self::PROFILE_ID,
                'item_kind' => 'BOLT',
                'nps' => $nps,
                'requested_pressure_class' => $class,
                'standard_code' => $standard,
                'standard_series' => $series,
                'joint_facing' => $facing,
                'fastener_style' => $style,
                'is_portless' => true,
                'geometry_representation' => 'NOMINAL_CYLINDER_ENVELOPE',
                'solid_geometry_is_exact' => false,
            ],
        ];

        if (! in_array($style, self::SUPPORTED_STYLES, true)) {
            return self::unresolved($base, 'FASTENER_STYLE_NOT_COVERED');
        }
        if ($nps === null) {
            return self::unresolved($base, 'MISSING_NPS');
        }
        if ($class === null) {
            return self::unresolved($base, 'MISSING_CLASS');
        }
        if ($bolting === null) {
            return self::unresolved($base, 'FLANGE_BOLTING_REFERENCE_NOT_INJECTED');
        }

        $lookup = $bolting->lookup($nps, $class, $standard, $series, $facing, $style);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved(
                $base,
                (string) ($lookup['reason'] ?? 'FLANGE_BOLTING_LOOKUP_FAILED'),
                ['bolting_source' => $lookup['source'] ?? null, 'rating_key' => $lookup['ratingKey'] ?? null],
            );
        }

        $row = $lookup['row'];
        $diameterIn = FlangeBolting::diameterInches((string) ($row['boltDiameterIn'] ?? ''));
        $lengthMm = filter_var($row['selectedLengthMm'] ?? null, FILTER_VALIDATE_INT);
        if ($diameterIn === null || $lengthMm === false || $lengthMm <= 0) {
            return self::unresolved($base, 'INVALID_REFERENCE_GEOMETRY', ['reference_row' => $row]);
        }

        $diameterMm = $diameterIn * 25.4;
        $parameters = array_replace($base['profile_parameters'], [
            'canonical_nps' => $row['nps'],
            'resolved_standard_code' => $row['standard'],
            'resolved_standard_series' => $row['series'],
            'resolved_pressure_class' => (int) rtrim((string) $row['resolvedRating'], '#'),
            'bolt_count_per_joint' => (int) $row['boltCount'],
            'bolt_diameter_in' => (string) $row['boltDiameterIn'],
            'nominal_cylinder_diameter_mm' => $diameterMm,
            'bolt_hole_diameter_in' => $row['boltHoleDiameterIn'] ?? null,
            'bolt_circle_mm' => $row['boltCircleMm'] ?? null,
            'flange_od_mm' => $row['flangeOdMm'] ?? null,
            'nominal_length_mm' => $lengthMm,
            'length_measurement_basis' => $style === 'STUD' ? 'THREAD_TO_THREAD_LEP' : 'UNDER_HEAD',
            'length_basis_status' => 'UNVERIFIED_MINIMUM_SCREENING_FLOOR_ONLY',
            'nuts_per_bolt' => (int) $row['nutsPerBolt'],
            'nuts_per_joint' => (int) $row['boltCount'] * (int) $row['nutsPerBolt'],
            'reference_row_verified' => (bool) ($row['verified'] ?? false),
            'length_engineering_verified' => false,
            'reference_row' => $row,
            'reference_source' => $lookup['source'],
            'rating_key' => $lookup['ratingKey'],
            'resolved_rating_key' => $lookup['resolvedRatingKey'],
            'length_note' => 'Use only as a minimum screening floor; actual length depends on the specified facing, gasket stack-up and assembly details.',
        ]);

        return array_replace($base, [
            'status' => 'RESOLVED',
            'profile_parameters' => $parameters,
            'reference_points' => [
                'fastener_start' => [0.0, 0.0, 0.0],
                'fastener_end' => [(float) $lengthMm, 0.0, 0.0],
                'fastener_midpoint' => [(float) $lengthMm / 2.0, 0.0, 0.0],
            ],
        ]);
    }

    /** @return array<string,mixed> */
    public static function resolveForComponent(
        Component $component,
        FlangeBolting $bolting,
        ?array $inputGeometry = null,
    ): array {
        $spec = is_array($component->bolting_specification) ? $component->bolting_specification : [];
        $class = self::nullableInt($spec['pressure_class'] ?? null);
        $standard = self::nullableString($spec['standard_code'] ?? null);
        $series = self::nullableString($spec['series'] ?? null);
        $facing = self::nullableString($spec['facing'] ?? null)
            ?? self::nullableString($inputGeometry['fastener_facing'] ?? null)
            ?? 'RF';

        return self::resolve(
            $component->nominal_size,
            $class,
            $bolting,
            self::nullableString($spec['fastener_style'] ?? null) ?? $component->fitting_qualifier,
            $standard,
            $series,
            $facing,
        );
    }

    /** @return array<string,mixed> */
    private static function unresolved(array $base, string $reason, array $extraParameters = []): array
    {
        return array_replace($base, [
            'status' => 'UNRESOLVED',
            'reason' => $reason,
            'profile_parameters' => array_replace($base['profile_parameters'], $extraParameters),
        ]);
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private static function nullableInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && preg_match('/^\d+$/D', trim($value)) === 1) {
            return (int) trim($value);
        }

        return null;
    }
}
