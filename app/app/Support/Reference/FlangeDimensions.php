<?php

declare(strict_types=1);

namespace App\Support\Reference;

use RuntimeException;

/**
 * Read-only lookup for ASME flange dimensions — SI + USC dual-unit.
 *
 * B16.5-2025 SI Tables 8,11,14,16,18,20,22 + USC 8C,11C,14C,16C,18C,20C,22C (NPS 1/2-24)
 * + B16.47-2020 SI Tables 31-41 (Series A/B, NPS 26-60) + USC 31C-41C.
 * Pack: flange-dimensions.ref.json v1.1.1 — 275 dims (B16.5 119 + B16.47 156) each row carries
 * mm (…Mm) and inch (…In) fields as printed in the paired SI/USC tables; mm vs in*25.4
 * verified within 0.8mm for geometry (5mm for stud lengths where metric rounding to 5mm
 * diverges from fractional inch). Series B 400 L as-printed differs by ~71mm per standard.
 *
 * Index key: standard|series|class|nps. For B16.5 series is empty.
 * Lookup infers standard from NPS when not specified (<=24 => B16.5, >=26 => B16.47).
 * For B16.47 when series is not specified, defaults to Series A (MSS SP-44) for
 * sizes where both series exist; caller may pass series 'A' or 'B' explicitly.
 */
final class FlangeDimensions
{
    private const REF_ID = 'flange-dimensions';

    /** @var array<string,mixed>|null */
    private ?array $pack = null;

    /** @var array<string,array<string,mixed>> composite key => row */
    private array $index = [];

    /** @var array<string,list<string>> class|nps => list of composite keys (for B16.47 ambiguity) */
    private array $byClassNps = [];

    public function __construct(
        private readonly string $refDir,
        private readonly PipeReference $pipe,
    ) {}

