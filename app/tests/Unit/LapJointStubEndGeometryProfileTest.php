<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ComponentPortGeometryTransformer;
use App\Services\LapJointStubEndGeometryProfile;
use App\Services\ManualComponentOrientation3D;
use App\Support\Reference\FittingDimensions;
use App\Support\Reference\PipeReference;
use PHPUnit\Framework\TestCase;

final class LapJointStubEndGeometryProfileTest extends TestCase
{
    public function test_long_pattern_uses_F_and_carries_barrel_and_lap_dimensions(): void
    {
        $profile = LapJointStubEndGeometryProfile::resolve('LONG_PATTERN', '6', $this->dimensions());
        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(LapJointStubEndGeometryProfile::LONG_PATTERN_PROFILE_ID, $profile['profile_id']);
        self::assertSame('1', $profile['profile_revision']);
        self::assertSame([1, 2], array_column($profile['ports'], 'seq'));
        self::assertSame(['RUN', 'RUN'], array_column($profile['ports'], 'role'));
        // NPS 6 long F=203, barrel Max 171.3 Min 167.5, R=13, G=216 per Table 6.1-9
        self::assertSame(203.0, $profile['profile_parameters']['pattern_length_F_mm']);
        self::assertSame(171.3, $profile['profile_parameters']['barrel_od_max_mm']);
        self::assertSame(167.5, $profile['profile_parameters']['barrel_od_min_mm']);
        self::assertSame(13.0, $profile['profile_parameters']['fillet_R_mm']);
        self::assertSame(216.0, $profile['profile_parameters']['lap_G_mm']);
        self::assertSame('F', $profile['profile_parameters']['dimension_symbol']);
        self::assertSame('Table 6.1-9', $profile['profile_parameters']['source_table']);
        self::assertVector([0, 0, 0], $profile['ports'][0]['point_local_mm']);
        self::assertVector([203, 0, 0], $profile['ports'][1]['point_local_mm']);
        self::assertVector([-1, 0, 0], $profile['ports'][0]['outward_direction_local']);
        self::assertVector([1, 0, 0], $profile['ports'][1]['outward_direction_local']);
        self::assertFalse($profile['roll_affects_port_geometry']);
    }

    public function test_short_pattern_uses_short_F_length(): void
    {
        $profile = LapJointStubEndGeometryProfile::resolve('SHORT_PATTERN', '6', $this->dimensions());
        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(LapJointStubEndGeometryProfile::SHORT_PATTERN_PROFILE_ID, $profile['profile_id']);
        self::assertSame(89.0, $profile['profile_parameters']['pattern_length_F_mm']);
        self::assertSame('Table 6.1-9', $profile['profile_parameters']['source_table']);
    }

    public function test_aliases_long_short_normalize(): void
    {
        $long = LapJointStubEndGeometryProfile::resolve('LONG', '6', $this->dimensions());
        $short = LapJointStubEndGeometryProfile::resolve('SHORT', '6', $this->dimensions());
        self::assertSame('RESOLVED', $long['status']);
        self::assertSame(203.0, $long['profile_parameters']['pattern_length_F_mm']);
        self::assertSame('RESOLVED', $short['status']);
        self::assertSame(89.0, $short['profile_parameters']['pattern_length_F_mm']);
    }

    public function test_stub_end_roll_does_not_clock_ports(): void
    {
        $profile = LapJointStubEndGeometryProfile::resolve('LONG_PATTERN', '6', $this->dimensions());
        $pose0 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:stubend:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [0, 0, 0],
            azimuthDeg: 0,
            inclinationDeg: 0,
            rollDeg: 0,
        );
        $pose90 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:stubend:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [0, 0, 0],
            azimuthDeg: 0,
            inclinationDeg: 0,
            rollDeg: 90,
        );
        $resolved0 = ComponentPortGeometryTransformer::transform($profile, $pose0);
        $resolved90 = ComponentPortGeometryTransformer::transform($profile, $pose90);
        // Axisymmetric: points along X unaffected by roll
        self::assertVector([0, 0, 0], $resolved0['ports'][0]['point_model']);
        self::assertVector([0, 0, 0], $resolved90['ports'][0]['point_model']);
        self::assertVector([203, 0, 0], $resolved0['ports'][1]['point_model']);
        self::assertVector([203, 0, 0], $resolved90['ports'][1]['point_model']);
    }

    public function test_missing_or_uncovered_is_unresolved(): void
    {
        $cases = [
            [null, '6', 'MISSING_QUALIFIER'],
            ['UNKNOWN', '6', 'QUALIFIER_NOT_COVERED'],
            ['LONG_PATTERN', null, 'MISSING_NPS'],
            ['LONG_PATTERN', '50', 'PROJECT_SPEC_REQUIRED'],
        ];
        $dimensions = $this->dimensions();
        foreach ($cases as [$qualifier, $nps, $reason]) {
            $profile = LapJointStubEndGeometryProfile::resolve($qualifier, $nps, $dimensions);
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
