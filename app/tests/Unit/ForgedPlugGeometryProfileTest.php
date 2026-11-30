<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ComponentPortGeometryTransformer;
use App\Services\ForgedPlugGeometryProfile;
use App\Services\ManualComponentOrientation3D;
use App\Support\Reference\ForgedFittingDimensions;
use App\Support\Reference\PipeReference;
use PHPUnit\Framework\TestCase;

final class ForgedPlugGeometryProfileTest extends TestCase
{
    public function test_square_head_plug_uses_table_a_as_body_length_and_exposes_b_c(): void
    {
        $profile = ForgedPlugGeometryProfile::resolveSquare('1/2', $this->dimensions());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(ForgedPlugGeometryProfile::PROFILE_ID_SQUARE, $profile['profile_id']);
        self::assertSame('B16.11', $profile['profile_parameters']['standard_code']);
        self::assertSame(2021, $profile['profile_parameters']['standard_edition_year']);
        self::assertSame(3000, $profile['profile_parameters']['class_designation']);
        self::assertSame('SC', $profile['profile_parameters']['end_type']);
        self::assertSame('SQUARE_HEAD', $profile['profile_parameters']['plug_form']);
        self::assertSame('SQUARE_HEAD_PLUG', $profile['profile_parameters']['fitting']);
        self::assertSame('Table 6.1-6', $profile['profile_parameters']['source_table']);
        self::assertSame(14.0, $profile['profile_parameters']['min_length_A_mm']);
        self::assertSame(10.0, $profile['profile_parameters']['min_square_height_B_mm']);
        self::assertSame(14.29, $profile['profile_parameters']['min_width_flats_C_mm']);
        self::assertSame(14.0, $profile['profile_parameters']['body_length_mm']);
        self::assertSame(['A','B','C'], $profile['profile_parameters']['dimension_symbols']);
        self::assertCount(1, $profile['ports']);
        self::assertSame([0.0, 0.0, 0.0], $profile['ports'][0]['point_local_mm']);
        self::assertSame([-1.0, 0.0, 0.0], $profile['ports'][0]['outward_direction_local']);
        self::assertSame([14.0, 0.0, 0.0], $profile['reference_points']['head_top']);
    }

    public function test_round_head_plug_uses_table_d_and_e(): void
    {
        $profile = ForgedPlugGeometryProfile::resolveRound('3/4', $this->dimensions());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(ForgedPlugGeometryProfile::PROFILE_ID_ROUND, $profile['profile_id']);
        self::assertSame('ROUND_HEAD_PLUG', $profile['profile_parameters']['fitting']);
        self::assertSame(44.0, $profile['profile_parameters']['min_length_D_mm']);
        self::assertSame(27.0, $profile['profile_parameters']['nominal_head_dia_E_mm']);
        self::assertSame(44.0, $profile['profile_parameters']['body_length_mm']);
        self::assertSame(['D','E'], $profile['profile_parameters']['dimension_symbols']);
        self::assertCount(1, $profile['ports']);
        self::assertSame([44.0, 0.0, 0.0], $profile['reference_points']['head_top']);
    }

    public function test_hex_plug_uses_table_f_h_and_g_as_bushing_height(): void
    {
        $profile = ForgedPlugGeometryProfile::resolveHex('1', $this->dimensions());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(ForgedPlugGeometryProfile::PROFILE_ID_HEX, $profile['profile_id']);
        self::assertSame('HEX_PLUG_BUSHING', $profile['profile_parameters']['fitting']);
        self::assertSame(34.93, $profile['profile_parameters']['nominal_width_flats_F_mm']);
        self::assertSame(10.0, $profile['profile_parameters']['min_hex_height_plug_H_mm']);
        self::assertSame(6.0, $profile['profile_parameters']['min_hex_height_bushing_G_mm']);
        self::assertSame(10.0, $profile['profile_parameters']['body_length_mm']);
        self::assertSame(['F','H','G'], $profile['profile_parameters']['dimension_symbols']);
        self::assertCount(1, $profile['ports']);
    }

    public function test_hex_plug_one_eighth_has_no_bushing_g(): void
    {
        $profile = ForgedPlugGeometryProfile::resolveHex('1/8', $this->dimensions());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(11.11, $profile['profile_parameters']['nominal_width_flats_F_mm']);
        self::assertSame(6.0, $profile['profile_parameters']['min_hex_height_plug_H_mm']);
        self::assertNull($profile['profile_parameters']['min_hex_height_bushing_G_mm']);
        self::assertSame(['F','H'], $profile['profile_parameters']['dimension_symbols']);
    }

    public function test_every_exact_b16_11_square_plug_row_resolves(): void
    {
        $pack = json_decode(file_get_contents(dirname(__DIR__, 3) . '/standards-packs/reference/forged-fitting-dimensions.ref.json'), true, 512, JSON_THROW_ON_ERROR);
        $dimensions = $this->dimensions();
        $count = 0;
        foreach ($pack['dimensions'] as $row) {
            if (($row['fitting'] ?? null) !== 'SQUARE_HEAD_PLUG') continue;
            $count++;
            $profile = ForgedPlugGeometryProfile::resolveSquare($row['nps'], $dimensions);
            self::assertSame('RESOLVED', $profile['status'], "square {$row['nps']}");
            self::assertSame((float) $row['minLengthAMm'], $profile['profile_parameters']['min_length_A_mm']);
            self::assertSame((float) $row['minSquareHeightBmm'], $profile['profile_parameters']['min_square_height_B_mm']);
            self::assertSame((float) $row['minWidthFlatsCmm'], $profile['profile_parameters']['min_width_flats_C_mm']);
            self::assertSame('Table 6.1-6', $profile['profile_parameters']['source_table']);
        }
        self::assertSame(12, $count);
    }

