<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ComponentPortGeometryTransformer;
use App\Services\ForgedTeeGeometryProfile;
use App\Services\ManualComponentOrientation3D;
use App\Support\Reference\ForgedFittingDimensions;
use App\Support\Reference\PipeReference;
use PHPUnit\Framework\TestCase;

final class ForgedTeeGeometryProfileTest extends TestCase
{
    public function test_socket_weld_tee_uses_table_a_at_socket_bottom_and_branch_is_perpendicular(): void
    {
        $profile = ForgedTeeGeometryProfile::resolveTee('SW', 3000, '1/2', $this->dimensions());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(ForgedTeeGeometryProfile::PROFILE_ID_TEE, $profile['profile_id']);
        self::assertSame('B16.11', $profile['profile_parameters']['standard_code']);
        self::assertSame(2021, $profile['profile_parameters']['standard_edition_year']);
        self::assertSame(3000, $profile['profile_parameters']['class_designation']);
        self::assertSame('SW', $profile['profile_parameters']['end_type']);
        self::assertSame('SOCKET_BOTTOM', $profile['profile_parameters']['port_datum']);
        self::assertSame('A', $profile['profile_parameters']['dimension_symbol']);
        self::assertSame('CENTRE_TO_BOTTOM_OF_SOCKET', $profile['profile_parameters']['dimension']);
        self::assertSame(15.5, $profile['profile_parameters']['dimension_mm']);
        self::assertSame(15.5, $profile['profile_parameters']['centre_to_end_mm']);
        self::assertSame(9.5, $profile['profile_parameters']['socket_depth_min_mm']);
        self::assertSame('SOCKET_BOTTOM_AT_TABLE_A_NO_A_MINUS_J_OFFSET', $profile['profile_parameters']['socket_port_datum_contract']);
        self::assertFalse($profile['profile_parameters']['pre_weld_gap_applied']);
        self::assertCount(3, $profile['ports']);
        // RUN 1 at origin, RUN 2 at 2A, BRANCH at [A,A]
        self::assertVector([0, 0, 0], $profile['ports'][0]['point_local_mm']);
        self::assertVector([31.0, 0, 0], $profile['ports'][1]['point_local_mm']);
        self::assertVector([15.5, 15.5, 0], $profile['ports'][2]['point_local_mm']);
        self::assertVector([-1, 0, 0], $profile['ports'][0]['outward_direction_local']);
        self::assertVector([1, 0, 0], $profile['ports'][1]['outward_direction_local']);
        self::assertVector([0, 1, 0], $profile['ports'][2]['outward_direction_local']);
        self::assertSame('Table 6.1-1', $profile['profile_parameters']['source_table']);
    }

    public function test_threaded_tee_uses_table_a_centre_to_end(): void
    {
        $profile = ForgedTeeGeometryProfile::resolveTee('SC', 3000, '1/2', $this->dimensions());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame('THREADED_END_PLANE', $profile['profile_parameters']['port_datum']);
        self::assertSame('A', $profile['profile_parameters']['dimension_symbol']);
        self::assertSame(33.0, $profile['profile_parameters']['centre_to_end_mm']);
        self::assertSame('Table 6.1-3', $profile['profile_parameters']['source_table']);
        self::assertCount(3, $profile['ports']);
        self::assertVector([0, 0, 0], $profile['ports'][0]['point_local_mm']);
        self::assertVector([66.0, 0, 0], $profile['ports'][1]['point_local_mm']);
        self::assertVector([33.0, 33.0, 0], $profile['ports'][2]['point_local_mm']);
    }

    public function test_socket_weld_cross_has_four_ports_with_opposite_branches(): void
    {
        $profile = ForgedTeeGeometryProfile::resolveCross('SW', 3000, '1', $this->dimensions());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(ForgedTeeGeometryProfile::PROFILE_ID_CROSS, $profile['profile_id']);
        self::assertSame(22.5, $profile['profile_parameters']['centre_to_end_mm']);
        self::assertCount(4, $profile['ports']);
        self::assertVector([0, 0, 0], $profile['ports'][0]['point_local_mm']);
        self::assertVector([45.0, 0, 0], $profile['ports'][1]['point_local_mm']);
        self::assertVector([22.5, 22.5, 0], $profile['ports'][2]['point_local_mm']);
        self::assertVector([22.5, -22.5, 0], $profile['ports'][3]['point_local_mm']);
        self::assertVector([0, -1, 0], $profile['ports'][3]['outward_direction_local']);
    }

