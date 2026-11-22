<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FittingDimensions;
use InvalidArgumentException;

/**
 * Source-backed local port geometry for ASME B16.9 tees.
 *
 * Straight (equal) tees use Table 6.1-7 with a single NPS (C and M from the
 * same run size, equal for most sizes). Reducing outlet tees use Table 6.1-8
 * with a run/outlet pair: C from the run, M from the outlet (pair row).
 *
 * The local origin is the centre of run port 1. Local +X points along the run
 * toward port 2; local +Y points toward the branch port.
 *
 * Ports: seq1 RUN at [0,0,0] outward -X, seq2 RUN at [2*C,0,0] outward +X,
 * seq3 BRANCH at [C,M,0] outward +Y. The anchor is port 1. Roll therefore
 * clocks the branch around the run axis.
 */
final class ButtWeldTeeGeometryProfile
{
    public const STRAIGHT_PROFILE_ID = 'ASME_B16_9_BW_TEE_STRAIGHT_THREE_PORTS_V1';
    public const REDUCING_PROFILE_ID = 'ASME_B16_9_BW_TEE_REDUCING_THREE_PORTS_V1';

    // Back-compat: original constant name points to straight.
    public const PROFILE_ID = self::STRAIGHT_PROFILE_ID;

    public const PROFILE_REVISION = '1';

    public const SUPPORTED_QUALIFIER_STRAIGHT = 'STRAIGHT';
    public const SUPPORTED_QUALIFIER_REDUCING = 'REDUCING';
    public const SUPPORTED_QUALIFIER = self::SUPPORTED_QUALIFIER_STRAIGHT;

