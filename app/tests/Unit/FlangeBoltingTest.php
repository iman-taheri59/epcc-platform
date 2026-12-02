<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Reference\FlangeBolting;
use App\Support\Reference\PipeReference;
use PHPUnit\Framework\TestCase;

final class FlangeBoltingTest extends TestCase
{
    public function test_b16_5_stud_lookup_returns_verified_per_joint_count_diameter_and_rf_floor(): void
    {
        $result = $this->bolting()->lookup('2', 150);

        $this->assertSame('AVAILABLE', $result['status']);
        $this->assertSame(4, $result['row']['boltCount']);
        $this->assertSame('5/8', $result['row']['boltDiameterIn']);
        $this->assertSame(85, $result['row']['selectedLengthMm']);
        $this->assertSame(2, $result['row']['nutsPerBolt']);
        $this->assertSame('TWO_FLANGES_ONE_BOLT_SET', $result['row']['oneJointMeans']);
        $this->assertFalse($result['row']['lengthIsEngineeringVerified']);
        $this->assertSame('B16.5||150#|2', $result['ratingKey']);
    }

    public function test_machine_bolt_has_one_nut_and_uses_its_own_under_head_length_column(): void
    {
        $result = $this->bolting()->lookup('2', 150, 'B16.5', null, 'RF', 'MACHINE');

        $this->assertSame('AVAILABLE', $result['status']);
        $this->assertSame(70, $result['row']['selectedLengthMm']);
        $this->assertSame('minLengthMachineBoltMm', $result['row']['selectedLengthField']);
        $this->assertSame(1, $result['row']['nutsPerBolt']);
    }

    public function test_deferred_b16_5_rows_follow_the_declared_same_lane_class_pointer(): void
    {
        $result = $this->bolting()->lookup('1/2', 400, 'B16.5');

        $this->assertSame('AVAILABLE', $result['status']);
        $this->assertSame('400#', $result['row']['requestedRating']);
        $this->assertSame('600#', $result['row']['resolvedRating']);
        $this->assertSame('B16.5||600#|1/2', $result['resolvedRatingKey']);
        $this->assertSame(75, $result['row']['selectedLengthMm']);
    }

    public function test_ring_joint_and_tongue_groove_lengths_use_only_their_named_columns(): void
    {
        $rj = $this->bolting()->lookup('2', 150, 'B16.5', null, 'RTJ', 'STUD');
        $tg = $this->bolting()->lookup('1/2', 600, 'B16.5', null, 'TG', 'STUD');

        $this->assertSame('AVAILABLE', $rj['status']);
        $this->assertSame('RJ', $rj['row']['selectedFacing']);
        $this->assertSame(95, $rj['row']['selectedLengthMm']);
        $this->assertSame('AVAILABLE', $tg['status']);
        $this->assertSame('minLengthTongueGrooveMm', $tg['row']['selectedLengthField']);
        $this->assertSame(70, $tg['row']['selectedLengthMm']);
    }

    public function test_b16_47_series_is_required_and_a_b_are_not_interchanged(): void
    {
        $lookup = $this->bolting();
        $missingSeries = $lookup->lookup('30', 150, 'B16.47');
        $seriesA = $lookup->lookup('30', 150, 'B16.47A');
        $seriesB = $lookup->lookup('30', 150, 'B16.47B');

        $this->assertSame('UNAVAILABLE', $missingSeries['status']);
        $this->assertSame('B16_47_SERIES_REQUIRED', $missingSeries['reason']);
        $this->assertSame(28, $seriesA['row']['boltCount']);
        $this->assertSame('1 1/4', $seriesA['row']['boltDiameterIn']);
        $this->assertSame(44, $seriesB['row']['boltCount']);
        $this->assertSame('3/4', $seriesB['row']['boltDiameterIn']);
    }

    public function test_not_offered_is_not_treated_as_an_empty_or_sufficient_row(): void
    {
        $result = $this->bolting()->lookup('38', 400, 'B16.47B');

        $this->assertSame('UNAVAILABLE', $result['status']);
        $this->assertSame('NOT_OFFERED', $result['reason']);
        $this->assertNull($result['row']);
    }

    public function test_machine_bolt_is_not_allowed_for_ring_joint_facing_or_b16_47(): void
    {
        $rj = $this->bolting()->lookup('2', 150, 'B16.5', null, 'RJ', 'MACHINE');
        $largeFlange = $this->bolting()->lookup('30', 150, 'B16.47A', null, 'RF', 'MACHINE');

        $this->assertSame('UNAVAILABLE', $rj['status']);
        $this->assertSame('MACHINE_LENGTH_ONLY_COVERED_FOR_RF', $rj['reason']);
        $this->assertSame('UNAVAILABLE', $largeFlange['status']);
        $this->assertSame('MACHINE_ONLY_AT_B16_5_150_300', $largeFlange['reason']);
    }

    public function test_out_of_pack_pipe_sizes_remain_unavailable_even_when_b16_47_has_rows(): void
    {
        $result = $this->bolting()->lookup('50', 150, 'B16.47A');

        $this->assertSame('UNAVAILABLE', $result['status']);
        $this->assertSame('SIZE_NOT_IN_PIPE_REFERENCE', $result['reason']);
    }

    public function test_inch_fraction_parser_handles_mixed_number_and_rejects_bad_text(): void
    {
        $this->assertEqualsWithDelta(1.125, FlangeBolting::diameterInches('1 1/8'), 1e-12);
        $this->assertEqualsWithDelta(0.625, FlangeBolting::diameterInches('5/8'), 1e-12);
        $this->assertNull(FlangeBolting::diameterInches('5/eight'));
    }

    private function bolting(): FlangeBolting
    {
        $referenceDirectory = dirname(__DIR__, 3).'/standards-packs/reference';

        return new FlangeBolting($referenceDirectory, new PipeReference($referenceDirectory));
    }
}
