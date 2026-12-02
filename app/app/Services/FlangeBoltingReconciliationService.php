<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FlangeBolting;
use InvalidArgumentException;

/**
 * Compare an explicitly stated joint count and ordered fastener take-off with
 * the B16.5/B16.47 per-joint floor. This is quantity reconciliation only: it
 * does not generate an MTO, infer joints from flange count, or approve length.
 */
final class FlangeBoltingReconciliationService
{
    public function __construct(private readonly FlangeBolting $bolting) {}

    /**
     * @return array<string,mixed>
     *
     * @throws InvalidArgumentException for malformed quantities or allowance
     */
    public function reconcile(
        string $nps,
        int $pressureClass,
        int $jointCount,
        ?int $orderedBoltQuantity,
        ?int $orderedNutQuantity,
        float $allowancePercent = 0.0,
        ?string $standard = null,
        ?string $series = null,
        ?string $facing = 'RF',
        ?string $fastenerStyle = 'STUD',
        ?string $orderedBoltDiameterIn = null,
        ?float $orderedBoltLengthMm = null,
    ): array {
        if ($jointCount < 1) {
            throw new InvalidArgumentException('jointCount must be explicitly stated and at least one.');
        }
        if (! is_finite($allowancePercent) || $allowancePercent < 0.0) {
            throw new InvalidArgumentException('allowancePercent must be a finite, non-negative percentage.');
        }
        if (($orderedBoltQuantity !== null && $orderedBoltQuantity < 0)
            || ($orderedNutQuantity !== null && $orderedNutQuantity < 0)) {
            throw new InvalidArgumentException('Ordered bolt and nut quantities cannot be negative.');
        }
        if ($orderedBoltLengthMm !== null && (! is_finite($orderedBoltLengthMm) || $orderedBoltLengthMm <= 0.0)) {
            throw new InvalidArgumentException('orderedBoltLengthMm must be a finite positive value when supplied.');
        }

        $lookup = $this->bolting->lookup($nps, $pressureClass, $standard, $series, $facing, $fastenerStyle);
        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return [
                'status' => 'UNAVAILABLE',
                'reconciliation_complete' => false,
                'quantity_adequate_with_allowance' => false,
                'joint_count' => $jointCount,
                'floor' => null,
                'allowance' => ['percent' => $allowancePercent, 'rounding' => 'CEIL_ON_AGGREGATE'],
                'takeoff' => [
                    'ordered_bolts' => $orderedBoltQuantity,
                    'ordered_nuts' => $orderedNutQuantity,
                ],
                'findings' => ['BOLTING_REFERENCE_UNAVAILABLE', (string) ($lookup['reason'] ?? 'UNKNOWN')],
                'reference' => $lookup['source'],
                'rating_key' => $lookup['ratingKey'] ?? null,
            ];
        }

        $row = $lookup['row'];
        $boltsPerJoint = (int) $row['boltCount'];
        $nutsPerBolt = (int) $row['nutsPerBolt'];
        $nutsPerJoint = $boltsPerJoint * $nutsPerBolt;
        $floorBolts = self::multiplyCount($boltsPerJoint, $jointCount);
        $floorNuts = self::multiplyCount($nutsPerJoint, $jointCount);
        $requiredBolts = self::withAllowance($floorBolts, $allowancePercent);
        $requiredNuts = self::withAllowance($floorNuts, $allowancePercent);

        $boltAssessment = self::assessQuantity($orderedBoltQuantity, $floorBolts, $requiredBolts);
        $nutAssessment = self::assessQuantity($orderedNutQuantity, $floorNuts, $requiredNuts);
        $findings = [];
        if ($boltAssessment['status'] === 'NOT_PROVIDED') {
            $findings[] = 'BOLT_TAKEOFF_QUANTITY_MISSING';
        } elseif ($boltAssessment['status'] === 'BELOW_FLOOR') {
            $findings[] = 'ORDERED_BOLTS_BELOW_REFERENCE_FLOOR';
        } elseif ($boltAssessment['status'] === 'ALLOWANCE_NOT_MET') {
            $findings[] = 'ORDERED_BOLT_ALLOWANCE_NOT_MET';
        }
        if ($nutAssessment['status'] === 'NOT_PROVIDED') {
            $findings[] = 'NUT_TAKEOFF_QUANTITY_MISSING';
        } elseif ($nutAssessment['status'] === 'BELOW_FLOOR') {
            $findings[] = 'ORDERED_NUTS_BELOW_REFERENCE_FLOOR';
        } elseif ($nutAssessment['status'] === 'ALLOWANCE_NOT_MET') {
            $findings[] = 'ORDERED_NUT_ALLOWANCE_NOT_MET';
        }

