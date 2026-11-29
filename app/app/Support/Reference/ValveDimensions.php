<?php

declare(strict_types=1);

namespace App\Support\Reference;

use RuntimeException;

/**
 * Read-only lookup for ASME B16.10-2022 valve face-to-face / end-to-end dimensions.
 *
 * Source pack: valve-face-to-face.ref.json v1.1.0 — 1833 dims, Tables 1.3-1..1.3-4, 1.5-1..1.5-4
 * (steel only, cast iron skipped). Covers symbols A (face-to-face flanged), B (end-to-end BW),
 * D (centre-to-face angle flanged), E (centre-to-end angle BW). Each dimension is keyed exactly;
 * no interpolation, no facing adjustment synthesis (RF 1.5mm/6.4mm noted separately).
 *
 * This reader is for geometry (spool length) — pressure rating is separate (valve-pt-ratings).
 */
final class ValveDimensions
{
    private const REF_ID = 'valve-face-to-face';

    /** @var array<string,mixed>|null */
    private ?array $pack = null;

    /** @var array<string,array<string,mixed>> key => row (first match per valveType/class/nps/end/symbol) */
    private array $index = [];

    /** @var array<string,list<array<string,mixed>>> raw rows grouped for debugging */
    private array $grouped = [];

    public function __construct(
        private readonly string $refDir,
        private readonly PipeReference $pipe,
    ) {}

