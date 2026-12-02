<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Component;
use App\Models\Port;
use App\Services\ComponentPortGeometryTransformer;
use App\Services\ComponentPoseService;
use App\Services\ManualComponentOrientation3D;
use App\Services\RingGeometryProfile;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

final class RingGeometryProfileTest extends TestCase
{
    public function test_ring_r_uses_synthetic_height(): void
    {
        $profile = RingGeometryProfile::resolve('2', 'R');

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(RingGeometryProfile::PROFILE_ID, $profile['profile_id']);
        self::assertSame('1', $profile['profile_revision']);
        self::assertSame('R', $profile['profile_parameters']['ring_profile']);
        self::assertSame(14.29, $profile['profile_parameters']['nominal_thickness_mm']);
        self::assertSame('B16.20', $profile['profile_parameters']['standard_code']);
        self::assertCount(2, $profile['ports']);
        self::assertSame([0.0, 0.0, 0.0], $profile['ports'][0]['point_local_mm']);
        self::assertSame([14.29, 0.0, 0.0], $profile['ports'][1]['point_local_mm']);
        self::assertFalse($profile['roll_affects_port_geometry']);
    }

    public function test_ring_rx_and_bx_heights(): void
    {
        $rx = RingGeometryProfile::resolve('4', 'RX');
        self::assertSame('RESOLVED', $rx['status']);
        self::assertSame('RX', $rx['profile_parameters']['ring_profile']);
        self::assertSame(19.05, $rx['profile_parameters']['nominal_thickness_mm']);
        self::assertSame([19.05, 0.0, 0.0], $rx['ports'][1]['point_local_mm']);

        $bx = RingGeometryProfile::resolve('6', 'BX');
        self::assertSame('RESOLVED', $bx['status']);
        self::assertSame('BX', $bx['profile_parameters']['ring_profile']);
        self::assertSame(22.23, $bx['profile_parameters']['nominal_thickness_mm']);
        self::assertSame([22.23, 0.0, 0.0], $bx['ports'][1]['point_local_mm']);
    }

    public function test_ring_default_is_r_when_qualifier_missing(): void
    {
        $profile = RingGeometryProfile::resolve('2', null);
        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame('R', $profile['profile_parameters']['ring_profile']);
        self::assertSame(14.29, $profile['profile_parameters']['nominal_thickness_mm']);
    }

    public function test_ring_missing_nps_is_unresolved(): void
    {
        $profile = RingGeometryProfile::resolve(null, 'R');
        self::assertSame('UNRESOLVED', $profile['status']);
        self::assertSame('MISSING_NPS', $profile['reason']);

        $empty = RingGeometryProfile::resolve('', 'RX');
        self::assertSame('UNRESOLVED', $empty['status']);
    }

    public function test_ring_transform_is_linear_and_roll_free(): void
    {
        $profile = RingGeometryProfile::resolve('4', 'R');
        $pose0 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:ring:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [1000, 2000, 300],
            azimuthDeg: 45,
            inclinationDeg: 10,
            rollDeg: 0,
        );
        $pose90 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:ring:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [1000, 2000, 300],
            azimuthDeg: 45,
            inclinationDeg: 10,
            rollDeg: 90,
        );
        $t0 = ComponentPortGeometryTransformer::transform($profile, $pose0);
        $t90 = ComponentPortGeometryTransformer::transform($profile, $pose90);
        self::assertSame('RESOLVED', $t0['status']);
        self::assertEqualsWithDelta($t0['ports'][0]['point_model'], $t90['ports'][0]['point_model'], 1e-9);
        self::assertEqualsWithDelta($t0['ports'][1]['point_model'], $t90['ports'][1]['point_model'], 1e-9);
    }

    public function test_pose_service_admits_ring_port_shape(): void
    {
        $service = (new ReflectionClass(ComponentPoseService::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(ComponentPoseService::class, 'fittingDimensions'))->setValue($service, $this->fittingDimensionsRaw());
        // flangeDimensions needed for Blind etc but not for Ring; set dummy
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new \App\Support\Reference\PipeReference($refDir);
        $flange = new \App\Support\Reference\FlangeDimensions($refDir, $pipe);
        (new ReflectionProperty(ComponentPoseService::class, 'flangeDimensions'))->setValue($service, $flange);

        $ring = new Component;
        $ring->setRawAttributes(['template_code' => 'RING', 'nominal_size' => '2', 'fitting_qualifier' => 'R', 'fitting_standard' => 'B16.20'], true);
        $ring->setRelation('ports', new Collection([$this->port(1, 'RUN', 'FL'), $this->port(2, 'RUN', 'FL')]));
        self::assertTrue($this->invoke($service, 'supportsGeometry', $ring));
        self::assertTrue($this->invoke($service, 'profilePortShapeMatches', $ring));
        $profile = $this->invoke($service, 'resolveGeometryProfile', $ring);
        self::assertSame(RingGeometryProfile::PROFILE_ID, $profile['profile_id']);
        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame('R', $profile['profile_parameters']['ring_profile']);

        $ringRx = new Component;
        $ringRx->setRawAttributes(['template_code' => 'RING', 'fitting_qualifier' => 'RX'], true);
        $ringRx->setRelation('ports', new Collection([$this->port(1, 'RUN', 'FL'), $this->port(2, 'RUN', 'FL')]));
        self::assertTrue($this->invoke($service, 'profilePortShapeMatches', $ringRx));

        $badQual = new Component;
        $badQual->setRawAttributes(['template_code' => 'RING', 'fitting_qualifier' => 'FOO'], true);
        $badQual->setRelation('ports', new Collection([$this->port(1, 'RUN', 'FL'), $this->port(2, 'RUN', 'FL')]));
        self::assertFalse($this->invoke($service, 'profilePortShapeMatches', $badQual));

        $badEnds = new Component;
        $badEnds->setRawAttributes(['template_code' => 'RING', 'fitting_qualifier' => 'R'], true);
        $badEnds->setRelation('ports', new Collection([$this->port(1, 'RUN', 'BW'), $this->port(2, 'RUN', 'BW')]));
        self::assertFalse($this->invoke($service, 'profilePortShapeMatches', $badEnds));
    }

    private function fittingDimensionsRaw(): \App\Support\Reference\FittingDimensions
    {
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new \App\Support\Reference\PipeReference($refDir);
        return new \App\Support\Reference\FittingDimensions($refDir, $pipe);
    }

    private function port(int $seq, string $role, string $endType): Port
    {
        $p = new Port;
        $p->setRawAttributes(['seq' => $seq, 'role' => $role, 'end_type' => $endType], true);
        return $p;
    }

    private function invoke(ComponentPoseService $service, string $method, mixed ...$args): mixed
    {
        return (new ReflectionMethod(ComponentPoseService::class, $method))->invoke($service, ...$args);
    }
}
