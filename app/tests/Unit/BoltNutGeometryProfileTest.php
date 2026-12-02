<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Component;
use App\Services\BoltGeometryProfile;
use App\Services\ComponentPortGeometryTransformer;
use App\Services\ComponentPoseService;
use App\Services\ManualComponentOrientation3D;
use App\Services\NutGeometryProfile;
use App\Support\Reference\FlangeBolting;
use App\Support\Reference\PipeReference;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

final class BoltNutGeometryProfileTest extends TestCase
{
    public function test_bolt_profile_resolves_nominal_cylinder_and_explicit_minimum_length_floor(): void
    {
        $profile = BoltGeometryProfile::resolve('2', 150, $this->bolting(), 'STUD');

        $this->assertSame('RESOLVED', $profile['status']);
        $this->assertSame(BoltGeometryProfile::PROFILE_ID, $profile['profile_id']);
        $this->assertSame([], $profile['ports']);
        $this->assertTrue($profile['profile_parameters']['is_portless']);
        $this->assertSame('NOMINAL_CYLINDER_ENVELOPE', $profile['profile_parameters']['geometry_representation']);
        $this->assertSame(4, $profile['profile_parameters']['bolt_count_per_joint']);
        $this->assertSame('5/8', $profile['profile_parameters']['bolt_diameter_in']);
        $this->assertEqualsWithDelta(15.875, $profile['profile_parameters']['nominal_cylinder_diameter_mm'], 1e-10);
        $this->assertSame(85, $profile['profile_parameters']['nominal_length_mm']);
        $this->assertSame('THREAD_TO_THREAD_LEP', $profile['profile_parameters']['length_measurement_basis']);
        $this->assertFalse($profile['profile_parameters']['length_engineering_verified']);
        $this->assertSame([85.0, 0.0, 0.0], $profile['reference_points']['fastener_end']);
    }

    public function test_portless_bolt_profile_transforms_reference_points_without_fabricating_ports(): void
    {
        $profile = BoltGeometryProfile::resolve('2', 150, $this->bolting(), 'MACHINE');
        $pose = ManualComponentOrientation3D::framedTransform(
            'component:bolt:local:v1',
            'project:model:v1',
            'MM',
            [100, 200, 300],
            0,
            0,
            0,
        );

        $resolved = ComponentPortGeometryTransformer::transform($profile, $pose);

        $this->assertSame('RESOLVED', $resolved['status']);
        $this->assertSame([], $resolved['ports']);
        $this->assertSame([100.0, 200.0, 300.0], $resolved['reference_points']['fastener_start']['point_model']);
        $this->assertSame([170.0, 200.0, 300.0], $resolved['reference_points']['fastener_end']['point_model']);
    }

    public function test_missing_bolt_class_or_reference_never_uses_synthetic_dimensions(): void
    {
        $missingClass = BoltGeometryProfile::resolve('2', null, $this->bolting(), 'STUD');
        $missingReference = BoltGeometryProfile::resolve('2', 150, null, 'STUD');

        $this->assertSame('UNRESOLVED', $missingClass['status']);
        $this->assertSame('MISSING_CLASS', $missingClass['reason']);
        $this->assertNull($missingClass['profile_parameters']['bolt_count_per_joint'] ?? null);
        $this->assertSame('UNRESOLVED', $missingReference['status']);
        $this->assertSame('FLANGE_BOLTING_REFERENCE_NOT_INJECTED', $missingReference['reason']);
    }

    public function test_nut_profile_is_symbolic_and_uses_two_nuts_for_studs_one_for_machine_bolts(): void
    {
        $bolting = $this->bolting();
        $studNuts = NutGeometryProfile::resolve('2', 150, $bolting, 'STUD');
        $machineNuts = NutGeometryProfile::resolve('2', 150, $bolting, 'MACHINE');

        $this->assertSame('RESOLVED', $studNuts['status']);
        $this->assertSame([], $studNuts['ports']);
        $this->assertSame('SYMBOLIC_POINT_ONLY', $studNuts['profile_parameters']['geometry_representation']);
        $this->assertFalse($studNuts['profile_parameters']['solid_geometry_available']);
        $this->assertSame(8, $studNuts['profile_parameters']['nuts_per_joint']);
        $this->assertSame(4, $machineNuts['profile_parameters']['nuts_per_joint']);
        $this->assertSame(15.875, $studNuts['profile_parameters']['nominal_thread_diameter_mm']);
    }

    public function test_nut_profile_requires_explicit_paired_bolt_style_and_marks_unresolved(): void
    {
        $profile = NutGeometryProfile::resolve('2', 150, $this->bolting(), null);

        $this->assertSame('UNRESOLVED', $profile['status']);
        $this->assertSame('BOLT_STYLE_FOR_NUTS_REQUIRED', $profile['reason']);
        $this->assertFalse($profile['profile_parameters']['solid_geometry_available']);
    }

    public function test_component_profiles_read_the_saved_bolting_specification(): void
    {
        $bolt = new Component;
        $bolt->template_code = 'BOLT';
        $bolt->nominal_size = '2';
        $bolt->bolting_specification = [
            'standard_code' => 'B16.47',
            'series' => 'A',
            'pressure_class' => 150,
            'facing' => 'RF',
            'fastener_style' => 'STUD',
        ];

        $profile = BoltGeometryProfile::resolveForComponent($bolt, $this->bolting());

        // NPS 2 is outside B16.47; the chosen series is honored and no B16.5 fallback occurs.
        $this->assertSame('UNRESOLVED', $profile['status']);
        $this->assertSame('SIZE_CLASS_NOT_COVERED', $profile['reason']);
    }

    public function test_pose_service_dispatches_portless_bolt_geometry_profile(): void
    {
        $bolting = $this->bolting();
        $component = new Component;
        $component->template_code = 'BOLT';
        $component->nominal_size = '2';
        $component->bolting_specification = [
            'standard_code' => 'B16.5',
            'pressure_class' => 150,
            'facing' => 'RF',
            'fastener_style' => 'STUD',
        ];
        $component->setRelation('ports', new Collection);

        $service = (new ReflectionClass(ComponentPoseService::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(ComponentPoseService::class, 'flangeBolting'))->setValue($service, $bolting);
        $profile = (new ReflectionMethod(ComponentPoseService::class, 'resolveGeometryProfile'))
            ->invoke($service, $component, []);
        $shapeMatches = (new ReflectionMethod(ComponentPoseService::class, 'profilePortShapeMatches'))
            ->invoke($service, $component);

        $this->assertTrue($shapeMatches);
        $this->assertSame('RESOLVED', $profile['status']);
        $this->assertSame([], $profile['ports']);
        $this->assertSame(4, $profile['profile_parameters']['bolt_count_per_joint']);
    }

    private function bolting(): FlangeBolting
    {
        $referenceDirectory = dirname(__DIR__, 3).'/standards-packs/reference';

        return new FlangeBolting($referenceDirectory, new PipeReference($referenceDirectory));
    }
}