    public function test_every_exact_b16_11_socket_tee_row_resolves_with_correct_a_and_geometry(): void
    {
        $pack = json_decode(file_get_contents(dirname(__DIR__, 3) . '/standards-packs/reference/forged-fitting-dimensions.ref.json'), true, 512, JSON_THROW_ON_ERROR);
        $dimensions = $this->dimensions();

        $count = 0;
        foreach ($pack['dimensions'] as $row) {
            if ($row['sourceTable'] !== 'Table 6.1-1') {
                continue;
            }
            $count++;
            foreach (['TEE', 'CROSS'] as $fitting) {
                $method = $fitting === 'TEE' ? 'resolveTee' : 'resolveCross';
                $profile = ForgedTeeGeometryProfile::{$method}('SW', $row['classDesignation'], $row['nps'], $dimensions);
                $a = (float) $row['bendDimensions']['90']['mm'];

                self::assertSame('RESOLVED', $profile['status'], "SW {$row['nps']} Class {$row['classDesignation']} $fitting");
                self::assertSame($a, $profile['profile_parameters']['centre_to_end_mm']);
                self::assertSame($row['sourceTable'], $profile['profile_parameters']['source_table']);
                // Check run length is 2*A
                self::assertEqualsWithDelta([2 * $a, 0, 0], $profile['ports'][1]['point_local_mm'], 1e-9);
                self::assertEqualsWithDelta([$a, $a, 0], $profile['ports'][2]['point_local_mm'], 1e-9);
                if ($fitting === 'CROSS') {
                    self::assertEqualsWithDelta([$a, -$a, 0], $profile['ports'][3]['point_local_mm'], 1e-9);
                }
            }
        }
        self::assertGreaterThanOrEqual(27, $count);
    }

    public function test_every_exact_b16_11_threaded_tee_row_resolves(): void
    {
        $pack = json_decode(file_get_contents(dirname(__DIR__, 3) . '/standards-packs/reference/forged-fitting-dimensions.ref.json'), true, 512, JSON_THROW_ON_ERROR);
        $dimensions = $this->dimensions();

        $count = 0;
        foreach ($pack['dimensions'] as $row) {
            if ($row['sourceTable'] !== 'Table 6.1-3') {
                continue;
            }
            $count++;
            $profile = ForgedTeeGeometryProfile::resolveTee('SC', $row['classDesignation'], $row['nps'], $dimensions);
            $a = (float) $row['bendDimensions']['90']['mm'];
            self::assertSame('RESOLVED', $profile['status'], "SC {$row['nps']} Class {$row['classDesignation']}");
            self::assertSame($a, $profile['profile_parameters']['centre_to_end_mm']);
        }
        self::assertGreaterThanOrEqual(36, $count);
    }

    public function test_missing_class_or_size_is_unresolved_not_interpolated(): void
    {
        $dimensions = $this->dimensions();
        $missingClass = ForgedTeeGeometryProfile::resolveTee('SW', 2000, '1/2', $dimensions);
        self::assertSame('UNRESOLVED', $missingClass['status']);
        self::assertSame('SIZE_CLASS_NOT_COVERED', $missingClass['reason']);

        $missingNps = ForgedTeeGeometryProfile::resolveTee('SW', 3000, '6', $dimensions);
        self::assertSame('UNRESOLVED', $missingNps['status']);
    }

    public function test_roll_clocks_branch_around_run_axis(): void
    {
        $profile = ForgedTeeGeometryProfile::resolveTee('SW', 3000, '1/2', $this->dimensions());
        $pose0 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:forged-tee:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [1000, 2000, 300],
            azimuthDeg: 0,
            inclinationDeg: 0,
            rollDeg: 0,
        );
        $pose90 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:forged-tee:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [1000, 2000, 300],
            azimuthDeg: 0,
            inclinationDeg: 0,
            rollDeg: 90,
        );

        $transformed0 = ComponentPortGeometryTransformer::transform($profile, $pose0);
        $transformed90 = ComponentPortGeometryTransformer::transform($profile, $pose90);

        self::assertSame('RESOLVED', $transformed0['status']);
        self::assertSame('RESOLVED', $transformed90['status']);

        // Branch point local [A,A,0] with A=15.5
        // At roll 0, branch is +Y in model. At roll 90, branch is +Z.
        $branch0 = $transformed0['ports'][2]['point_model_mm'];
        $branch90 = $transformed90['ports'][2]['point_model_mm'];

        // Anchor at [1000,2000,300] + local [15.5,15.5,0] rotated
        self::assertEqualsWithDelta([1015.5, 2015.5, 300.0], $branch0, 1e-6);
        self::assertEqualsWithDelta([1015.5, 2000.0, 315.5], $branch90, 1e-6);

        // Outward directions also rotate
        self::assertEqualsWithDelta([0, 1, 0], $transformed0['ports'][2]['outward_direction_model'], 1e-6);
        self::assertEqualsWithDelta([0, 0, 1], $transformed90['ports'][2]['outward_direction_model'], 1e-6);
    }

    /** @param array{0:float,1:float,2:float} $expected @param array{0:float,1:float,2:float} $actual */
    private static function assertVector(array $expected, array $actual): void
    {
        self::assertCount(3, $actual);
        foreach ([0, 1, 2] as $i) {
            self::assertEqualsWithDelta($expected[$i], (float) $actual[$i], 1e-9, "vector component $i");
        }
    }

    private function dimensions(): ForgedFittingDimensions
    {
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new PipeReference($refDir);
        // PipeReference is needed by ForgedFittingDimensions; but we can create via new ForgedFittingDimensions with directory
        $dims = new ForgedFittingDimensions($refDir, $pipe);
        return $dims;
    }
}
