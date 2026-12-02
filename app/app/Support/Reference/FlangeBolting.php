<?php

declare(strict_types=1);

namespace App\Support\Reference;

use RuntimeException;

/**
 * Read-only lookup for ASME B16.5 / B16.47 flange bolting (per joint).
 *
 * Pack: flange-bolting.ref.json v2.1.0. One row represents ONE joint: two flanges,
 * one bolt set. The pack is a floor for reconciliation, not an MTO generator.
 * B16.5 Classes 150/300 carry RF stud, RJ stud and machine-RF lengths; Classes
 * 400+ carry RF, tongue-and-groove and RJ stud lengths. Machine bolts exist only
 * at B16.5 150/300. B16.47 Series A/B are distinct dimensional lanes; series is
 * mandatory and is never guessed.
 *
 * Stud length is LEP (first-to-last thread, excluding chamfers); machine length
 * is measured under-head. Both length columns are screening floors only and are
 * explicitly NOT engineering-verified for a project gasket/facing stack-up.
 */
final class FlangeBolting
{
    private const REF_ID = 'flange-bolting';

    private const EXPECTED_RATING_ENTRIES = 18;

    private const EXPECTED_ROWS = 334;

    /** @var array<string,mixed>|null */
    private ?array $pack = null;

    /** @var array<string,array<string,mixed>> standard|series|rating|nps => raw row */
    private array $rawByKey = [];

    public function __construct(
        private readonly string $refDir,
        private readonly PipeReference $pipe,
    ) {}

    /**
     * Lookup bolting for one explicitly identified joint.
     *
     * If standard and series are omitted, B16.5 is used only when the pipe-size
     * reference identifies NPS <= 24. For NPS 26+, B16.47 Series A or B MUST be
     * specified; both series are never silently interchanged.
     *
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>,ratingKey:?string,resolvedRatingKey:?string}
     */
    public function lookup(
        ?string $nps,
        ?int $class,
        ?string $standard = null,
        ?string $series = null,
        ?string $facing = 'RF',
        ?string $fastener = 'STUD',
    ): array {
        $this->load();

        $fastener = $fastener === null || trim($fastener) === '' ? 'STUD' : strtoupper(trim($fastener));
        if (! in_array($fastener, ['STUD', 'MACHINE'], true)) {
            return $this->unavailable('FASTENER_NOT_COVERED');
        }

        $facing = $facing === null || trim($facing) === '' ? 'RF' : strtoupper(trim($facing));
        if ($facing === 'RTJ') {
            $facing = 'RJ';
        }
        if (! in_array($facing, ['RF', 'RJ', 'MFM', 'TG'], true)) {
            return $this->unavailable('FACING_NOT_COVERED');
        }

        if ($nps === null || trim($nps) === '') {
            return $this->unavailable('MISSING_NPS');
        }
        $size = $this->pipe->resolveLabel($nps);
        if ($size === null) {
            // Includes B16.47 NPS 50-60 until pipe-sizes itself reaches those sizes.
            return $this->unavailable('SIZE_NOT_IN_PIPE_REFERENCE');
        }
        if ($class === null || ! in_array($class, [75, 150, 300, 400, 600, 900, 1500, 2500], true)) {
            return $this->unavailable('CLASS_INVALID');
        }

        $lane = $this->resolveLane($standard, $series, $size->npsDecimal);
        if (($lane['status'] ?? null) !== 'AVAILABLE') {
            return $this->unavailable((string) ($lane['reason'] ?? 'STANDARD_NOT_COVERED'));
        }
        $std = $lane['standard'];
        $ser = $lane['series'];
        $rating = $class.'#';
        $requestedKey = $this->laneKey($std, $ser, $rating, $size->nps);
        $raw = $this->rawByKey[$requestedKey] ?? null;
        if ($raw === null) {
            return $this->unavailable('SIZE_CLASS_NOT_COVERED', $requestedKey);
        }
        if (! empty($raw['notOffered'])) {
            return $this->unavailable('NOT_OFFERED', $requestedKey);
        }

        $resolvedRating = $rating;
        $resolvedKey = $requestedKey;
        if (isset($raw['deferredToClass'])) {
            $resolvedRating = (string) $raw['deferredToClass'].'#';
            $resolvedKey = $this->laneKey($std, $ser, $resolvedRating, $size->nps);
            $deferred = $this->rawByKey[$resolvedKey] ?? null;
            if ($deferred === null || ! empty($deferred['notOffered']) || isset($deferred['deferredToClass'])) {
                return $this->unavailable('DEFERRED_TARGET_NOT_AVAILABLE', $requestedKey, $resolvedKey);
            }
            $raw = $deferred;
        }

        if (($raw['verified'] ?? false) !== true) {
            return $this->unavailable('REFERENCE_ROW_NOT_VERIFIED', $requestedKey, $resolvedKey);
        }

        if ($fastener === 'MACHINE') {
            if ($std !== 'B16.5' || ! in_array($resolvedRating, ['150#', '300#'], true)) {
                return $this->unavailable('MACHINE_ONLY_AT_B16_5_150_300', $requestedKey, $resolvedKey);
            }
            if ($facing !== 'RF') {
                return $this->unavailable('MACHINE_LENGTH_ONLY_COVERED_FOR_RF', $requestedKey, $resolvedKey);
            }
            if (! isset($raw['minLengthMachineBoltMm'])) {
                return $this->unavailable('MACHINE_LENGTH_ABSENT', $requestedKey, $resolvedKey);
            }
        }

        $length = $this->selectLength($raw, $facing, $fastener);
        if ($length === null) {
            return $this->unavailable('LENGTH_NOT_AVAILABLE_FOR_FACING', $requestedKey, $resolvedKey);
        }

        $row = $raw;
        $row['nps'] = $size->nps;
        $row['standard'] = $std;
        $row['series'] = $ser;
        $row['requestedRating'] = $rating;
        $row['resolvedRating'] = $resolvedRating;
        $row['requestedClass'] = $class;
        $row['fastenerStyle'] = $fastener;
        $row['selectedFacing'] = $facing;
        $row['selectedLengthField'] = $length['field'];
        $row['selectedLengthMm'] = $length['mm'];
        $row['nutsPerBolt'] = $fastener === 'STUD' ? 2 : 1;
        $row['oneJointMeans'] = 'TWO_FLANGES_ONE_BOLT_SET';
        $row['lengthIsEngineeringVerified'] = false;
        $row['lengthUse'] = 'UNVERIFIED_MINIMUM_SCREENING_FLOOR_ONLY';

        return [
            'status' => 'AVAILABLE',
            'reason' => null,
            'row' => $row,
            'source' => $this->source(),
            'ratingKey' => $requestedKey,
            'resolvedRatingKey' => $resolvedKey,
        ];
    }