    /**
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>}
     */
    public function lookup(
        ?string $nps,
        ?int $class,
        ?string $flangeType = null,
        ?string $series = null,
        ?string $standard = null,
    ): array {
        $this->load();
        if ($nps === null || trim($nps) === '') {
            return $this->unavailable('MISSING_NPS');
        }
        $canonNps = trim($nps);
        $size = $this->pipe->resolveLabel($canonNps);
        if ($size !== null) $canonNps = $size->nps;

        if ($class === null || ! in_array($class, [75,150,300,400,600,900,1500,2500], true)) {
            return $this->unavailable('CLASS_INVALID');
        }

        // Normalize series
        $series = $series === null || trim($series) === '' ? null : strtoupper(trim($series));
        if ($series !== null && ! in_array($series, ['A','B'], true)) {
            return $this->unavailable('SERIES_INVALID');
        }
        // Normalize standard if given
        $standard = $standard === null || trim($standard) === '' ? null : strtoupper(trim($standard));
        if ($standard !== null && ! in_array($standard, ['B16.5','B16.47'], true)) {
            // Allow B16.47A/B suffix as alias
            if ($standard === 'B16.47A') { $standard='B16.47'; $series='A'; }
            elseif ($standard === 'B16.47B') { $standard='B16.47'; $series='B'; }
            else return $this->unavailable('STANDARD_INVALID');
        }

        // Infer standard from NPS size when not specified: B16.5 <=24, B16.47 >=26
        if ($standard === null) {
            $dec = $size?->npsDecimal ?? $this->parseNpsDecimal($canonNps);
            if ($dec !== null) {
                if ($dec <= 24) $standard = 'B16.5';
                elseif ($dec >= 26) $standard = 'B16.47';
            }
        }

        // Try exact composite key first
        if ($standard !== null) {
            if ($standard === 'B16.5') {
                $key = $standard.'||'.$class.'|'.$canonNps;
                if (isset($this->index[$key])) {
                    return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$key],'source'=>$this->source()];
                }
            } else { // B16.47
                if ($series !== null) {
                    $key = $standard.'|'.$series.'|'.$class.'|'.$canonNps;
                    if (isset($this->index[$key])) {
                        return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$key],'source'=>$this->source()];
                    }
                    // If B not found for NPS 38-60 at 400/600/900, fall back to A per Note (h)
                    if ($series === 'B' && in_array($class, [400,600,900], true)) {
                        $dec = $size?->npsDecimal ?? $this->parseNpsDecimal($canonNps);
                        if ($dec !== null && $dec >= 38) {
                            $keyA = 'B16.47|A|'.$class.'|'.$canonNps;
                            if (isset($this->index[$keyA])) {
                                return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$keyA],'source'=>$this->source()];
                            }
                        }
                    }
                } else {
                    // No series specified: prefer A, else B
                    $keyA = 'B16.47|A|'.$class.'|'.$canonNps;
                    if (isset($this->index[$keyA])) {
                        return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$keyA],'source'=>$this->source()];
                    }
                    $keyB = 'B16.47|B|'.$class.'|'.$canonNps;
                    if (isset($this->index[$keyB])) {
                        return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$keyB],'source'=>$this->source()];
                    }
                }
                return $this->unavailable('SIZE_CLASS_NOT_COVERED');
            }
        }

        // Fallback: try both standards when inference failed
        $candidates = [];
        $k1 = 'B16.5||'.$class.'|'.$canonNps;
        if (isset($this->index[$k1])) $candidates[] = $k1;
        foreach (['A','B'] as $s) {
            $k = 'B16.47|'.$s.'|'.$class.'|'.$canonNps;
            if (isset($this->index[$k])) $candidates[] = $k;
        }
        if (count($candidates) === 1) {
            return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$candidates[0]],'source'=>$this->source()];
        }
        if (count($candidates) > 1) {
            // Prefer B16.5 when NPS <=24 else A
            $dec = $size?->npsDecimal ?? $this->parseNpsDecimal($canonNps);
            if ($dec !== null && $dec <= 24 && isset($this->index[$k1])) {
                return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$k1],'source'=>$this->source()];
            }
            $kA = 'B16.47|A|'.$class.'|'.$canonNps;
            if (isset($this->index[$kA])) {
                return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$kA],'source'=>$this->source()];
            }
        }

        return $this->unavailable('SIZE_CLASS_NOT_COVERED');
    }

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

    private function unavailable(string $reason): array
    {
        return ['status'=>'UNAVAILABLE','reason'=>$reason,'row'=>null,'source'=>$this->source()];
    }

    private function parseNpsDecimal(string $nps): ?float
    {
        $nps = trim($nps);
        if ($nps === '') return null;
        if (str_contains($nps, ' ')) {
            [$w,$f] = explode(' ', $nps, 2);
            if (str_contains($f, '/')) {
                [$a,$b]=explode('/', $f, 2);
                if (is_numeric($w) && is_numeric($a) && is_numeric($b) && (float)$b != 0) {
                    return (float)$w + (float)$a/(float)$b;
                }
            }
        }
        if (str_contains($nps, '/')) {
            [$a,$b]=explode('/', $nps, 2);
            if (is_numeric($a) && is_numeric($b) && (float)$b != 0) return (float)$a/(float)$b;
        }
        return is_numeric($nps) ? (float)$nps : null;
    }

    private function load(): void
    {
        if ($this->pack !== null) return;
        $path = rtrim($this->refDir,'/').'/flange-dimensions.ref.json';
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('B16.5/B16.47 flange dimensions reference is missing at '.$path);
        }
        $pack = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($pack) || ($pack['refId'] ?? null) !== self::REF_ID) {
            throw new RuntimeException('Invalid flange dimensions reference metadata.');
        }
        $index=[];
        $byClassNps=[];
        foreach ($pack['dimensions'] as $row) {
            if (! is_array($row) || ! isset($row['nps']) || ! isset($row['class'])) {
                throw new RuntimeException('Invalid flange row: '.json_encode($row));
            }
            $canonNps = $row['nps'];
            $size = $this->pipe->resolveLabel($canonNps);
            // Allow NPS 50-60 beyond pipe-sizes (declared gap) without canonical check
            if ($size !== null && $size->nps !== $canonNps) {
                throw new RuntimeException('Flange row non-canonical NPS: '.$canonNps);
            }
            $std = strtoupper(trim((string)($row['standard'] ?? 'B16.5')));
            $series = $row['series'] ?? null;
            $series = $series === null ? '' : strtoupper(trim((string)$series));
            // Normalize: B16.5 has no series
            if ($std === 'B16.5') $series = '';
            $key = $std.'|'.$series.'|'.$row['class'].'|'.$canonNps;
            if (isset($index[$key])) throw new RuntimeException('Duplicate flange key '.$key);
            $index[$key]=$row;
            $plain = $row['class'].'|'.$canonNps;
            $byClassNps[$plain][] = $key;
        }
        if (count($index) < 100) throw new RuntimeException('Flange pack index too small: '.count($index));
        $this->index=$index;
        $this->byClassNps=$byClassNps;
        $this->pack=$pack;
    }
}
