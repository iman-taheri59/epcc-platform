<?php

declare(strict_types=1);

namespace App\Support\Reference;

use RuntimeException;

/**
 * Read-only lookup for ASME B16.5-2025 flange dimensions (SI Tables 8,11).
 *
 * Source pack: flange-dimensions.ref.json v1.0.0 - 42 dims (Class 150/300).
 * Each row is per NPS per class with all flange types columns.
 * B16.47 and remaining B16.5 classes (400,600,900,1500,2500) pending.
 */
final class FlangeDimensions
{
    private const REF_ID = 'flange-dimensions';

    /** @var array<string,mixed>|null */
    private ?array $pack = null;

    /** @var array<string,array<string,mixed>> key => row */
    private array $index = [];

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
    ): array {
        $this->load();
        if ($nps === null || trim($nps) === '') {
            return $this->unavailable('MISSING_NPS');
        }
        $canonNps = trim($nps);
        $size = $this->pipe->resolveLabel($canonNps);
        if ($size !== null) $canonNps = $size->nps;

        if ($class === null || ! in_array($class, [150,300,400,600,900,1500,2500], true)) {
            return $this->unavailable('CLASS_INVALID');
        }

        $key = $class.'|'.$canonNps;
        if (isset($this->index[$key])) {
            return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$key],'source'=>$this->source()];
        }
        // Try alternative NPS formatting (e.g., "1/2" vs "1/2")
        // Already canonical, so not found means size/class not covered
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

    private function load(): void
    {
        if ($this->pack !== null) return;
        $path = rtrim($this->refDir,'/').'/flange-dimensions.ref.json';
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('B16.5 flange dimensions reference is missing at '.$path);
        }
        $pack = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($pack) || ($pack['refId'] ?? null) !== self::REF_ID) {
            throw new RuntimeException('Invalid flange dimensions reference metadata.');
        }
        $index=[];
        foreach ($pack['dimensions'] as $row) {
            if (! is_array($row) || ! isset($row['nps']) || ! isset($row['class'])) {
                throw new RuntimeException('Invalid flange row: '.json_encode($row));
            }
            $canonNps = $row['nps'];
            $size = $this->pipe->resolveLabel($canonNps);
            if ($size !== null && $size->nps !== $canonNps) {
                throw new RuntimeException('Flange row non-canonical NPS: '.$canonNps);
            }
            $key = $row['class'].'|'.$canonNps;
            if (isset($index[$key])) throw new RuntimeException('Duplicate flange key '.$key);
            $index[$key]=$row;
        }
        if (count($index) < 10) throw new RuntimeException('Flange pack index too small');
        $this->index=$index;
        $this->pack=$pack;
    }
}
