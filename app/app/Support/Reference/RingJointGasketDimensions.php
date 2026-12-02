<?php

declare(strict_types=1);

namespace App\Support\Reference;

use RuntimeException;

/**
 * Read-only lookup for ASME B16.20 ring-joint gaskets (R/RX/BX).
 *
 * Pack: ring-joint-gasket-dimensions.ref.json v1.1.0 — 159 dims (R 94 + RX 41 + BX 24) each row carries
 * In and Mm as printed in B16.20-2023 Tables RJ-5-1/RJ-5-3/RJ-5-5 (dual columns, per GR-4 not In*25.4 derived); thickness is H (R oct H, RX H, BX H).
 * Plus 152 B16.5 ringNumberMapping entries (NPS×Class → R-number via B16.5 Tables 4-7 / RJ-5-2/4/6).
 * Primary verified against B16.20-2023 PDF SHA bb326b7f (62 pages, Dec 22 2023, Tables RJ-5-1/RJ-5-3/RJ-5-5 via pdfplumber); cross-checked vs flangeboltchart/patriotbolt secondary.
 *
 * Index keys: ringNumber (e.g., R-23) for direct lookup, and nps|class for flange mapping (R only).
 */
final class RingJointGasketDimensions
{
    private const REF_ID = 'ring-joint-gasket-dimensions';

    /** @var array<string,mixed>|null */
    private ?array $pack = null;

    /** @var array<string,array<string,mixed>> ringNumber => row */
    private array $byRing = [];

    /** @var array<string,array<string,mixed>> nps|class => mapping entry */
    private array $byFlange = [];

    public function __construct(
        private readonly string $refDir,
        private readonly PipeReference $pipe,
    ) {}

    /**
     * Lookup by ring number (e.g., R-11, RX-20, BX-150). Ring number is primary key.
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>}
     */
    public function lookupByRingNumber(?string $ringNumber): array
    {
        $this->load();
        if ($ringNumber === null || trim($ringNumber) === '') {
            return $this->unavailable('RING_NUMBER_REQUIRED');
        }
        $canon = strtoupper(trim($ringNumber));
        // Normalize: allow R11 -> R-11, RX20 -> RX-20, BX150 -> BX-150
        if (preg_match('/^(R|RX|BX)(\d+)$/', $canon, $m)) {
            $canon = $m[1] . '-' . $m[2];
        } elseif (preg_match('/^(R|RX|BX)-0*(\d+)$/', $canon, $m)) {
            // strip leading zeros but keep hyphen
            $canon = $m[1] . '-' . ltrim($m[2], '0');
            if ($canon === $m[1] . '-') $canon = $m[1] . '-0';
        }
        $row = $this->byRing[$canon] ?? null;
        if ($row === null) {
            return $this->unavailable('RING_NUMBER_NOT_COVERED');
        }
        return ['status' => 'AVAILABLE', 'reason' => null, 'row' => $row, 'source' => $this->source()];
    }

    /**
     * Lookup by NPS and Class for style R (B16.5 RTJ). Resolves via ringNumberMapping then ring dimensions.
     * RX/BX mapping is not provided (API 6A/BX not B16.5 class); use lookupByRingNumber directly.
     * @return array{status:string,reason:?string,row:?array,ringNumber:?string,source:array<string,mixed>}
     */
    public function lookupByFlange(?string $nps, ?int $class, ?string $style = 'R'): array
    {
        $this->load();
        $style = $style === null || trim($style) === '' ? 'R' : strtoupper(trim($style));
        if (!in_array($style, ['R', 'RX', 'BX'], true)) {
            return $this->unavailable('STYLE_NOT_COVERED') + ['ringNumber' => null];
        }
        if ($style !== 'R') {
            return $this->unavailable('FLANGE_MAPPING_ONLY_FOR_R') + ['ringNumber' => null];
        }
        if ($nps === null || trim($nps) === '') {
            return $this->unavailable('MISSING_NPS') + ['ringNumber' => null];
        }
        $size = $this->pipe->resolveLabel($nps);
        if ($size === null) {
            return $this->unavailable('SIZE_NOT_IN_PIPE_REFERENCE') + ['ringNumber' => null];
        }
        $canonNps = $size->nps;
        if ($class === null || !in_array($class, [75,150,300,400,600,900,1500,2500], true)) {
            return $this->unavailable('CLASS_INVALID') + ['ringNumber' => null];
        }
        $key = $canonNps . '|' . $class;
        $mapping = $this->byFlange[$key] ?? null;
        if ($mapping === null) {
            return $this->unavailable('SIZE_CLASS_NOT_COVERED') + ['ringNumber' => null];
        }
        $ringNumber = $mapping['ringNumber'];
        $row = $this->byRing[$ringNumber] ?? null;
        if ($row === null) {
            return $this->unavailable('RING_NUMBER_NOT_COVERED') + ['ringNumber' => $ringNumber];
        }
        return ['status' => 'AVAILABLE', 'reason' => null, 'row' => $row, 'ringNumber' => $ringNumber, 'source' => $this->source()];
    }

