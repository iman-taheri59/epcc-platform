<?php

declare(strict_types=1);

namespace App\Support\Reference;

use RuntimeException;

/**
 * Read-only lookup for MSS SP-97-2012 branch outlet (olet) dimensions.
 *
 * SI metric Tables A2-A7 only (inches Tables 2-7 pending):
 *  A2  90° Butt-welding (BW) — A Face-to-Crotch, classes STD/XS/SCH160, variants Reducing/Full
 *  A3  90° Threaded (TH) — A Nom., classes 3000/6000
 *  A4  90° Socket Welding (SW) — B Min. (socket depth per B16.11) + C Max. (overall height), classes 3000/6000
 *  A5  45° Buttwelding (BW) — A Min/A Max (Top to Run), class STD/XS (shared)
 *  A6  45° Threaded (TH) — A Min/A Max, classes 3000/6000
 *  A7  45° Socket Welding (SW) — B Min. + A Min/A Max, classes 3000/6000
 *
 * Units are millimetres (SI). Source PDF SHA-256 is pinned. No interpolation,
 * inch/mm conversion, or class inference is performed. USC tables remain
 * notBuiltYet.
 */
final class OletDimensions
{
    private const SOURCE_PDF_SHA256 = '747ae08d210b041a2dad1cbd5abab014a0f8d6e6072b2883f564d7cc369ed284';

    private const REF_ID = 'olet-dimensions';

    /** @var array<string,mixed>|null */
    private ?array $pack = null;

    /** @var array<string,array<string,mixed>> composite key => row */
    private array $index = [];

    /** @var array<string,true> coverage keys */
    private array $coverage = [];

    public function __construct(
        private readonly string $refDir,
        private readonly PipeReference $pipe,
    ) {}

    /**
     * Generic outlet lookup. All dimensions are per MSS SP-97 outlet (branch) size.
     * Class designation for BW is STD/XS/SCH160 (or STD/XS for 45°), for TH/SW is 3000/6000.
     * Variant only applies to Table A2 90° BW (Reducing vs Full).
     *
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>}
     */
    public function lookupOutlet(
        ?string $outletNps,
        ?int $angleDeg,
        ?string $endType,
        ?string $classDesignation,
        ?string $variant = null,
    ): array {
        $this->load();

        if ($outletNps === null || trim($outletNps) === '') {
            return $this->unavailable('MISSING_OUTLET_NPS');
        }
        $size = $this->pipe->resolveLabel($outletNps);
        if ($size === null) {
            return $this->unavailable('SIZE_NOT_IN_PIPE_REFERENCE');
        }
        $canonNps = $size->nps;

        if ($angleDeg === null || ! in_array($angleDeg, [90, 45], true)) {
            return $this->unavailable($angleDeg === null ? 'ANGLE_REQUIRED' : 'ANGLE_NOT_COVERED');
        }
        $endType = $endType === null ? null : strtoupper(trim($endType));
        if ($endType === null || $endType === '') {
            return $this->unavailable('END_TYPE_REQUIRED');
        }
        if (! in_array($endType, ['BW', 'TH', 'SW'], true)) {
            return $this->unavailable('END_TYPE_NOT_COVERED');
        }
        if ($classDesignation === null || trim((string) $classDesignation) === '') {
            return $this->unavailable('CLASS_REQUIRED');
        }
        $classDesignation = strtoupper(trim((string) $classDesignation));
        // Normalize numeric class "3000" vs int 3000
        if (in_array($classDesignation, ['3000','6000'], true)) {
            // keep as is
        } elseif (in_array($classDesignation, ['STD','XS','SCH160','STD/XS'], true)) {
            // keep
        } else {
            // Allow case where integer 3000 passed as "3000" already handled, else reject
            return $this->unavailable('CLASS_NOT_COVERED');
        }

        // Normalize variant: Reducing/Full only for 90 BW
        if ($variant !== null) {
            $variant = ucfirst(strtolower(trim($variant)));
            if (! in_array($variant, ['Reducing','Full'], true)) {
                return $this->unavailable('VARIANT_NOT_COVERED');
            }
        }

        // Build candidate keys: For BW 90 the pack distinguishes Reducing/Full.
        // If variant not provided for BW 90, try Reducing then Full.
        $candidates = [];
        if ($angleDeg === 90 && $endType === 'BW') {
            if ($variant !== null) {
                $candidates[] = self::key($canonNps, $angleDeg, $endType, $classDesignation, $variant);
            } else {
                // Prefer Reducing as default; Full only if header == outlet (caller may specify)
                $candidates[] = self::key($canonNps, $angleDeg, $endType, $classDesignation, 'Reducing');
                $candidates[] = self::key($canonNps, $angleDeg, $endType, $classDesignation, 'Full');
            }
        } else {
            // Other tables have no variant
            $candidates[] = self::key($canonNps, $angleDeg, $endType, $classDesignation, null);
        }

        foreach ($candidates as $key) {
            $row = $this->index[$key] ?? null;
            if ($row !== null) {
                return ['status' => 'AVAILABLE', 'reason' => null, 'row' => $row, 'source' => $this->source()];
            }
        }

        // Check if outletNps/angle/end/class is outside MSS coverage vs missing variant distinction
        // Determine if any row exists for that outlet irrespective of class/variant for better reason
        $hasOutlet = false;
        foreach ($this->index as $k => $v) {
            if (str_starts_with($k, $canonNps.'|'.$angleDeg.'|'.$endType.'|')) {
                $hasOutlet = true;
                break;
            }
        }
        if (! $hasOutlet) {
            // Could be outlet size not covered for that angle/end
            return $this->unavailable('SIZE_CLASS_NOT_COVERED');
        }
        return $this->unavailable('SIZE_CLASS_NOT_COVERED');
    }