        $diameterAssessment = self::assessDiameter(
            $orderedBoltDiameterIn,
            (string) $row['boltDiameterIn'],
        );
        if ($diameterAssessment['status'] === 'NOT_PROVIDED') {
            $findings[] = 'BOLT_DIAMETER_NOT_ASSESSED';
        } elseif ($diameterAssessment['status'] === 'UNPARSEABLE') {
            $findings[] = 'ORDERED_BOLT_DIAMETER_UNPARSEABLE';
        } elseif ($diameterAssessment['status'] === 'MISMATCH') {
            $findings[] = 'ORDERED_BOLT_DIAMETER_MISMATCH';
        }

        $lengthAssessment = self::assessLength($orderedBoltLengthMm, (int) $row['selectedLengthMm']);
        if ($lengthAssessment['status'] === 'NOT_PROVIDED') {
            $findings[] = 'BOLT_LENGTH_NOT_ASSESSED';
        } elseif ($lengthAssessment['status'] === 'BELOW_UNVERIFIED_FLOOR') {
            $findings[] = 'ORDERED_BOLT_LENGTH_BELOW_UNVERIFIED_REFERENCE_FLOOR';
        }
        // The pack expressly states that these lengths are unverified screening floors.
        $findings[] = 'BOLT_LENGTH_FLOOR_IS_NOT_ENGINEERING_APPROVAL';

        $complete = $orderedBoltQuantity !== null && $orderedNutQuantity !== null;
        $quantityAdequate = $complete
            && $boltAssessment['status'] === 'ADEQUATE'
            && $nutAssessment['status'] === 'ADEQUATE';
        $hasFloorShortfall = in_array('BELOW_FLOOR', [$boltAssessment['status'], $nutAssessment['status']], true);
        $hasAllowanceShortfall = in_array('ALLOWANCE_NOT_MET', [$boltAssessment['status'], $nutAssessment['status']], true);
        $hasSpecificationReview = in_array($diameterAssessment['status'], ['UNPARSEABLE', 'MISMATCH'], true)
            || $lengthAssessment['status'] === 'BELOW_UNVERIFIED_FLOOR';

        $status = match (true) {
            ! $complete => 'INCOMPLETE',
            $hasFloorShortfall => 'BELOW_REFERENCE_FLOOR',
            $hasAllowanceShortfall => 'ALLOWANCE_NOT_MET',
            $hasSpecificationReview => 'REVIEW_REQUIRED',
            default => 'ADEQUATE_WITH_ALLOWANCE',
        };

