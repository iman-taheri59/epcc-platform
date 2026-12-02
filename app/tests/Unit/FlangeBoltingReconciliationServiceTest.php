<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FlangeBoltingReconciliationService;
use App\Support\Reference\FlangeBolting;
use App\Support\Reference\PipeReference;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class FlangeBoltingReconciliationServiceTest extends TestCase
{
    public function test_stud_takeoff_must_clear_floor_and_aggregate_allowance_for_bolts_and_nuts(): void
    {
        $result = $this->reconciler()->reconcile(
            nps: '2',
            pressureClass: 150,
            jointCount: 3,
            orderedBoltQuantity: 14,
            orderedNutQuantity: 27,
            allowancePercent: 10.0,
            fastenerStyle: 'STUD',
            orderedBoltDiameterIn: '5/8',
            orderedBoltLengthMm: 85.0,
        );

        $this->assertSame('ADEQUATE_WITH_ALLOWANCE', $result['status']);
        $this->assertTrue($result['reconciliation_complete']);
        $this->assertTrue($result['quantity_adequate_with_allowance']);
        $this->assertSame(12, $result['assessment']['bolts']['floor']);
        $this->assertSame(14, $result['assessment']['bolts']['required_with_allowance']);
        $this->assertSame(24, $result['assessment']['nuts']['floor']);
        $this->assertSame(27, $result['assessment']['nuts']['required_with_allowance']);
        $this->assertSame('ASME B16.5-2025 Table 7', $result['floor']['source_row']);
        $this->assertTrue($result['floor']['source_row_verified']);
        $this->assertSame('MATCH', $result['assessment']['diameter']['status']);
        $this->assertSame('AT_OR_ABOVE_UNVERIFIED_FLOOR', $result['assessment']['length']['status']);
        $this->assertContains('BOLT_LENGTH_FLOOR_IS_NOT_ENGINEERING_APPROVAL', $result['findings']);
    }

    public function test_shortage_below_standard_floor_is_distinct_from_allowance_shortfall(): void
    {
        $belowFloor = $this->reconciler()->reconcile('2', 150, 3, 11, 23);
        $belowAllowance = $this->reconciler()->reconcile('2', 150, 3, 13, 26, 10.0);

        $this->assertSame('BELOW_REFERENCE_FLOOR', $belowFloor['status']);
        $this->assertContains('ORDERED_BOLTS_BELOW_REFERENCE_FLOOR', $belowFloor['findings']);
        $this->assertContains('ORDERED_NUTS_BELOW_REFERENCE_FLOOR', $belowFloor['findings']);
        $this->assertSame('ALLOWANCE_NOT_MET', $belowAllowance['status']);
        $this->assertContains('ORDERED_BOLT_ALLOWANCE_NOT_MET', $belowAllowance['findings']);
        $this->assertContains('ORDERED_NUT_ALLOWANCE_NOT_MET', $belowAllowance['findings']);
    }

    public function test_machine_bolt_reconciliation_uses_one_nut_per_bolt(): void
    {
        $result = $this->reconciler()->reconcile(
            nps: '2',
            pressureClass: 150,
            jointCount: 2,
            orderedBoltQuantity: 8,
            orderedNutQuantity: 8,
            fastenerStyle: 'MACHINE',
            orderedBoltDiameterIn: '5/8',
            orderedBoltLengthMm: 70.0,
        );

        $this->assertSame('ADEQUATE_WITH_ALLOWANCE', $result['status']);
        $this->assertSame(1, $result['floor']['nuts_per_bolt']);
        $this->assertSame(8, $result['floor']['nuts_per_joint'] * $result['joint_count']);
    }

    public function test_unverified_length_shortfall_requires_review_not_an_engineering_rejection(): void
    {
        $result = $this->reconciler()->reconcile(
            nps: '2',
            pressureClass: 150,
            jointCount: 1,
            orderedBoltQuantity: 4,
            orderedNutQuantity: 8,
            orderedBoltLengthMm: 84.0,
        );

        $this->assertSame('REVIEW_REQUIRED', $result['status']);
        $this->assertTrue($result['quantity_adequate_with_allowance']);
        $this->assertSame('BELOW_UNVERIFIED_FLOOR', $result['assessment']['length']['status']);
        $this->assertContains('ORDERED_BOLT_LENGTH_BELOW_UNVERIFIED_REFERENCE_FLOOR', $result['findings']);
        $this->assertFalse($result['assessment']['length']['length_is_engineering_verified']);
    }

    public function test_diameter_mismatch_is_reported_separately_from_quantity_adequacy(): void
    {
        $result = $this->reconciler()->reconcile(
            nps: '2',
            pressureClass: 150,
            jointCount: 1,
            orderedBoltQuantity: 4,
            orderedNutQuantity: 8,
            orderedBoltDiameterIn: '1/2',
        );

        $this->assertSame('REVIEW_REQUIRED', $result['status']);
        $this->assertTrue($result['quantity_adequate_with_allowance']);
        $this->assertSame('MISMATCH', $result['assessment']['diameter']['status']);
        $this->assertContains('ORDERED_BOLT_DIAMETER_MISMATCH', $result['findings']);
    }

    public function test_missing_takeoff_is_incomplete_and_missing_reference_is_not_a_zero_floor(): void
    {
        $missingTakeoff = $this->reconciler()->reconcile('2', 150, 1, null, 8);
        $missingSeries = $this->reconciler()->reconcile('30', 150, 1, 100, 200, standard: 'B16.47');

        $this->assertSame('INCOMPLETE', $missingTakeoff['status']);
        $this->assertFalse($missingTakeoff['reconciliation_complete']);
        $this->assertContains('BOLT_TAKEOFF_QUANTITY_MISSING', $missingTakeoff['findings']);
        $this->assertSame('UNAVAILABLE', $missingSeries['status']);
        $this->assertNull($missingSeries['floor']);
        $this->assertContains('B16_47_SERIES_REQUIRED', $missingSeries['findings']);
    }

    public function test_invalid_joint_count_allowance_and_quantities_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->reconciler()->reconcile('2', 150, 0, 4, 8);
    }

    private function reconciler(): FlangeBoltingReconciliationService
    {
        $referenceDirectory = dirname(__DIR__, 3).'/standards-packs/reference';
        $reference = new FlangeBolting($referenceDirectory, new PipeReference($referenceDirectory));

        return new FlangeBoltingReconciliationService($reference);
    }
}