    /**
     * Convenience: lookup for 90° BW with variant inference from header/outlet sizes.
     * If headerNps is null, variant must be explicit or defaults to Reducing.
     */
    public function lookup90Bw(?string $outletNps, ?string $classDesignation, ?string $headerNps = null, ?string $variant = null): array
    {
        if ($variant === null && $headerNps !== null && $outletNps !== null) {
            $outlet = $this->pipe->resolveLabel($outletNps);
            $header = $this->pipe->resolveLabel($headerNps);
            if ($outlet !== null && $header !== null) {
                $variant = ($outlet->nps === $header->nps) ? 'Full' : 'Reducing';
            }
        }
        return $this->lookupOutlet($outletNps, 90, 'BW', $classDesignation, $variant);
    }

    public function lookup90Th(?string $outletNps, ?string $classDesignation): array
    {
        return $this->lookupOutlet($outletNps, 90, 'TH', $classDesignation, null);
    }

    public function lookup90Sw(?string $outletNps, ?string $classDesignation): array
    {
        return $this->lookupOutlet($outletNps, 90, 'SW', $classDesignation, null);
    }

    public function lookup45Bw(?string $outletNps): array
    {
        return $this->lookupOutlet($outletNps, 45, 'BW', 'STD/XS', null);
    }

    public function lookup45Th(?string $outletNps, ?string $classDesignation): array
    {
        return $this->lookupOutlet($outletNps, 45, 'TH', $classDesignation, null);
    }

    public function lookup45Sw(?string $outletNps, ?string $classDesignation): array
    {
        return $this->lookupOutlet($outletNps, 45, 'SW', $classDesignation, null);
    }

    /** @return list<array<string,mixed>> */
    public function allRows(): array
    {
        $this->load();
        return array_values($this->index);
    }

    public function source(): array
    {
        $this->load();
        return array_intersect_key($this->pack, array_flip(['refId','version','source','standard','units','verified','readOn','coverage','notes','pendingTables','notBuiltYet']));
    }

    /** @return array{status:string,reason:string,row:null,source:array<string,mixed>} */
    private function unavailable(string $reason): array
    {
        return ['status'=>'UNAVAILABLE','reason'=>$reason,'row'=>null,'source'=>$this->source()];
    }