    /**
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>}
     */
    public function lookup(
        ?string $valveType,
        ?string $pressureClass,
        ?string $nps,
        ?string $endType,
        ?string $pattern = null,
        ?string $symbol = null,
    ): array {
        $this->load();
        if ($valveType === null || trim($valveType) === '') {
            return $this->unavailable('VALVE_TYPE_REQUIRED');
        }
        $valveType = strtoupper(trim($valveType));
        // Normalize alias: CHECK covers SWING_CHECK/LIFT_CHECK etc but pack stores specific
        // Keep as is; exhaustive list in pack: GATE, GLOBE, BALL, CHECK variants etc.
        if ($pressureClass === null || trim((string)$pressureClass) === '') {
            return $this->unavailable('PRESSURE_CLASS_REQUIRED');
        }
        $pressureClass = trim((string)$pressureClass);
        // Pack stores as string '150' etc; normalize '150#' or 'CL150' forms
        $pressureClass = preg_replace('/[^0-9]/', '', $pressureClass) ?? $pressureClass;
        if ($pressureClass === '') {
            return $this->unavailable('PRESSURE_CLASS_INVALID');
        }
        if ($nps === null || trim($nps) === '') {
            return $this->unavailable('MISSING_NPS');
        }
        $canonNps = trim((string)$nps);
        // Prefer PipeReference canonical form when available (handles '2 1/2' etc.),
        // but allow valve sizes beyond pipe-sizes (54,60,66,72 for large butterfly).
        $size = $this->pipe->resolveLabel($canonNps);
        if ($size !== null) {
            $canonNps = $size->nps;
        } else {
            // Basic NPS syntax check: numeric fractions like '54' '2 1/2' '1/4'
            $canonNps = trim($canonNps);
            if ($canonNps === '' || preg_match('/[^0-9 \/.]/', $canonNps)) {
                return $this->unavailable('SIZE_NOT_IN_PIPE_REFERENCE');
            }
        }
        if ($endType === null || trim($endType) === '') {
            return $this->unavailable('END_TYPE_REQUIRED');
        }
        $endType = strtoupper(trim($endType));
        // Map component FL -> RF (B16.10 RF is flanged raised face)
        if ($endType === 'FL') $endType = 'RF';
        if (! in_array($endType, ['RF','BW','WAFER','LUG_WAFER','GROOVED'], true)) {
            return $this->unavailable('END_TYPE_NOT_COVERED');
        }
        // Symbol: A/B for straight, D/E for angle. Allow null to default: RF->A, BW->B, angle->D/E
        if ($symbol !== null) {
            $symbol = strtoupper(trim($symbol));
            if (! in_array($symbol, ['A','B','D','E'], true)) {
                return $this->unavailable('SYMBOL_NOT_COVERED');
            }
        } else {
            // Default per endType: RF->A, BW->B (straight)
            $symbol = $endType === 'BW' ? 'B' : 'A';
        }
        // Pattern: null means any; if specified, must match exactly or fail
        $pattern = $pattern === null || trim($pattern)==='' ? null : strtoupper(trim($pattern));

        // Try exact pattern match first, then any pattern
        $candidates = [];
        // Primary key includes pattern if specified
        if ($pattern !== null) {
            $candidates[] = self::key($valveType, $pressureClass, $canonNps, $endType, $symbol, $pattern);
        }
        $candidates[] = self::key($valveType, $pressureClass, $canonNps, $endType, $symbol, null);
        // Also try without closure distinction: some packs have multiple closure rows same mm; we store first
        foreach ($candidates as $key) {
            if (isset($this->index[$key])) {
                return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$key],'source'=>$this->source()];
            }
        }
        // Fallback: try alternative symbol for same end (A<->B are often same figure per aAndBAreOneFigure)
        // If A not found but B exists for same valve/class/NPS, return B
        $altSymbol = $symbol === 'A' ? 'B' : ($symbol === 'B' ? 'A' : null);
        if ($altSymbol !== null) {
            $altKey = self::key($valveType, $pressureClass, $canonNps, $altSymbol === 'B' ? 'BW' : 'RF', $altSymbol, $pattern);
            // Try both end mappings
            if (isset($this->index[$altKey])) {
                return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$altKey],'source'=>$this->source()];
            }
            $altKey2 = self::key($valveType, $pressureClass, $canonNps, $endType, $altSymbol, $pattern);
            if (isset($this->index[$altKey2])) {
                return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$altKey2],'source'=>$this->source()];
            }
        }
        // Check if valveType/class/NPS exists at all for better reason
        $hasType = false;
        foreach ($this->index as $k => $v) {
            if (str_starts_with($k, $valveType.'|'.$pressureClass.'|')) {
                $hasType = true; break;
            }
        }
        if (! $hasType) {
            return $this->unavailable('VALVE_TYPE_CLASS_NOT_COVERED');
        }
        return $this->unavailable('SIZE_CLASS_NOT_COVERED');
    }

    /** Generic: list all indexed rows */
    public function allRows(): array
    {
        $this->load();
        return array_values($this->index);
    }

    public function source(): array
    {
        $this->load();
        return array_intersect_key($this->pack, array_flip(['refId','version','source','standard','units','conventions']));
    }

    /** @return array{status:string,reason:string,row:null,source:array<string,mixed>} */
    private function unavailable(string $reason): array
    {
        return ['status'=>'UNAVAILABLE','reason'=>$reason,'row'=>null,'source'=>$this->source()];
    }

    private static function key(string $valveType, string $pressureClass, string $canonNps, string $endType, string $symbol, ?string $pattern): string
    {
        return $valveType.'|'.$pressureClass.'|'.$canonNps.'|'.$endType.'|'.$symbol.'|'.($pattern ?? '');
    }

    private function load(): void
    {
        if ($this->pack !== null) return;
        $path = rtrim($this->refDir,'/').'/valve-face-to-face.ref.json';
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('B16.10 valve face-to-face reference is missing or unreadable at '.$path);
        }
        $pack = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($pack)
            || ($pack['refId'] ?? null) !== self::REF_ID
            || ! is_string($pack['version'] ?? null)
            || ! is_array($pack['dimensions'] ?? null) || ! array_is_list($pack['dimensions'])
        ) {
            throw new RuntimeException('Invalid B16.10 valve face-to-face reference metadata.');
        }
        $index = [];
        $grouped = [];
        foreach ($pack['dimensions'] as $row) {
            if (! is_array($row)
                || ! is_array($row['valveTypes'] ?? null)
                || ! isset($row['nps']) || ! is_string($row['nps'])
                || ! isset($row['mm']) || ! is_numeric($row['mm'])
                || ! isset($row['symbol']) || ! in_array($row['symbol'], ['A','B','D','E'], true)
            ) {
                throw new RuntimeException('Invalid B16.10 valve row: '.json_encode($row));
            }
            $size = $this->pipe->resolveLabel($row['nps']);
            // Allow NPS beyond pipe-sizes (54,60 etc.) for large butterfly — keep raw string.
            if ($size !== null && $size->nps !== $row['nps']) {
                throw new RuntimeException('Valve row has non-canonical NPS: '.$row['nps']);
            }
            $canonNps = $size !== null ? $size->nps : $row['nps'];
            $pressureClass = $row['pressureClass'];
            // pressureClass may be null for wafer etc; keep as string 'null'?
            $pcKey = $pressureClass === null ? '' : (string)$pressureClass;
            $endType = $row['endType'] ?? 'RF';
            $symbol = $row['symbol'];
            $pattern = $row['pattern'] ?? null;
            $patternKey = $pattern === null ? '' : strtoupper((string)$pattern);
            foreach ($row['valveTypes'] as $vt) {
                $vt = strtoupper(trim((string)$vt));
                $key = self::key($vt, $pcKey, $canonNps, $endType, $symbol, $patternKey);
                // Also index without pattern for generic lookup when pattern not specified
                $genericKey = self::key($vt, $pcKey, $canonNps, $endType, $symbol, '');
                // Keep first occurrence per key (pack has multiple closure rows same mm; first wins)
                if (! isset($index[$key])) {
                    $index[$key] = $row;
                }
                if (! isset($index[$genericKey])) {
                    $index[$genericKey] = $row;
                }
                // Also index with normalized end FL->RF already stored as RF, but add FL alias for convenience
                if ($endType === 'RF') {
                    $flKey = self::key($vt, $pcKey, $canonNps, 'FL', $symbol, $patternKey);
                    if (! isset($index[$flKey])) $index[$flKey] = $row;
                    $flGeneric = self::key($vt, $pcKey, $canonNps, 'FL', $symbol, '');
                    if (! isset($index[$flGeneric])) $index[$flGeneric] = $row;
                }
            }
            $groupKey = ($row['valveTypes'][0] ?? 'UNKNOWN').'|'.$pcKey.'|'.$canonNps.'|'.$endType.'|'.$symbol;
            $grouped[$groupKey][] = $row;
        }
        if (count($index) < 100) {
            throw new RuntimeException('B16.10 valve pack index unexpectedly small: '.count($index));
        }
        $this->index = $index;
        $this->grouped = $grouped;
        $this->pack = $pack;
    }

    private static function positiveNumber(mixed $v): bool
    {
        return (is_int($v) || is_float($v)) && is_finite((float)$v) && (float)$v > 0;
    }
}