    /**
     * Resolve one tee instance from the pinned B16.9 dimension reference.
     * For straight (equal) tees, pass only $runNps. For reducing, pass both
     * run and branch (outlet) NPS. When branch is null or equal to run, the
     * straight Table 6.1-7 row is used; otherwise the reducing Table 6.1-8
     * pair row is used. Missing or unsupported inputs remain explicitly
     * unresolved.
     *
     * @return array<string, mixed>
     */
    public static function resolve(
        ?string $runNps,
        FittingDimensions $dimensions,
        ?string $branchNps = null,
    ): array {
        $runNps = $runNps === null || trim($runNps) === '' ? null : trim($runNps);
        $branchNps = $branchNps === null || trim($branchNps) === '' ? null : trim($branchNps);

        // If branch equals run, treat as straight (equal).
        $isReducing = $branchNps !== null && $runNps !== null && trim($branchNps) !== '' && $branchNps !== $runNps;
        // Also handle case where branch is provided as same as run explicitly.
        if ($branchNps !== null && $runNps !== null && $branchNps === $runNps) {
            $branchNps = null;
            $isReducing = false;
        }

        $profileId = $isReducing ? self::REDUCING_PROFILE_ID : self::STRAIGHT_PROFILE_ID;
        $qualifier = $isReducing ? self::SUPPORTED_QUALIFIER_REDUCING : self::SUPPORTED_QUALIFIER_STRAIGHT;

        $profile = [
            'profile_id' => $profileId,
            'profile_revision' => self::PROFILE_REVISION,
            'coordinate_unit' => 'MM',
            'anchor_local_mm' => [0.0, 0.0, 0.0],
            'primary_axis_local' => [1.0, 0.0, 0.0],
            'clocking_datum_local' => [0.0, 1.0, 0.0],
            'roll_affects_port_geometry' => true,
            'profile_parameters' => [
                'geometry_contract' => $isReducing
                    ? 'B16_9_BW_TEE_REDUCING_RUN_AND_BRANCH_CENTRE_TO_END_V1'
                    : 'B16_9_BW_TEE_STRAIGHT_RUN_AND_BRANCH_CENTRE_TO_END_V1',
                'fitting_qualifier' => $qualifier,
                'anchor_port_seq' => 1,
                'run_port_sequences' => [1, 2],
                'branch_port_seq' => 3,
                'bend_plane_local' => 'LOCAL_XY',
                'reference_source' => $dimensions->source(),
            ],
        ];

        if ($runNps === null) {
            return self::unresolved($profile, 'MISSING_NPS');
        }

        if ($isReducing) {
            // Reducing outlet tee: need pair lookup.
            if ($branchNps === null) {
                return self::unresolved($profile, 'MISSING_BRANCH_NPS');
            }
            $lookup = $dimensions->lookup('TEE', 'REDUCING', $runNps, null, $branchNps);
        } else {
            // Straight/equal tee: single NPS
            $lookup = $dimensions->lookup('TEE', 'STRAIGHT', $runNps);
        }

        if (($lookup['status'] ?? null) !== 'AVAILABLE' || ! is_array($lookup['row'] ?? null)) {
            return self::unresolved($profile, (string) ($lookup['reason'] ?? 'REFERENCE_DATA_NOT_LOADED'));
        }

        $row = $lookup['row'];
        $cMm = $row['mm'] ?? null;
        $mMm = $row['branchCentreToEndMm'] ?? null;

        if ((! is_int($cMm) && ! is_float($cMm)) || ! is_finite((float) $cMm) || (float) $cMm <= 0.0) {
            throw new InvalidArgumentException('The B16.9 tee run centre-to-end reference value must be finite and positive.');
        }
        if ((! is_int($mMm) && ! is_float($mMm)) || ! is_finite((float) $mMm) || (float) $mMm <= 0.0) {
            throw new InvalidArgumentException('The B16.9 tee branch centre-to-end reference value must be finite and positive.');
        }
        $expectedTable = $isReducing ? 'Table 6.1-8' : 'Table 6.1-7';
        if (($row['dimension'] ?? null) !== 'CENTRE_TO_END'
            || ($row['symbol'] ?? null) !== 'C'
            || ($row['branchSymbol'] ?? null) !== 'M'
            || ($row['sourceTable'] ?? null) !== $expectedTable) {
            throw new InvalidArgumentException('The B16.9 tee geometry profile requires '. $expectedTable .' C/M row.');
        }

        $c = (float) $cMm;
        $m = (float) $mMm;

        $profile['profile_parameters'] += [
            'nps' => $row['nps'],
            'run_nps' => $row['nps'],
            'branch_nps' => $isReducing ? ($row['branchNps'] ?? $branchNps) : $row['nps'],
            'run_centre_to_end_mm' => $c,
            'branch_centre_to_end_mm' => $m,
            'dimension' => $row['dimension'],
            'dimension_symbol_run' => $row['symbol'],
            'dimension_symbol_branch' => $row['branchSymbol'],
            'source_table' => $row['sourceTable'],
            'standard_code' => $lookup['source']['standard']['code'] ?? 'B16.9',
            'standard_edition_year' => $lookup['source']['standard']['editionYear'] ?? null,
            'reference_row' => $row,
        ];

        return $profile + [
            'status' => 'RESOLVED',
            'ports' => [
                [
                    'seq' => 1,
                    'role' => 'RUN',
                    'point_local_mm' => [0.0, 0.0, 0.0],
                    'outward_direction_local' => [-1.0, 0.0, 0.0],
                ],
                [
                    'seq' => 2,
                    'role' => 'RUN',
                    'point_local_mm' => [$c * 2.0, 0.0, 0.0],
                    'outward_direction_local' => [1.0, 0.0, 0.0],
                ],
                [
                    'seq' => 3,
                    'role' => 'BRANCH',
                    'point_local_mm' => [$c, $m, 0.0],
                    'outward_direction_local' => [0.0, 1.0, 0.0],
                ],
            ],
        ];
    }

    /** @param array<string, mixed> $profile @return array<string, mixed> */
    private static function unresolved(array $profile, string $reason): array
    {
        return $profile + [
            'status' => 'UNRESOLVED',
            'reason' => $reason,
            'ports' => [],
        ];
    }
}