    private static function key(string $canonNps, int $angleDeg, string $endType, string $classDesignation, ?string $variant): string
    {
        return $canonNps.'|'.$angleDeg.'|'.$endType.'|'.$classDesignation.'|'.($variant ?? '');
    }

    private function load(): void
    {
        if ($this->pack !== null) return;
        $path = rtrim($this->refDir, '/').'/olet-dimensions.ref.json';
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('MSS SP-97 olet dimension reference is missing or unreadable at '.$path);
        }
        $pack = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($pack)
            || ($pack['refId'] ?? null) !== self::REF_ID
            || ! is_string($pack['version'] ?? null)
            || ! is_string($pack['source'] ?? null)
            || ($pack['units']['length'] ?? null) !== 'mm'
            || ($pack['units']['system'] ?? null) !== 'SI'
            || ($pack['standard']['code'] ?? null) !== 'MSS SP-97'
            || ($pack['standard']['editionYear'] ?? null) !== 2012
            || ($pack['standard']['sourcePdfSha256'] ?? null) !== self::SOURCE_PDF_SHA256
            || ! is_bool($pack['verified'] ?? null)
            || ! is_string($pack['readOn'] ?? null)
            || preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D', $pack['readOn']) !== 1
            || ! is_array($pack['coverage'] ?? null)
            || ! array_is_list($pack['coverage'])
            || ! is_array($pack['dimensions'] ?? null)
            || ! array_is_list($pack['dimensions'])
            || count($pack['dimensions']) < 100
        ) {
            throw new RuntimeException('Invalid MSS SP-97 olet reference metadata.');
        }

        // Build coverage index (declared matrix) for validation - not strictly required for lookup
        $coverage = [];
        foreach ($pack['coverage'] as $entry) {
            if (! is_array($entry)
                || ! isset($entry['angleDeg']) || ! in_array($entry['angleDeg'], [90,45], true)
                || ! isset($entry['endType']) || ! in_array($entry['endType'], ['BW','TH','SW'], true)
                || ! isset($entry['classDesignation']) || ! is_string($entry['classDesignation'])
                || ! is_array($entry['outletNps'] ?? null)
            ) {
                throw new RuntimeException('Invalid MSS SP-97 olet coverage declaration.');
            }
            foreach ($entry['outletNps'] as $nps) {
                if (! is_string($nps) || ($size = $this->pipe->resolveLabel($nps)) === null || $size->nps !== $nps) {
                    throw new RuntimeException('Olet coverage contains unknown/non-canonical NPS: '.(string)$nps);
                }
                // For BW 90 we have two variants per class; coverage lists NPS only, not variant.
                // Use a coverage key that ignores variant for existence check.
                $key = self::key($nps, (int)$entry['angleDeg'], (string)$entry['endType'], (string)$entry['classDesignation'], $entry['endType']==='BW' && $entry['angleDeg']===90 ? 'Reducing' : null);
                // For BW 90 we will have duplicate NPS across STD/XS/SCH160 but we store per class, not per variant collision?
                // Allow both variants to map to same coverage entry - just mark as covered.
                $coverage[$key] = true;
                if ($entry['endType']==='BW' && $entry['angleDeg']===90) {
                    $key2 = self::key($nps, 90, 'BW', (string)$entry['classDesignation'], 'Full');
                    $coverage[$key2] = true;
                }
            }
        }

        $index = [];
        foreach ($pack['dimensions'] as $row) {
            if (! is_array($row)
                || ! isset($row['outletNps']) || ! is_string($row['outletNps'])
                || ! isset($row['outletDn']) || ! is_int($row['outletDn'])
                || ! isset($row['angleDeg']) || ! in_array($row['angleDeg'], [90,45], true)
                || ! isset($row['endType']) || ! in_array($row['endType'], ['BW','TH','SW'], true)
                || ! isset($row['classDesignation']) || ! is_string($row['classDesignation'])
                || ! isset($row['sourceTable']) || ! preg_match('/^Table A[2-7]$/D', $row['sourceTable'])
                || ($size = $this->pipe->resolveLabel($row['outletNps'])) === null
                || $size->nps !== $row['outletNps']
            ) {
                throw new RuntimeException('Invalid MSS SP-97 olet dimension row: '.json_encode($row));
            }
            $variant = $row['variant'] ?? null;
            if ($variant !== null && ! in_array($variant, ['Reducing','Full'], true)) {
                throw new RuntimeException('Invalid olet variant '.$variant);
            }
            // Validate per-table required fields
            $table = $row['sourceTable'];
            if ($table === 'Table A2') {
                if (! isset($row['aMm']) || ! self::positiveNumber($row['aMm'])) throw new RuntimeException('Table A2 aMm missing for '.$row['outletNps']);
                if ($row['angleDeg'] !== 90 || $row['endType'] !== 'BW') throw new RuntimeException('Table A2 must be 90/BW');
            } elseif ($table === 'Table A3') {
                if (! isset($row['aMm']) || ! self::positiveNumber($row['aMm'])) throw new RuntimeException('Table A3 aMm missing');
                if ($row['angleDeg'] !== 90 || $row['endType'] !== 'TH') throw new RuntimeException('Table A3 must be 90/TH');
            } elseif ($table === 'Table A4') {
                if (! isset($row['bMinMm']) || ! self::positiveNumber($row['bMinMm']) || ! isset($row['cMaxMm']) || ! self::positiveNumber($row['cMaxMm'])) throw new RuntimeException('Table A4 bMin/cMax missing');
                if ($row['angleDeg'] !== 90 || $row['endType'] !== 'SW') throw new RuntimeException('Table A4 must be 90/SW');
            } elseif ($table === 'Table A5') {
                if (! isset($row['aMinMm']) || ! self::positiveNumber($row['aMinMm']) || ! isset($row['aMaxMm']) || ! self::positiveNumber($row['aMaxMm']) || $row['aMinMm'] > $row['aMaxMm']) throw new RuntimeException('Table A5 aMin/aMax invalid');
                if ($row['angleDeg'] !== 45 || $row['endType'] !== 'BW') throw new RuntimeException('Table A5 must be 45/BW');
            } elseif ($table === 'Table A6') {
                if (! isset($row['aMinMm']) || ! self::positiveNumber($row['aMinMm']) || ! isset($row['aMaxMm']) || ! self::positiveNumber($row['aMaxMm'])) throw new RuntimeException('Table A6 aMin/aMax missing');
                if ($row['angleDeg'] !== 45 || $row['endType'] !== 'TH') throw new RuntimeException('Table A6 must be 45/TH');
            } elseif ($table === 'Table A7') {
                if (! isset($row['bMinMm']) || ! self::positiveNumber($row['bMinMm']) || ! isset($row['aMinMm']) || ! isset($row['aMaxMm'])) throw new RuntimeException('Table A7 missing');
                if ($row['angleDeg'] !== 45 || $row['endType'] !== 'SW') throw new RuntimeException('Table A7 must be 45/SW');
            }

            $key = self::key($row['outletNps'], (int)$row['angleDeg'], (string)$row['endType'], (string)$row['classDesignation'], $variant);
            if (isset($index[$key])) {
                throw new RuntimeException('Duplicate olet dimension key '.$key);
            }
            $index[$key] = $row;
        }

        if (count($index) !== count($pack['dimensions'])) {
            throw new RuntimeException('Olet index/count mismatch');
        }
        if (count($index) !== 184) {
            throw new RuntimeException('MSS SP-97 SI pack must contain 184 rows, found '.count($index));
        }

        $this->coverage = $coverage;
        $this->index = $index;
        $this->pack = $pack;
    }

    private static function positiveNumber(mixed $value): bool
    {
        return (is_int($value) || is_float($value)) && is_finite((float)$value) && (float)$value > 0;
    }
}
