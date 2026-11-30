<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\ForgedFittingDimensions;
use InvalidArgumentException;

/**
 * Single-port geometry for ASME B16.11-2021 Table 6.1-6 plugs and bushings.
 */
final class ForgedPlugGeometryProfile
{
    public const PROFILE_ID_SQUARE = 'ASME_B16_11_SQUARE_HEAD_PLUG_SINGLE_PORT_V1';
    public const PROFILE_ID_ROUND  = 'ASME_B16_11_ROUND_HEAD_PLUG_SINGLE_PORT_V1';
    public const PROFILE_ID_HEX    = 'ASME_B16_11_HEX_PLUG_SINGLE_PORT_V1';
    public const PROFILE_REVISION = '1';
    public const SUPPORTED_FORMS = ['SQUARE_HEAD', 'ROUND_HEAD', 'HEX'];
    public static function resolveSquare(?string $nps, ForgedFittingDimensions $dimensions): array { return self::resolve('SQUARE_HEAD', $nps, $dimensions); }
    public static function resolveRound(?string $nps, ForgedFittingDimensions $dimensions): array { return self::resolve('ROUND_HEAD', $nps, $dimensions); }
    public static function resolveHex(?string $nps, ForgedFittingDimensions $dimensions): array { return self::resolve('HEX', $nps, $dimensions); }
    public static function resolve(?string $form, ?string $nps, ForgedFittingDimensions $dimensions): array
    {
        $form = $form === null ? null : strtoupper(trim($form));
        if ($form === 'HEX_PLUG_BUSHING') $form = 'HEX';
        $nps = $nps === null || trim($nps) === '' ? null : trim($nps);
        $profileId = match ($form) {
            'SQUARE_HEAD' => self::PROFILE_ID_SQUARE,
            'ROUND_HEAD'  => self::PROFILE_ID_ROUND,
            'HEX'         => self::PROFILE_ID_HEX,
            default       => self::PROFILE_ID_SQUARE,
        };
        $base = [
            'profile_id' => $profileId,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => false,
            'profile_parameters' => [
                'geometry_contract' => 'B16_11_THREADED_PLUG_SINGLE_PORT_CLOSURE_V1',
                'fitting_standard' => 'B16.11',
                'standard_code' => 'B16.11',
                'standard_edition_year' => 2021,
                'end_type' => 'SC',
                'end_configuration' => 'THREADED_BOTH_ENDS',
                'class_designation' => 3000,
                'plug_form' => $form,
                'fitting' => match ($form) {
                    'SQUARE_HEAD' => 'SQUARE_HEAD_PLUG',
                    'ROUND_HEAD'  => 'ROUND_HEAD_PLUG',
                    'HEX'         => 'HEX_PLUG_BUSHING',
                    default       => $form,
                },
                'source_table' => 'Table 6.1-6',
                'reference_source' => $dimensions->source(),
            ],
        ];
        if ($form === null || ! in_array($form, self::SUPPORTED_FORMS, true)) {
            return self::unresolved($base, $form === null || $form === '' ? 'PLUG_FORM_REQUIRED' : 'PLUG_FORM_NOT_COVERED');
        }
        $lookupForm = match ($form) {
            'SQUARE_HEAD' => 'SQUARE_HEAD_PLUG',
            'ROUND_HEAD'  => 'ROUND_HEAD_PLUG',
            'HEX'         => 'HEX_PLUG_BUSHING',
        };
        $lookup = $dimensions->lookupPlug($lookupForm, $nps);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($base, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }
        $row = $lookup['row'];
        if ($form === 'SQUARE_HEAD') {
            if (! isset($row['minLengthAMm'], $row['minSquareHeightBmm'], $row['minWidthFlatsCmm'])) return self::unresolved($base, 'PLUG_DIMENSION_ROW_INVALID');
            $a = self::positiveFinite($row['minLengthAMm'], 'Square plug minLength A');
            $b = self::positiveFinite($row['minSquareHeightBmm'], 'Square plug minSquareHeight B');
            $c = self::positiveFinite($row['minWidthFlatsCmm'], 'Square plug minWidthFlats C');
            $base['profile_parameters'] += ['nps'=>$row['nps'],'min_length_A_mm'=>$a,'min_square_height_B_mm'=>$b,'min_width_flats_C_mm'=>$c,'nominal_width_flats_C_mm'=>$c,'dimension_symbols'=>['A','B','C'],'body_length_mm'=>$a,'reference_row'=>$row];
            $base['reference_points'] = ['head_top'=>[$a,0.0,0.0],'square_top'=>[$a,0.0,0.0]];
        } elseif ($form === 'ROUND_HEAD') {
            if (! isset($row['minLengthDmm'], $row['nominalHeadDiaEmm'])) return self::unresolved($base, 'PLUG_DIMENSION_ROW_INVALID');
            $d = self::positiveFinite($row['minLengthDmm'], 'Round plug minLength D');
            $e = self::positiveFinite($row['nominalHeadDiaEmm'], 'Round plug nominalHeadDia E');
            $base['profile_parameters'] += ['nps'=>$row['nps'],'min_length_D_mm'=>$d,'nominal_head_dia_E_mm'=>$e,'dimension_symbols'=>['D','E'],'body_length_mm'=>$d,'reference_row'=>$row];
            $base['reference_points'] = ['head_top'=>[$d,0.0,0.0]];
        } elseif ($form === 'HEX') {
            if (! isset($row['nominalWidthFlatsFmm'], $row['minHexHeightPlugHmm'])) return self::unresolved($base, 'PLUG_DIMENSION_ROW_INVALID');
            $f = self::positiveFinite($row['nominalWidthFlatsFmm'], 'Hex plug nominalWidthFlats F');
            $h = self::positiveFinite($row['minHexHeightPlugHmm'], 'Hex plug minHexHeight H');
            $g = isset($row['minHexHeightBushingGmm']) ? self::positiveFinite($row['minHexHeightBushingGmm'], 'Hex bushing minHexHeight G') : null;
            $base['profile_parameters'] += ['nps'=>$row['nps'],'nominal_width_flats_F_mm'=>$f,'min_hex_height_plug_H_mm'=>$h,'min_hex_height_bushing_G_mm'=>$g,'dimension_symbols'=>$g!==null?['F','H','G']:['F','H'],'body_length_mm'=>$h,'reference_row'=>$row];
            $base['reference_points'] = ['head_top'=>[$h,0.0,0.0]];
            if ($g !== null) $base['profile_parameters']['bushing_hex_height_G_mm']=$g;
        }
        return $base + ['status'=>'RESOLVED','ports'=>[['seq'=>1,'role'=>'RUN','point_local_mm'=>[0.0,0.0,0.0],'outward_direction_local'=>[-1.0,0.0,0.0]]]];
    }
    private static function unresolved(array $p, string $reason): array { return $p + ['status'=>'UNRESOLVED','reason'=>$reason,'ports'=>[]]; }
    private static function positiveFinite(mixed $v, string $label): float { if ((!is_int($v)&&!is_float($v))||!is_finite((float)$v)||(float)$v<=0) throw new InvalidArgumentException($label.' must be finite and positive.'); return (float)$v; }
}