    /**
     * Unified lookup: if ringNumber is provided, use it; else try NPS×Class for R.
     * @return array{status:string,reason:?string,row:?array,ringNumber:?string,source:array<string,mixed>}
     */
    public function lookup(?string $ringNumber, ?string $nps, ?int $class, ?string $style = 'R'): array
    {
        $this->load();
        if ($ringNumber !== null && trim($ringNumber) !== '') {
            $res = $this->lookupByRingNumber($ringNumber);
            $res['ringNumber'] = $res['row']['ringNumber'] ?? strtoupper(trim($ringNumber));
            return $res;
        }
        return $this->lookupByFlange($nps, $class, $style);
    }

    public function allRows(): array
    {
        $this->load();
        return array_values($this->byRing);
    }

    public function allMappings(): array
    {
        $this->load();
        return array_values($this->byFlange);
    }

    public function source(): array
    {
        $this->load();
        return array_intersect_key($this->pack, array_flip(['refId','version','source','standard','units','verified','readOn']));
    }

    /** @return array{status:string,reason:string,row:null,source:array<string,mixed>} */
    private function unavailable(string $reason): array
    {
        return ['status' => 'UNAVAILABLE', 'reason' => $reason, 'row' => null, 'source' => $this->source()];
    }

    private function load(): void
    {
        if ($this->pack !== null) return;
        $path = rtrim($this->refDir, '/') . '/ring-joint-gasket-dimensions.ref.json';
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('B16.20 ring-joint gasket dimension reference is missing at ' . $path);
        }
        $pack = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($pack) || ($pack['refId'] ?? null) !== self::REF_ID) {
            throw new RuntimeException('Invalid B16.20 ring-joint gasket reference metadata.');
        }
        $byRing = [];
        foreach ($pack['dimensions'] as $row) {
            if (!is_array($row) || !isset($row['ringNumber']) || !isset($row['style'])) {
                throw new RuntimeException('Invalid B16.20 ring row: ' . json_encode($row));
            }
            $rn = strtoupper(trim((string) $row['ringNumber']));
            if (isset($byRing[$rn])) {
                throw new RuntimeException('Duplicate B16.20 ring number ' . $rn);
            }
            // Normalize NPS in mapping if present? row itself may have nominalSize for BX but not needed
            $byRing[$rn] = $row;
        }
        if (count($byRing) !== 159) {
            throw new RuntimeException('B16.20 ring pack must contain exactly 159 rows, found ' . count($byRing));
        }
        $byFlange = [];
        foreach ($pack['ringNumberMapping'] as $m) {
            if (!is_array($m) || !isset($m['nps']) || !isset($m['class']) || !isset($m['ringNumber'])) {
                throw new RuntimeException('Invalid B16.20 mapping row: ' . json_encode($m));
            }
            $size = $this->pipe->resolveLabel($m['nps']);
            // Allow mapping NPS that is in pipe-sizes; for R mapping all are.
            if ($size !== null && $size->nps !== $m['nps']) {
                throw new RuntimeException('Mapping row non-canonical NPS: ' . $m['nps']);
            }
            if ($size === null) {
                throw new RuntimeException('Mapping NPS not in pipe-sizes: ' . $m['nps']);
            }
            $key = $m['nps'] . '|' . $m['class'];
            if (isset($byFlange[$key])) {
                throw new RuntimeException('Duplicate B16.20 flange mapping key ' . $key);
            }
            $byFlange[$key] = $m;
        }
        if (count($byFlange) < 100) {
            throw new RuntimeException('B16.20 ring mapping too small: ' . count($byFlange));
        }
        $this->byRing = $byRing;
        $this->byFlange = $byFlange;
        $this->pack = $pack;
    }
}
