<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Component;
use App\Models\Port;
use App\Services\BlindGeometryProfile;
use App\Services\ComponentPortGeometryTransformer;
use App\Services\ComponentPoseService;
use App\Services\GasketGeometryProfile;
use App\Services\ManualComponentOrientation3D;
use App\Services\SpectacleBlindGeometryProfile;
use App\Support\Reference\FlangeDimensions;
use App\Support\Reference\PipeReference;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

final class GasketBlindSpectacleGeometryProfileTest extends TestCase
{
    public function test_gasket_is_two_port_linear_with_synthetic_thickness(): void
    {
        $profile = GasketGeometryProfile::resolve('2');

        self::assertSame('RESOLVED', $profile['status']);
        self::assertSame(GasketGeometryProfile::PROFILE_ID, $profile['profile_id']);
        self::assertSame('1', $profile['profile_revision']);
        self::assertSame('MM', $profile['coordinate_unit']);
        self::assertSame([0.0, 0.0, 0.0], $profile['anchor_local_mm']);
        self::assertSame([1.0, 0.0, 0.0], $profile['primary_axis_local']);
        self::assertSame('GASKET_FL_THICKNESS_V1', $profile['profile_parameters']['geometry_contract']);
        self::assertSame(3.0, $profile['profile_parameters']['nominal_thickness_mm']);
        self::assertCount(2, $profile['ports']);
        self::assertSame([0.0, 0.0, 0.0], $profile['ports'][0]['point_local_mm']);
        self::assertSame([3.0, 0.0, 0.0], $profile['ports'][1]['point_local_mm']);
        self::assertSame([-1.0, 0.0, 0.0], $profile['ports'][0]['outward_direction_local']);
        self::assertSame([1.0, 0.0, 0.0], $profile['ports'][1]['outward_direction_local']);
        self::assertFalse($profile['roll_affects_port_geometry']);
    }

    public function test_gasket_missing_nps_is_unresolved(): void
    {
        $profile = GasketGeometryProfile::resolve(null);
        self::assertSame('UNRESOLVED', $profile['status']);
        self::assertSame('MISSING_NPS', $profile['reason']);

        $empty = GasketGeometryProfile::resolve('');
        self::assertSame('UNRESOLVED', $empty['status']);
    }

    public function test_gasket_transform_is_linear_and_roll_free(): void
    {
        $profile = GasketGeometryProfile::resolve('4');
        $pose0 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:gasket:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [1000, 2000, 300],
            azimuthDeg: 45,
            inclinationDeg: 10,
            rollDeg: 0,
        );
        $pose90 = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:gasket:local:v1',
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

    public function test_blind_single_port_resolved_without_rating_and_with_rating_has_tf(): void
    {
        $dims = $this->flangeDimensions();

        $noRating = BlindGeometryProfile::resolve('6', null, 'BL', $dims);
        self::assertSame('RESOLVED', $noRating['status']);
        self::assertSame(BlindGeometryProfile::PROFILE_ID, $noRating['profile_id']);
        self::assertCount(1, $noRating['ports']);
        self::assertSame([0.0, 0.0, 0.0], $noRating['ports'][0]['point_local_mm']);
        self::assertSame([-1.0, 0.0, 0.0], $noRating['ports'][0]['outward_direction_local']);
        self::assertSame('RUN', $noRating['ports'][0]['role']);
        self::assertSame('UNRESOLVED', $noRating['profile_parameters']['body_extent_status']);
        self::assertSame('CLASS_REQUIRED_FOR_THICKNESS', $noRating['profile_parameters']['body_extent_reason']);

        // Missing NPS
        $noNps = BlindGeometryProfile::resolve(null, 150, 'BL', $dims);
        self::assertSame('UNRESOLVED', $noNps['status']);
        self::assertSame('MISSING_NPS', $noNps['reason']);

        // With rating: 6\" CL150 B16.5 -> tf should be present (approx 22-25mm). Verify body_extent RESOLVED and reference_points.
        $withRating = BlindGeometryProfile::resolve('6', 150, 'BL', $dims, null, 'B16.5');
        self::assertSame('RESOLVED', $withRating['status']);
        self::assertSame('RESOLVED', $withRating['profile_parameters']['body_extent_status']);
        self::assertGreaterThan(0, $withRating['profile_parameters']['body_length_mm']);
        self::assertSame('tfMm', $withRating['profile_parameters']['body_length_field']);
        self::assertArrayHasKey('reference_points', $withRating);
        self::assertEqualsWithDelta([$withRating['profile_parameters']['body_length_mm'], 0.0, 0.0], $withRating['reference_points']['blind_face'], 1e-9);

        // B16.47A alias
        $b47a = BlindGeometryProfile::resolve('30', 150, 'BL', $dims, null, 'B16.47A');
        self::assertSame('RESOLVED', $b47a['status']);
        // Series A or B for 30" should be resolvable (B16.47)
        self::assertSame('RESOLVED', $b47a['profile_parameters']['body_extent_status']);
    }