    public function test_every_exact_b16_11_round_plug_row_resolves(): void
    {
        $pack = json_decode(file_get_contents(dirname(__DIR__, 3) . '/standards-packs/reference/forged-fitting-dimensions.ref.json'), true, 512, JSON_THROW_ON_ERROR);
        $dimensions = $this->dimensions();
        $count = 0;
        foreach ($pack['dimensions'] as $row) {
            if (($row['fitting'] ?? null) !== 'ROUND_HEAD_PLUG') continue;
            $count++;
            $profile = ForgedPlugGeometryProfile::resolveRound($row['nps'], $dimensions);
            self::assertSame('RESOLVED', $profile['status'], "round {$row['nps']}");
            self::assertSame((float) $row['minLengthDmm'], $profile['profile_parameters']['min_length_D_mm']);
            self::assertSame((float) $row['nominalHeadDiaEmm'], $profile['profile_parameters']['nominal_head_dia_E_mm']);
        }
        self::assertSame(12, $count);
    }

    public function test_every_exact_b16_11_hex_plug_row_resolves(): void
    {
        $pack = json_decode(file_get_contents(dirname(__DIR__, 3) . '/standards-packs/reference/forged-fitting-dimensions.ref.json'), true, 512, JSON_THROW_ON_ERROR);
        $dimensions = $this->dimensions();
        $count = 0;
        foreach ($pack['dimensions'] as $row) {
            if (($row['fitting'] ?? null) !== 'HEX_PLUG_BUSHING') continue;
            $count++;
            $profile = ForgedPlugGeometryProfile::resolveHex($row['nps'], $dimensions);
            self::assertSame('RESOLVED', $profile['status'], "hex {$row['nps']}");
            self::assertSame((float) $row['nominalWidthFlatsFmm'], $profile['profile_parameters']['nominal_width_flats_F_mm']);
            self::assertSame((float) $row['minHexHeightPlugHmm'], $profile['profile_parameters']['min_hex_height_plug_H_mm']);
            if (isset($row['minHexHeightBushingGmm'])) {
                self::assertSame((float) $row['minHexHeightBushingGmm'], $profile['profile_parameters']['min_hex_height_bushing_G_mm']);
            } else {
                self::assertNull($profile['profile_parameters']['min_hex_height_bushing_G_mm']);
            }
        }
        self::assertSame(12, $count);
    }

    public function test_missing_nps_is_unresolved_not_interpolated(): void
    {
        $dimensions = $this->dimensions();
        $missing = ForgedPlugGeometryProfile::resolveSquare('6', $dimensions);
        self::assertSame('UNRESOLVED', $missing['status']);
        self::assertSame('SIZE_CLASS_NOT_COVERED', $missing['reason']);

        $empty = ForgedPlugGeometryProfile::resolveRound('', $dimensions);
        self::assertSame('UNRESOLVED', $empty['status']);
        self::assertSame('MISSING_NPS', $empty['reason']);
    }

    public function test_unsupported_form_is_unresolved(): void
    {
        $dimensions = $this->dimensions();
        $bad = ForgedPlugGeometryProfile::resolve('UNKNOWN', '1/2', $dimensions);
        self::assertSame('UNRESOLVED', $bad['status']);
        self::assertSame('PLUG_FORM_NOT_COVERED', $bad['reason']);
    }

    public function test_transform_is_rotationally_symmetric_and_roll_does_not_move_head(): void
    {
        $profile = ForgedPlugGeometryProfile::resolveSquare('1/2', $this->dimensions());
        $pose0 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:forged-plug:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [500, 600, 700],
            azimuthDeg: 45,
            inclinationDeg: 10,
            rollDeg: 0,
        );
        $pose90 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:forged-plug:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [500, 600, 700],
            azimuthDeg: 45,
            inclinationDeg: 10,
            rollDeg: 90,
        );
        // Plug is rotationally symmetric: roll should not affect single-port geometry
        $t0 = ComponentPortGeometryTransformer::transform($profile, $pose0);
        $t90 = ComponentPortGeometryTransformer::transform($profile, $pose90);
        self::assertSame('RESOLVED', $t0['status']);
        self::assertSame('RESOLVED', $t90['status']);
        // Both have same port model point (anchor) and same outward direction rotated only by azimuth/inclination, not roll
        self::assertEqualsWithDelta($t0['ports'][0]['point_model'], $t90['ports'][0]['point_model'], 1e-9);
        self::assertEqualsWithDelta($t0['ports'][0]['outward_direction_model'], $t90['ports'][0]['outward_direction_model'], 1e-9);
        // Reference point head_top also same
        self::assertEqualsWithDelta($t0['reference_points']['head_top'], $t90['reference_points']['head_top'], 1e-9);
    }

    private function dimensions(): ForgedFittingDimensions
    {
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new PipeReference($refDir);
        return new ForgedFittingDimensions($refDir, $pipe);
    }
}
