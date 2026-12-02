<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Component;
use App\Models\Port;
use App\Services\ComponentPortGeometryTransformer;
use App\Services\ComponentPoseService;
use App\Services\ManualComponentOrientation3D;
use App\Services\RingGeometryProfile;
use App\Support\Reference\PipeReference;
use App\Support\Reference\RingJointGasketDimensions;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

final class RingGeometryProfileTest extends TestCase
{
    public function test_ring_r_uses_synthetic_height_when_no_pack(): void
    {
        $profile = RingGeometryProfile::resolve('2', 'R');

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(RingGeometryProfile::PROFILE_ID, $profile['profile_id']);
        self::assertSame('2', $profile['profile_revision']);
        self::assertSame('R', $profile['profile_parameters']['ring_profile']);
        self::assertSame(14.29, $profile['profile_parameters']['nominal_thickness_mm']);
        self::assertSame('B16.20', $profile['profile_parameters']['standard_code']);
        self::assertCount(2, $profile['ports']);
        self::assertSame([0.0, 0.0, 0.0], $profile['ports'][0]['point_local_mm']);
        self::assertSame([14.29, 0.0, 0.0], $profile['ports'][1]['point_local_mm']);
        self::assertFalse($profile['roll_affects_port_geometry']);
    }

    public function test_ring_rx_and_bx_synthetic_heights_when_no_pack(): void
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

    public function test_ring_per_ring_r_via_ring_number(): void
    {
        $dims = $this->ringDimensions();
        $a = RingGeometryProfile::resolve('2', 'R', $dims, null, 'R-23');
        self::assertSame('RESOLVED', $a['status']);
        self::assertSame('R-23', $a['profile_parameters']['ring_number']);
        self::assertSame(16.0, $a['profile_parameters']['nominal_thickness_mm']);
        self::assertSame([16.0, 0.0, 0.0], $a['ports'][1]['point_local_mm']);
        self::assertSame('R', $a['profile_parameters']['ring_profile']);

        $b = RingGeometryProfile::resolve('1/2', 'R', $dims, null, 'R-11');
        self::assertSame(9.65, $b['profile_parameters']['nominal_thickness_mm']);

        $c = RingGeometryProfile::resolve('10', 'R', $dims, null, 'R-55');
        self::assertSame(35.05, $c['profile_parameters']['nominal_thickness_mm']);

        // Normalize without hyphen / lower case
        $d = RingGeometryProfile::resolve('10', 'R', $dims, null, 'r55');
        self::assertSame('RESOLVED', $d['status']);
        self::assertSame('R-55', $d['profile_parameters']['ring_number']);
    }

    public function test_ring_per_ring_r_via_nps_class_mapping(): void
    {
        $dims = $this->ringDimensions();
        // B16.5 Tables: 2in Class 300 -> R-23 (H 0.63in / 16.00mm)
        $p = RingGeometryProfile::resolve('2', 'R', $dims, 300);
        self::assertSame('RESOLVED', $p['status']);
        self::assertSame('R-23', $p['profile_parameters']['ring_number']);
        self::assertSame(16.0, $p['profile_parameters']['nominal_thickness_mm']);

        // 1/2in Class 300 -> R-11 (0.38in / 9.65mm)
        $q = RingGeometryProfile::resolve('1/2', 'R', $dims, 300);
        self::assertSame('R-11', $q['profile_parameters']['ring_number']);
        self::assertSame(9.65, $q['profile_parameters']['nominal_thickness_mm']);

        // Class 400 must mirror 300 per pack convention
        $r = RingGeometryProfile::resolve('2', 'R', $dims, 400);
        self::assertSame('R-23', $r['profile_parameters']['ring_number']);

        // 6in 150 -> R-43, 10in 300 -> R-53
        $s = RingGeometryProfile::resolve('6', 'R', $dims, 150);
        self::assertSame('R-43', $s['profile_parameters']['ring_number']);
    }

    public function test_ring_per_ring_rx_and_bx_via_ring_number(): void
    {
        $dims = $this->ringDimensions();
        $rx20 = RingGeometryProfile::resolve('1', 'RX', $dims, null, 'RX-20');
        self::assertSame('RESOLVED', $rx20['status']);
        self::assertSame('RX-20', $rx20['profile_parameters']['ring_number']);
        self::assertSame(19.05, $rx20['profile_parameters']['nominal_thickness_mm']);
        self::assertSame('RX', $rx20['profile_parameters']['ring_profile']);

        $bx150 = RingGeometryProfile::resolve('2', 'BX', $dims, null, 'BX-150');
        self::assertSame('RESOLVED', $bx150['status']);
        self::assertSame(9.3, $bx150['profile_parameters']['nominal_thickness_mm']);

        $bx160 = RingGeometryProfile::resolve('4', 'BX', $dims, null, 'BX-160');
        self::assertSame(23.83, $bx160['profile_parameters']['nominal_thickness_mm']);
    }

