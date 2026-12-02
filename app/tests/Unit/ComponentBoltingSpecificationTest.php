<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ComponentService;
use Illuminate\Validation\ValidationException;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

final class ComponentBoltingSpecificationTest extends TestCase
{
    public function test_component_spec_preserves_b16_47_series_and_separates_from_fitting_fields(): void
    {
        $spec = $this->resolve([
            'code' => 'BOLT',
            'ports' => [],
        ], [
            'nominal_size' => '30',
            'standard_code' => 'B16.47A',
            'pressure_class' => 150,
            'fitting_qualifier' => 'STUD',
        ]);

        $this->assertSame([
            'standard_code' => 'B16.47',
            'series' => 'A',
            'pressure_class' => 150,
            'facing' => 'RF',
            'fastener_style' => 'STUD',
        ], $spec);
    }

    public function test_b16_47_without_a_or_b_series_is_rejected_instead_of_guessed(): void
    {
        $this->expectException(ValidationException::class);
        $this->resolve(['code' => 'BOLT', 'ports' => []], [
            'nominal_size' => '30',
            'standard_code' => 'B16.47',
            'pressure_class' => 150,
        ]);
    }

    public function test_standard_and_series_aliases_normalize_without_losing_whitespace_or_hyphen_semantics(): void
    {
        $spec = $this->resolve(['code' => 'BOLT', 'ports' => []], [
            'nominal_size' => '30',
            'standard_code' => 'B16 .47',
            'standard_series' => 'Series A',
            'pressure_class' => 150,
        ]);

        $this->assertSame('B16.47', $spec['standard_code']);
        $this->assertSame('A', $spec['series']);
    }

    public function test_machine_bolts_reject_non_b16_5_class_or_non_rf_facing(): void
    {
        $this->expectException(ValidationException::class);
        $this->resolve(['code' => 'BOLT', 'ports' => []], [
            'nominal_size' => '2',
            'standard_code' => 'B16.5',
            'pressure_class' => 600,
            'fastener_style' => 'MACHINE',
        ]);
    }

    public function test_nut_spec_records_paired_fastener_style_without_a_nut_qualifier(): void
    {
        $spec = $this->resolve(['code' => 'NUT', 'ports' => []], [
            'nominal_size' => '2',
            'standard_code' => 'B16.5',
            'pressure_class' => 150,
            'bolt_style_for_nuts' => 'MACHINE',
            'fastener_facing' => 'RF',
        ]);

        $this->assertSame('MACHINE', $spec['fastener_style']);
        $this->assertSame(150, $spec['pressure_class']);
    }

    /** @param array<string,mixed> $template @param array<string,mixed> $attributes */
    private function resolve(array $template, array $attributes): ?array
    {
        $service = (new ReflectionClass(ComponentService::class))->newInstanceWithoutConstructor();
        $method = new ReflectionMethod(ComponentService::class, 'resolveBoltingSpecification');

        return $method->invoke($service, $template, $attributes);
    }
}
