<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ButtWeldReturnGeometryProfile;
use App\Services\ComponentPortGeometryTransformer;
use App\Services\ManualComponentOrientation3D;
use App\Support\Reference\FittingDimensions;
use App\Support\Reference\PipeReference;
use PHPUnit\Framework\TestCase;

final class ButtWeldReturnGeometryProfileTest extends TestCase
{
    public function test_180lr_profile_uses_centre_to_centre_O_and_carries_K(): void
    {
        $profile = ButtWeldReturnGeometryProfile::resolve('180LR', '6', $this->dimensions());

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(ButtWeldReturnGeometryProfile::LONG_RADIUS_PROFILE_ID, $profile['profile_id']);
        self::assertSame('1', $profile['profile_revision']);
        self::assertSame([1, 2], array_column($profile['ports'], 'seq'));
        self::assertSame(['RUN', 'RUN'], array_column($profile['ports'], 'role'));
        // NPS 6: O=457, K=313 per Table 6.1-3
        self::assertSame(457.0, $profile['profile_parameters']['center_to_center_O_mm']);
        self::assertSame(313.0, $profile['profile_parameters']['back_to_face_K_mm']);
        self::assertSame('O', $profile['profile_parameters']['dimension_symbol']);
        self::assertSame('K', $profile['profile_parameters']['back_dimension_symbol']);
        self::assertSame('Table 6.1-3', $profile['profile_parameters']['source_table']);
        self::assertSame(180.0, $profile['profile_parameters']['bend_angle_deg']);
        self::assertVector([0, 0, 0], $profile['ports'][0]['point_local_mm']);
        self::assertVector([457, 0, 0], $profile['ports'][1]['point_local_mm']);
        self::assertVector([0, -1, 0], $profile['ports'][0]['outward_direction_local']);
        self::assertVector([0, -1, 0], $profile['ports'][1]['outward_direction_local']);
        self::assertTrue($profile['roll_affects_port_geometry']);
    }

    public function test_180sr_profile_uses_short_radius_table(): void
    {
        $profile = ButtWeldReturnGeometryProfile::resolve('180SR', '6', $this->dimensions());
        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(ButtWeldReturnGeometryProfile::SHORT_RADIUS_PROFILE_ID, $profile['profile_id']);
        // NPS 6 SR: O=305, K=237 per Table 6.1-5
        self::assertSame(305.0, $profile['profile_parameters']['center_to_center_O_mm']);
        self::assertSame(237.0, $profile['profile_parameters']['back_to_face_K_mm']);
        self::assertSame('Table 6.1-5', $profile['profile_parameters']['source_table']);
    }

    public function test_manual_roll_clocks_the_U_bend_plane(): void
    {
        $profile = ButtWeldReturnGeometryProfile::resolve('180LR', '6', $this->dimensions());
        $pose = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:return:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [100, 200, 300],
            azimuthDeg: 0,
            inclinationDeg: 0,
            rollDeg: 90,
        );

        $resolved = ComponentPortGeometryTransformer::transform($profile, $pose);
        self::assertSame('RESOLVED', $resolved['status']);
        // With 0 azimuth/inclination and 90 roll, local Y -> model Z
        // Both ports still separated along local X -> model X; directions rotate Y->Z
        self::assertVector([100, 200, 300], $resolved['ports'][0]['point_model']);
        self::assertVector([557, 200, 300], $resolved['ports'][1]['point_model']);
        self::assertVector([0, 0, -1], $resolved['ports'][0]['outward_direction_model']);
        self::assertVector([0, 0, -1], $resolved['ports'][1]['outward_direction_model']);
    }

    public function test_missing_or_uncovered_variant_is_unresolved(): void
    {
        $cases = [
            [null, '6', 'MISSING_QUALIFIER'],
            ['90LR', '6', 'QUALIFIER_NOT_COVERED'],
            ['180LR', null, 'MISSING_NPS'],
            ['180LR', '50', 'PROJECT_SPEC_REQUIRED'],
        ];
        $dimensions = $this->dimensions();
        foreach ($cases as [$qualifier, $nps, $reason]) {
            $profile = ButtWeldReturnGeometryProfile::resolve($qualifier, $nps, $dimensions);
            self::assertSame('UNRESOLVED', $profile['status']);
            self::assertSame($reason, $profile['reason']);
            self::assertSame([], $profile['ports']);
        }
    }

    private function dimensions(): FittingDimensions
    {
        $referenceDirectory = dirname(__DIR__, 3).'/standards-packs/reference';

        return new FittingDimensions($referenceDirectory, new PipeReference($referenceDirectory));
    }

    /** @param list<int|float> $expected @param list<int|float> $actual */
    private static function assertVector(array $expected, array $actual): void
    {
        self::assertCount(3, $actual);
        foreach ($expected as $index => $value) {
            self::assertEqualsWithDelta((float) $value, (float) $actual[$index], 1e-9);
        }
    }
}