    public function test_spectacle_blind_is_two_port_with_blind_tf_or_synthetic(): void
    {
        $dims = $this->flangeDimensions();

        $noRating = SpectacleBlindGeometryProfile::resolve('6', null, null, $dims);
        self::assertSame('RESOLVED', $noRating['status']);
        self::assertSame(SpectacleBlindGeometryProfile::PROFILE_ID, $noRating['profile_id']);
        self::assertCount(2, $noRating['ports']);
        self::assertSame([0.0, 0.0, 0.0], $noRating['ports'][0]['point_local_mm']);
        self::assertSame([6.0, 0.0, 0.0], $noRating['ports'][1]['point_local_mm']);
        self::assertSame('UNRESOLVED', $noRating['profile_parameters']['body_extent_status']);
        self::assertSame(6.0, $noRating['profile_parameters']['nominal_thickness_mm']);
        self::assertStringContainsString('Synthetic', $noRating['profile_parameters']['thickness_note']);

        $withRating = SpectacleBlindGeometryProfile::resolve('6', 300, 'B16.5', $dims);
        self::assertSame('RESOLVED', $withRating['status']);
        self::assertSame('RESOLVED', $withRating['profile_parameters']['body_extent_status']);
        self::assertGreaterThan(0, $withRating['profile_parameters']['nominal_thickness_mm']);
        self::assertSame([0.0, 0.0, 0.0], $withRating['ports'][0]['point_local_mm']);
        self::assertEqualsWithDelta([$withRating['profile_parameters']['nominal_thickness_mm'], 0.0, 0.0], $withRating['ports'][1]['point_local_mm'], 1e-9);
        self::assertSame([-1.0, 0.0, 0.0], $withRating['ports'][0]['outward_direction_local']);
        self::assertSame([1.0, 0.0, 0.0], $withRating['ports'][1]['outward_direction_local']);
        self::assertFalse($withRating['roll_affects_port_geometry']);
    }

    public function test_spectacle_missing_nps_is_unresolved(): void
    {
        $profile = SpectacleBlindGeometryProfile::resolve(null, 150, 'B16.5', $this->flangeDimensions());
        self::assertSame('UNRESOLVED', $profile['status']);
        self::assertSame('MISSING_NPS', $profile['reason']);
    }