    public function test_ring_unresolved_when_per_ring_lookup_fails(): void
    {
        $dims = $this->ringDimensions();
        // R without class and without ringNumber -> needs class for mapping
        $u = RingGeometryProfile::resolve('2', 'R', $dims, null, null);
        self::assertSame('UNRESOLVED', $u['status']);

        // Unknown ring number
        $v = RingGeometryProfile::resolve('2', 'R', $dims, null, 'R-999');
        self::assertSame('UNRESOLVED', $v['status']);
        self::assertSame('RING_NUMBER_NOT_COVERED', $v['reason']);

        // BX without ringNumber
        $w = RingGeometryProfile::resolve('2', 'BX', $dims, null, null);
        self::assertSame('UNRESOLVED', $w['status']);
        self::assertSame('RING_NUMBER_REQUIRED_FOR_BX', $w['reason']);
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
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new PipeReference($refDir);
        $service = (new ReflectionClass(ComponentPoseService::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(ComponentPoseService::class, 'fittingDimensions'))->setValue($service, new \App\Support\Reference\FittingDimensions($refDir, $pipe));
        (new ReflectionProperty(ComponentPoseService::class, 'flangeDimensions'))->setValue($service, new \App\Support\Reference\FlangeDimensions($refDir, $pipe));
        (new ReflectionProperty(ComponentPoseService::class, 'ringJointGasketDimensions'))->setValue($service, new RingJointGasketDimensions($refDir, $pipe));
        (new ReflectionProperty(ComponentPoseService::class, 'forgedFittingDimensions'))->setValue($service, new \App\Support\Reference\ForgedFittingDimensions($refDir, $pipe));
        (new ReflectionProperty(ComponentPoseService::class, 'forgedElbowDimensions'))->setValue($service, new \App\Support\Reference\ForgedFittingElbowDimensions($refDir, $pipe));
        (new ReflectionProperty(ComponentPoseService::class, 'oletDimensions'))->setValue($service, new \App\Support\Reference\OletDimensions($refDir, $pipe));
        (new ReflectionProperty(ComponentPoseService::class, 'valveDimensions'))->setValue($service, new \App\Support\Reference\ValveDimensions($refDir, $pipe));
        (new ReflectionProperty(ComponentPoseService::class, 'pipeReference'))->setValue($service, $pipe);

        $ring = new Component;
        $ring->setRawAttributes(['template_code' => 'RING', 'nominal_size' => '2', 'fitting_qualifier' => 'R', 'fitting_standard' => 'B16.20', 'fitting_class_designation' => 300], true);
        $ring->setRelation('ports', new Collection([$this->port(1, 'RUN', 'FL'), $this->port(2, 'RUN', 'FL')]));
        self::assertTrue($this->invoke($service, 'supportsGeometry', $ring));
        self::assertTrue($this->invoke($service, 'profilePortShapeMatches', $ring));
        $profile = $this->invoke($service, 'resolveGeometryProfile', $ring);
        self::assertSame(RingGeometryProfile::PROFILE_ID, $profile['profile_id']);
        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame('R', $profile['profile_parameters']['ring_profile']);
        self::assertSame('R-23', $profile['profile_parameters']['ring_number']);
        self::assertSame(16.0, $profile['profile_parameters']['nominal_thickness_mm']);

        // Without class the same R component is UNRESOLVED when pack is present (needs mapping)
        $ringNoClass = new Component;
        $ringNoClass->setRawAttributes(['template_code' => 'RING', 'nominal_size' => '2', 'fitting_qualifier' => 'R', 'fitting_standard' => 'B16.20'], true);
        $ringNoClass->setRelation('ports', new Collection([$this->port(1, 'RUN', 'FL'), $this->port(2, 'RUN', 'FL')]));
        $unresolved = $this->invoke($service, 'resolveGeometryProfile', $ringNoClass);
        self::assertSame('UNRESOLVED', $unresolved['status']);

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

    private function ringDimensions(): RingJointGasketDimensions
    {
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new PipeReference($refDir);
        return new RingJointGasketDimensions($refDir, $pipe);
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