    /** Convenience spelling that makes the one-joint basis explicit at call sites. */
    public function lookupForJoint(
        ?string $nps,
        ?int $class,
        ?string $standard = null,
        ?string $series = null,
        ?string $facing = 'RF',
        ?string $fastener = 'STUD',
    ): array {
        return $this->lookup($nps, $class, $standard, $series, $facing, $fastener);
    }

    /** Parse standard inch notation such as "1 1/8" or "5/8" without guessing. */
    public static function diameterInches(?string $text): ?float
    {
        if ($text === null || trim($text) === '') {
            return null;
        }
        $total = 0.0;
        $parts = preg_split('/\s+/', trim($text));
        if ($parts === false || $parts === []) {
            return null;
        }
        foreach ($parts as $part) {
            if (preg_match('/^(\d+)\/(\d+)$/D', $part, $m) === 1) {
                $denominator = (int) $m[2];
                if ($denominator === 0) {
                    return null;
                }
                $total += (int) $m[1] / $denominator;

                continue;
            }
            if (preg_match('/^\d+(?:\.\d+)?$/D', $part) !== 1) {
                return null;
            }
            $total += (float) $part;
        }

        return is_finite($total) && $total > 0 ? $total : null;
    }

    /** @return array<string,mixed> */
    public function source(): array
    {
        $this->load();

        return array_intersect_key(
            $this->pack,
            array_flip(['refId', 'version', 'source', 'note', 'units', 'conventions', 'coverage', 'sizesBeyondPipeSizesPack']),
        );
    }

    /** @return list<array<string,mixed>> */
    public function allRatings(): array
    {
        $this->load();

        return $this->pack['ratings'];
    }