    public function test_pose_service_admits_expected_port_shapes(): void
    {
        $service = (new ReflectionClass(ComponentPoseService::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(ComponentPoseService::class, 'fittingDimensions'))->setValue($service, $this->fittingDimensionsRaw());
        (new ReflectionProperty(ComponentPoseService::class, 'flangeDimensions'))->setValue($service, $this->flangeDimensions());
        // Minimal other deps: pipeReference not needed for these templates but required for construction reflection? Set null via closure? Instead use reflection to set only needed.
        // supportsGeometry / profilePortShapeMatches don't use fittingDimensions except resolve which we don't call here for shape.

        $gasket = new Component;
        $gasket->setRawAttributes(['template_code' => 'GASKET', 'nominal_size' => '2'], true);
        $gasket->setRelation('ports', new Collection([$this->port(1,'RUN','FL'), $this->port(2,'RUN','FL')]));
        self::assertTrue($this->invoke($service, 'supportsGeometry', $gasket));
        self::assertTrue($this->invoke($service, 'profilePortShapeMatches', $gasket));
        $gasketBad = new Component;
        $gasketBad->setRawAttributes(['template_code'=>'GASKET'], true);
        $gasketBad->setRelation('ports', new Collection([$this->port(1,'RUN','BW'), $this->port(2,'RUN','BW')]));
        self::assertFalse($this->invoke($service, 'profilePortShapeMatches', $gasketBad));

        $blind = new Component;
        $blind->setRawAttributes(['template_code'=>'BLIND','nominal_size'=>'4'], true);
        $blind->setRelation('ports', new Collection([$this->port(1,'RUN','FL')]));
        self::assertTrue($this->invoke($service, 'supportsGeometry', $blind));
        self::assertTrue($this->invoke($service, 'profilePortShapeMatches', $blind));
        $blindTwo = new Component;
        $blindTwo->setRawAttributes(['template_code'=>'BLIND'], true);
        $blindTwo->setRelation('ports', new Collection([$this->port(1,'RUN','FL'),$this->port(2,'RUN','FL')]));
        self::assertFalse($this->invoke($service, 'profilePortShapeMatches', $blindTwo));

        $spec = new Component;
        $spec->setRawAttributes(['template_code'=>'SPECTACLE_BLIND','nominal_size'=>'6'], true);
        $spec->setRelation('ports', new Collection([$this->port(1,'RUN','FL'),$this->port(2,'RUN','FL')]));
        self::assertTrue($this->invoke($service, 'supportsGeometry', $spec));
        self::assertTrue($this->invoke($service, 'profilePortShapeMatches', $spec));

        // Resolve via pose service: gasket, blind, spectacle
        $gasketProfile = $this->invoke($service,'resolveGeometryProfile',$gasket);
        self::assertSame(GasketGeometryProfile::PROFILE_ID, $gasketProfile['profile_id']);
        self::assertSame('RESOLVED', $gasketProfile['status']);

        $blindProfile = $this->invoke($service,'resolveGeometryProfile',$blind);
        self::assertSame(BlindGeometryProfile::PROFILE_ID, $blindProfile['profile_id']);

        $specProfile = $this->invoke($service,'resolveGeometryProfile',$spec);
        self::assertSame(SpectacleBlindGeometryProfile::PROFILE_ID, $specProfile['profile_id']);
    }

    public function test_blind_transform_single_port_at_anchor(): void
    {
        $dims = $this->flangeDimensions();
        $profile = BlindGeometryProfile::resolve('4', 150, 'BL', $dims);
        $pose = ManualComponentOrientation3D::framedTransform(
            localFrameId: 'component:blind:local:v1',
            modelFrameId: 'project:model:v1',
            coordinateUnit: 'MM',
            anchorModel: [500, 600, 700],
            azimuthDeg: 90,
            inclinationDeg: 0,
            rollDeg: 45,
        );
        $resolved = ComponentPortGeometryTransformer::transform($profile, $pose);
        self::assertSame('RESOLVED', $resolved['status']);
        self::assertCount(1, $resolved['ports']);
        self::assertEqualsWithDelta([500, 600, 700], $resolved['ports'][0]['point_model'], 1e-9);
    }

    private function flangeDimensions(): FlangeDimensions
    {
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new PipeReference($refDir);
        return new FlangeDimensions($refDir, $pipe);
    }

    private function fittingDimensionsRaw(): \App\Support\Reference\FittingDimensions
    {
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new PipeReference($refDir);
        return new \App\Support\Reference\FittingDimensions($refDir, $pipe);
    }

    private function port(int $seq, string $role, string $endType): Port
    {
        $p = new Port;
        $p->setRawAttributes(['seq'=>$seq,'role'=>$role,'end_type'=>$endType], true);
        return $p;
    }

    private function invoke(ComponentPoseService $service, string $method, mixed ...$args): mixed
    {
        return (new ReflectionMethod(ComponentPoseService::class, $method))->invoke($service, ...$args);
    }
}
