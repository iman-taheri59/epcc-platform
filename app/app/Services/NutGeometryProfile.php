<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Component;
use App\Support\Reference\FlangeBolting;

/**
 * Portless symbolic NUT geometry and the quantity floor implied by its paired
 * bolt style. No hex envelope, nut height, thread pitch, or bore is invented:
 * those require separately sourced nut-standard dimensions (not in this pack).
 */
final class NutGeometryProfile
{
    public const PROFILE_ID = 'BOLTING_NUT_V1';

    public const PROFILE_REVISION = '1';

    /**
     * Resolve the joint's nut count and a symbolic anchor-only profile.
     * The caller must name the paired bolt style because STUD takes two nuts
     * and MACHINE takes one; this ratio is not inferred from a bare NUT item.
     *
     * @return array<string,mixed>
     */
    public static function resolve(
        ?string $nps,
        ?int $class,
        ?FlangeBolting $bolting,
        ?string $boltStyleForNuts,
        ?string $standard = null,
        ?string $series = null,
        ?string $facing = 'RF',
    ): array {
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);
        $style = $boltStyleForNuts === null || trim($boltStyleForNuts) === ''
            ? null
            : strtoupper(trim($boltStyleForNuts));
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
                'item_kind' => 'NUT',
                'nps' => $nps,
                'requested_pressure_class' => $class,
                'standard_code' => $standard,
                'standard_series' => $series,
                'joint_facing' => $facing,
                'bolt_style_for_nuts' => $style,
                'is_portless' => true,
                'geometry_representation' => 'SYMBOLIC_POINT_ONLY',
                'solid_geometry_available' => false,
                'nut_dimensions_status' => 'NOT_IN_ACCEPTED_REFERENCE_PACKS',
                'nut_geometry_note' => 'No B18.2.2 hex width, nut height or thread dimensions are asserted by this profile.',
            ],
        ];

        if ($nps === null) {
            return self::unresolved($base, 'MISSING_NPS');
        }
        if ($class === null) {
            return self::unresolved($base, 'MISSING_CLASS');
        }
        if ($style === null) {
            return self::unresolved($base, 'BOLT_STYLE_FOR_NUTS_REQUIRED');
        }
        if (! in_array($style, ['STUD', 'MACHINE'], true)) {
            return self::unresolved($base, 'FASTENER_STYLE_NOT_COVERED');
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
        if ($diameterIn === null) {
            return self::unresolved($base, 'INVALID_REFERENCE_BOLT_DIAMETER', ['reference_row' => $row]);
        }

        $count = (int) $row['boltCount'];
        $nutsPerBolt = (int) $row['nutsPerBolt'];

        return array_replace($base, [
            'status' => 'RESOLVED',
            'profile_parameters' => array_replace($base['profile_parameters'], [
                'canonical_nps' => $row['nps'],
                'resolved_standard_code' => $row['standard'],
                'resolved_standard_series' => $row['series'],
                'resolved_pressure_class' => (int) rtrim((string) $row['resolvedRating'], '#'),
                'bolt_count_per_joint' => $count,
                'bolt_diameter_in' => (string) $row['boltDiameterIn'],
                'nominal_thread_diameter_mm' => $diameterIn * 25.4,
                'nuts_per_bolt' => $nutsPerBolt,
                'nuts_per_joint' => $count * $nutsPerBolt,
                'reference_row_verified' => (bool) ($row['verified'] ?? false),
                'reference_row' => $row,
                'reference_source' => $lookup['source'],
                'rating_key' => $lookup['ratingKey'],
                'resolved_rating_key' => $lookup['resolvedRatingKey'],
                'quantity_basis' => 'ONE_JOINT_TWO_FLANGES_ONE_BOLT_SET',
            ]),
        ]);
    }

    /** @return array<string,mixed> */
    public static function resolveForComponent(
        Component $component,
        FlangeBolting $bolting,
        ?array $inputGeometry = null,
    ): array {
        $spec = is_array($component->bolting_specification) ? $component->bolting_specification : [];
        $style = $spec['fastener_style'] ?? $spec['bolt_style_for_nuts'] ?? null;
        if ($style === null) {
            $style = $inputGeometry['bolt_style_for_nuts'] ?? null;
        }

        return self::resolve(
            $component->nominal_size,
            self::nullableInt($spec['pressure_class'] ?? null),
            $bolting,
            is_string($style) ? $style : null,
            self::nullableString($spec['standard_code'] ?? null),
            self::nullableString($spec['series'] ?? null),
            self::nullableString($spec['facing'] ?? null)
                ?? self::nullableString($inputGeometry['fastener_facing'] ?? null)
                ?? 'RF',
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