    /** @return array{status:string,standard?:string,series?:?string,reason?:string} */
    private function resolveLane(?string $standard, ?string $series, float $npsDecimal): array
    {
        $std = $standard === null || trim($standard) === '' ? null : strtoupper(trim($standard));
        $ser = $series === null || trim($series) === '' ? null : strtoupper(trim($series));

        if ($std === 'B16.47A') {
            $std = 'B16.47';
            if ($ser !== null && $ser !== 'A') {
                return ['status' => 'UNAVAILABLE', 'reason' => 'SERIES_STANDARD_MISMATCH'];
            }
            $ser = 'A';
        } elseif ($std === 'B16.47B') {
            $std = 'B16.47';
            if ($ser !== null && $ser !== 'B') {
                return ['status' => 'UNAVAILABLE', 'reason' => 'SERIES_STANDARD_MISMATCH'];
            }
            $ser = 'B';
        }

        if ($std === null) {
            if ($ser !== null) {
                $std = 'B16.47';
            } elseif ($npsDecimal <= 24.0) {
                $std = 'B16.5';
            } else {
                return ['status' => 'UNAVAILABLE', 'reason' => 'B16_47_SERIES_REQUIRED'];
            }
        }

        if ($std === 'B16.5') {
            if ($ser !== null) {
                return ['status' => 'UNAVAILABLE', 'reason' => 'SERIES_NOT_APPLICABLE_TO_B16_5'];
            }

            return ['status' => 'AVAILABLE', 'standard' => 'B16.5', 'series' => null];
        }

        if ($std === 'B16.47') {
            if ($ser === null) {
                return ['status' => 'UNAVAILABLE', 'reason' => 'B16_47_SERIES_REQUIRED'];
            }
            if (! in_array($ser, ['A', 'B'], true)) {
                return ['status' => 'UNAVAILABLE', 'reason' => 'B16_47_SERIES_INVALID'];
            }

            return ['status' => 'AVAILABLE', 'standard' => 'B16.47', 'series' => $ser];
        }

        return ['status' => 'UNAVAILABLE', 'reason' => 'STANDARD_NOT_COVERED'];
    }

    /** @return array{field:string,mm:int}|null */
    private function selectLength(array $row, string $facing, string $fastener): ?array
    {
        if ($fastener === 'MACHINE') {
            return isset($row['minLengthMachineBoltMm'])
                ? ['field' => 'minLengthMachineBoltMm', 'mm' => (int) $row['minLengthMachineBoltMm']]
                : null;
        }

        $field = match ($facing) {
            'RJ' => 'minLengthRingJointMm',
            'MFM', 'TG' => 'minLengthTongueGrooveMm',
            default => 'minLengthMm',
        };

        return isset($row[$field]) ? ['field' => $field, 'mm' => (int) $row[$field]] : null;
    }

    private function laneKey(string $standard, ?string $series, string $rating, string $nps): string
    {
        return $standard.'|'.($series ?? '').'|'.$rating.'|'.$nps;
    }

    /** @return array{status:string,reason:string,row:null,source:array<string,mixed>,ratingKey:?string,resolvedRatingKey:?string} */
    private function unavailable(string $reason, ?string $ratingKey = null, ?string $resolvedRatingKey = null): array
    {
        return [
            'status' => 'UNAVAILABLE',
            'reason' => $reason,
            'row' => null,
            'source' => $this->source(),
            'ratingKey' => $ratingKey,
            'resolvedRatingKey' => $resolvedRatingKey,
        ];
    }

    private function load(): void
    {
        if ($this->pack !== null) {
            return;
        }

        $path = rtrim($this->refDir, '/').'/flange-bolting.ref.json';
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Flange bolting reference is missing at '.$path);
        }
        $pack = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($pack) || ($pack['refId'] ?? null) !== self::REF_ID || ! is_array($pack['ratings'] ?? null)) {
            throw new RuntimeException('Invalid flange bolting reference metadata.');
        }

        $rawByKey = [];
        foreach ($pack['ratings'] as $entry) {
            $std = $entry['standard'] ?? null;
            $ser = $entry['series'] ?? null;
            $rating = $entry['rating'] ?? null;
            if (! is_string($std) || ! is_string($rating) || ! is_array($entry['bolting'] ?? null)) {
                throw new RuntimeException('Invalid flange bolting rating entry: '.json_encode($entry));
            }
            foreach ($entry['bolting'] as $row) {
                if (! is_array($row) || ! is_string($row['nps'] ?? null)) {
                    throw new RuntimeException('Invalid flange bolting row: '.json_encode($row));
                }
                $size = $this->pipe->resolveLabel($row['nps']);
                // Declared but unreachable B16.47 NPS 50-60 are valid pack rows; no caller can resolve them until pipe-sizes covers them.
                $nps = $size?->nps ?? $row['nps'];
                $key = $this->laneKey($std, is_string($ser) ? $ser : null, $rating, $nps);
                if (isset($rawByKey[$key])) {
                    throw new RuntimeException('Duplicate flange bolting key '.$key);
                }
                $rawByKey[$key] = $row;
            }
        }
        if (count($pack['ratings']) !== self::EXPECTED_RATING_ENTRIES || count($rawByKey) !== self::EXPECTED_ROWS) {
            throw new RuntimeException(
                'Flange bolting reference must contain '.self::EXPECTED_RATING_ENTRIES.' rating entries and '
                .self::EXPECTED_ROWS.' unique size rows; found '
                .count($pack['ratings']).' rating entries and '.count($rawByKey).' rows.',
            );
        }

        $this->rawByKey = $rawByKey;
        $this->pack = $pack;
    }
}