        return [
            'status' => $status,
            'reconciliation_complete' => $complete,
            'quantity_adequate_with_allowance' => $quantityAdequate,
            'joint_count' => $jointCount,
            'scope_basis' => 'CALLER_STATED_JOINTS; ONE_JOINT_EQUALS_TWO_FLANGES_AND_ONE_BOLT_SET',
            'floor' => [
                'standard' => $row['standard'],
                'series' => $row['series'],
                'requested_class' => $pressureClass,
                'resolved_class' => (int) rtrim((string) $row['resolvedRating'], '#'),
                'nps' => $row['nps'],
                'facing' => $row['selectedFacing'],
                'fastener_style' => $row['fastenerStyle'],
                'bolts_per_joint' => $boltsPerJoint,
                'nuts_per_bolt' => $nutsPerBolt,
                'nuts_per_joint' => $nutsPerJoint,
                'bolt_diameter_in' => (string) $row['boltDiameterIn'],
                'minimum_bolt_length_mm' => (int) $row['selectedLengthMm'],
                'length_measurement_basis' => $row['fastenerStyle'] === 'STUD' ? 'THREAD_TO_THREAD_LEP' : 'UNDER_HEAD',
                'length_is_engineering_verified' => false,
                'source_row' => $row['source'] ?? null,
                'source_read_on' => $row['readOn'] ?? null,
                'source_row_verified' => (bool) ($row['verified'] ?? false),
            ],
            'allowance' => [
                'percent' => $allowancePercent,
                'rounding' => 'CEIL_ON_AGGREGATE',
                'required_bolts' => $requiredBolts,
                'required_nuts' => $requiredNuts,
            ],
            'takeoff' => [
                'ordered_bolts' => $orderedBoltQuantity,
                'ordered_nuts' => $orderedNutQuantity,
                'ordered_bolt_diameter_in' => $orderedBoltDiameterIn,
                'ordered_bolt_length_mm' => $orderedBoltLengthMm,
            ],
            'assessment' => [
                'bolts' => $boltAssessment,
                'nuts' => $nutAssessment,
                'diameter' => $diameterAssessment,
                'length' => $lengthAssessment,
            ],
            'findings' => array_values(array_unique($findings)),
            'reference' => $lookup['source'],
            'rating_key' => $lookup['ratingKey'],
            'resolved_rating_key' => $lookup['resolvedRatingKey'],
        ];
    }

    private static function multiplyCount(int $perJoint, int $joints): int
    {
        if ($perJoint !== 0 && $joints > intdiv(PHP_INT_MAX, $perJoint)) {
            throw new InvalidArgumentException('Joint count overflows the supported whole-piece quantity range.');
        }

        return $perJoint * $joints;
    }

    private static function withAllowance(int $floor, float $percent): int
    {
        $required = ceil($floor * (1.0 + ($percent / 100.0)));
        if (! is_finite($required) || $required > PHP_INT_MAX) {
            throw new InvalidArgumentException('Allowance produces an unsupported whole-piece quantity.');
        }

        return (int) $required;
    }

    /** @return array{status:string,ordered:?int,floor:int,required_with_allowance:int,above_floor:?int,above_allowance:?int} */
    private static function assessQuantity(?int $ordered, int $floor, int $required): array
    {
        if ($ordered === null) {
            return [
                'status' => 'NOT_PROVIDED',
                'ordered' => null,
                'floor' => $floor,
                'required_with_allowance' => $required,
                'above_floor' => null,
                'above_allowance' => null,
            ];
        }
        $status = $ordered < $floor ? 'BELOW_FLOOR' : ($ordered < $required ? 'ALLOWANCE_NOT_MET' : 'ADEQUATE');

        return [
            'status' => $status,
            'ordered' => $ordered,
            'floor' => $floor,
            'required_with_allowance' => $required,
            'above_floor' => $ordered - $floor,
            'above_allowance' => $ordered - $required,
        ];
    }

    /** @return array{status:string,ordered_in:?string,reference_in:string,ordered_decimal_in:?float,reference_decimal_in:?float} */
    private static function assessDiameter(?string $ordered, string $reference): array
    {
        $referenceIn = FlangeBolting::diameterInches($reference);
        if ($ordered === null || trim($ordered) === '') {
            return [
                'status' => 'NOT_PROVIDED',
                'ordered_in' => $ordered,
                'reference_in' => $reference,
                'ordered_decimal_in' => null,
                'reference_decimal_in' => $referenceIn,
            ];
        }
        $orderedIn = FlangeBolting::diameterInches($ordered);
        if ($orderedIn === null || $referenceIn === null) {
            return [
                'status' => 'UNPARSEABLE',
                'ordered_in' => $ordered,
                'reference_in' => $reference,
                'ordered_decimal_in' => $orderedIn,
                'reference_decimal_in' => $referenceIn,
            ];
        }
        $status = abs($orderedIn - $referenceIn) <= 1e-8 ? 'MATCH' : 'MISMATCH';

        return [
            'status' => $status,
            'ordered_in' => $ordered,
            'reference_in' => $reference,
            'ordered_decimal_in' => $orderedIn,
            'reference_decimal_in' => $referenceIn,
        ];
    }

    /** @return array{status:string,ordered_mm:?float,reference_floor_mm:int,length_is_engineering_verified:false} */
    private static function assessLength(?float $ordered, int $floor): array
    {
        if ($ordered === null) {
            return [
                'status' => 'NOT_PROVIDED',
                'ordered_mm' => null,
                'reference_floor_mm' => $floor,
                'length_is_engineering_verified' => false,
            ];
        }

        return [
            'status' => $ordered < $floor ? 'BELOW_UNVERIFIED_FLOOR' : 'AT_OR_ABOVE_UNVERIFIED_FLOOR',
            'ordered_mm' => $ordered,
            'reference_floor_mm' => $floor,
            'length_is_engineering_verified' => false,
        ];
    }
}
