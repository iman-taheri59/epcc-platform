<?php

declare(strict_types=1);

namespace App\Support\Reference;

use RuntimeException;

/**
 * Read-only lookup for the unified ASME B16.11-2021 forged fittings pack.
 *
 * Covers six SI tables in one file:
 *  6.1-1  Socket-weld elbows (45/90)
 *  6.1-2  Socket-weld couplings / half-couplings / caps / threaded bosses (W/P) + couplets (M/Q/N)
 *  6.1-3  Threaded elbows (45/90)
 *  6.1-4  Threaded street elbows (90, A + J)
 *  6.1-5  Threaded couplings / bosses / caps / couplets (W/P/M/Q/N)
 *  6.1-6  Plugs and bushings (square / round / hex)
 *
 * End type codes: SW = socket-weld, SC = threaded (per PipeReference end-types).
 * Each row is keyed exactly; there is no interpolation, class inference or
 * inch-to-mm synthesis. USC (C) tables remain notBuiltYet.
 */
final class ForgedFittingDimensions
{
    private const SOURCE_PDF_SHA256 = '5fb9295df91fcb38978ec6a7eddabc53057c5465af63aac647f5a56bb4040664';

    private const REF_ID = 'forged-fitting-dimensions';

    /** @var array<string,mixed>|null */
    private ?array $pack = null;

    /** @var array<string,array<string,mixed>> key => row */
    private array $index = [];

    /** @var array<string,true> */
    private array $coverage = [];

    public function __construct(
        private readonly string $refDir,
        private readonly PipeReference $pipe,
    ) {}

    /**
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>}
     */
    public function lookupElbow(?string $endType, ?int $classDesignation, ?string $nps, ?string $angle): array
    {
        $this->load();
        $endType = $endType === null ? null : strtoupper(trim($endType));
        $angle = $angle === null ? null : trim($angle);
        $configuration = match ($endType) {
            'SW' => 'SOCKET_WELD_BOTH_ENDS',
            'SC' => 'THREADED_BOTH_ENDS',
            default => null,
        };
        if ($endType === null || $endType === '') {
            return $this->unavailable('END_TYPE_REQUIRED');
        }
        if ($configuration === null) {
            return $this->unavailable('END_CONFIGURATION_NOT_COVERED');
        }
        if ($classDesignation === null) {
            return $this->unavailable('CLASS_REQUIRED');
        }
        if (! in_array($angle, ['45','90'], true)) {
            return $this->unavailable($angle === null || $angle === '' ? 'ANGLE_REQUIRED' : 'ANGLE_NOT_COVERED');
        }
        if ($nps === null || trim($nps) === '') {
            return $this->unavailable('MISSING_NPS');
        }
        $size = $this->pipe->resolveLabel($nps);
        if ($size === null) {
            return $this->unavailable('SIZE_NOT_IN_PIPE_REFERENCE');
        }
        $key = self::elbowKey($configuration, $classDesignation, $size->nps);
        if (! isset($this->coverage[$key])) {
            return $this->unavailable('SIZE_CLASS_NOT_COVERED');
        }
        $row = $this->index[$key] ?? null;
        if (! is_array($row) || ! isset($row['bendDimensions'][$angle])) {
            throw new RuntimeException('B16.11 elbow coverage declares a row that is missing from the dimension table.');
        }
        return ['status'=>'AVAILABLE','reason'=>null,'row'=>$row,'source'=>$this->source()];
    }

    /**
     * Street elbow: 90° only, threaded (SC), classes 3000/6000, NPS 1/8..2.
     * Row contains female A and male J, plus G1/G2 walls.
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>}
     */
    public function lookupStreetElbow(?int $classDesignation, ?string $nps): array
    {
        $this->load();
        if ($classDesignation === null) return $this->unavailable('CLASS_REQUIRED');
        if ($nps === null || trim($nps) === '') return $this->unavailable('MISSING_NPS');
        $size = $this->pipe->resolveLabel($nps);
        if ($size === null) return $this->unavailable('SIZE_NOT_IN_PIPE_REFERENCE');
        $key = 'STREET_ELBOW|THREADED_BOTH_ENDS|'.$classDesignation.'|'.$size->nps;
        $row = $this->index[$key] ?? null;
        if ($row === null) return $this->unavailable('SIZE_CLASS_NOT_COVERED');
        return ['status'=>'AVAILABLE','reason'=>null,'row'=>$row,'source'=>$this->source()];
    }

    /**
     * Socket or threaded full coupling (and threaded bosses/caps via same row).
     * For socket (Table 6.1-2) use endType SW; for threaded (Table 6.1-5) use SC.
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>}
     */
    public function lookupCoupling(?string $endType, ?int $classDesignation, ?string $nps): array
    {
        $this->load();
        $endType = $endType === null ? null : strtoupper(trim($endType));
        $configuration = match ($endType) {
            'SW' => 'SOCKET_WELD_BOTH_ENDS',
            'SC' => 'THREADED_BOTH_ENDS',
            default => null,
        };
        if ($configuration === null) return $this->unavailable('END_CONFIGURATION_NOT_COVERED');
        if ($classDesignation === null) return $this->unavailable('CLASS_REQUIRED');
        if ($nps === null || trim($nps) === '') return $this->unavailable('MISSING_NPS');
        $size = $this->pipe->resolveLabel($nps);
        if ($size === null) return $this->unavailable('SIZE_NOT_IN_PIPE_REFERENCE');
        $candidates = [
            ($configuration === 'SOCKET_WELD_BOTH_ENDS' ? 'SOCKET_WELD_TABLE_6_1_2' : 'THREADED_TABLE_6_1_5').'|'.$configuration.'|'.$classDesignation.'|'.$size->nps,
            'COUPLING|'.$configuration.'|'.$classDesignation.'|'.$size->nps,
        ];
        foreach ($candidates as $key) {
            if (isset($this->index[$key])) {
                return ['status'=>'AVAILABLE','reason'=>null,'row'=>$this->index[$key],'source'=>$this->source()];
            }
        }
        return $this->unavailable('SIZE_CLASS_NOT_COVERED');
    }

    /**
     * Plug / bushing: NPS 1/8..4, no class. Returns one row per NPS per fitting form.
     * @return array{status:string,reason:?string,row:?array,source:array<string,mixed>}
     */
    public function lookupPlug(string $form, ?string $nps): array
    {
        $this->load();
        $form = strtoupper(trim($form));
        if (! in_array($form, ['SQUARE_HEAD_PLUG','ROUND_HEAD_PLUG','HEX_PLUG_BUSHING','HEX'], true)) {
            return $this->unavailable('FORM_NOT_COVERED');
        }
        if ($form === 'HEX') $form = 'HEX_PLUG_BUSHING';
        if ($nps === null || trim($nps) === '') return $this->unavailable('MISSING_NPS');
        $size = $this->pipe->resolveLabel($nps);
        if ($size === null) return $this->unavailable('SIZE_NOT_IN_PIPE_REFERENCE');
        $key = $form.'|THREADED_BOTH_ENDS|3000|'.$size->nps;
        $row = $this->index[$key] ?? null;
        if ($row === null) return $this->unavailable('SIZE_CLASS_NOT_COVERED');
        return ['status'=>'AVAILABLE','reason'=>null,'row'=>$row,'source'=>$this->source()];
    }

    /** Generic: any B16.11 forged row by its index key. */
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

    private static function elbowKey(string $configuration, int $classDesignation, string $nps): string
    {
        return $configuration.'|'.$classDesignation.'|'.$nps;
    }

    private function load(): void
    {
        if ($this->pack !== null) return;
        $path = rtrim($this->refDir,'/').'/forged-fitting-dimensions.ref.json';
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('B16.11 unified forged-fitting dimension reference is missing or unreadable.');
        }
        $pack = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($pack)
            || ($pack['refId'] ?? null) !== self::REF_ID
            || ! is_string($pack['version'] ?? null)
            || ! is_string($pack['source'] ?? null)
            || ($pack['units']['length'] ?? null) !== 'mm'
            || ($pack['units']['system'] ?? null) !== 'SI'
            || ($pack['standard']['code'] ?? null) !== 'B16.11'
            || ($pack['standard']['editionYear'] ?? null) !== 2021
            || ($pack['standard']['sourcePdfSha256'] ?? null) !== self::SOURCE_PDF_SHA256
            || ! is_bool($pack['verified'] ?? null)
            || ! is_string($pack['readOn'] ?? null)
            || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $pack['readOn']) !== 1
            || ! is_array($pack['coverage'] ?? null)
            || ! array_is_list($pack['coverage'])
            || ! is_array($pack['dimensions'] ?? null)
            || ! array_is_list($pack['dimensions'])
            || count($pack['dimensions']) < 63
            || count($pack['dimensions']) > 1000
        ) {
            throw new RuntimeException('Invalid B16.11 forged-fitting reference metadata.');
        }

        $coverage = [];
        foreach ($pack['coverage'] as $entry) {
            if (! is_array($entry)
                || ! in_array($entry['endConfiguration'] ?? null, ['SOCKET_WELD_BOTH_ENDS','THREADED_BOTH_ENDS'], true)
                || ! is_int($entry['classDesignation'] ?? null)
                || ! is_array($entry['nps'] ?? null) || $entry['nps'] === []) {
                throw new RuntimeException('Invalid B16.11 forged-fitting coverage declaration.');
            }
            $configuration = $entry['endConfiguration'];
            $classDesignation = $entry['classDesignation'];
            foreach ($entry['nps'] as $nps) {
                if (! is_string($nps) || ($size = $this->pipe->resolveLabel($nps)) === null || $size->nps !== $nps) {
                    throw new RuntimeException('B16.11 coverage contains an unknown or non-canonical NPS label: '.(string)$nps);
                }
                $key = self::elbowKey($configuration, $classDesignation, $nps);
                if (isset($coverage[$key])) {
                    throw new RuntimeException('Duplicate B16.11 forged-fitting coverage key: '.$key);
                }
                $coverage[$key] = true;
            }
        }

        $index = [];
        $elbowCount = 0;
        foreach ($pack['dimensions'] as $row) {
            if (! is_array($row)
                || ! is_string($row['nps'] ?? null)
                || ! is_string($row['sourceTable'] ?? null)
                || ! preg_match('/^Table 6\.1-[1-6]C?$/D', $row['sourceTable'])
                || ($size = $this->pipe->resolveLabel($row['nps'])) === null
                || $size->nps !== $row['nps']
            ) {
                throw new RuntimeException('Invalid B16.11 forged-fitting dimension row: missing nps/sourceTable.');
            }
            if (array_key_exists('endConfiguration', $row) && array_key_exists('classDesignation', $row)) {
                if (! in_array($row['endConfiguration'], ['SOCKET_WELD_BOTH_ENDS','THREADED_BOTH_ENDS'], true)
                    || ! is_int($row['classDesignation'])
                    || ! in_array($row['classDesignation'], [2000,3000,6000,9000], true)
                ) {
                    throw new RuntimeException('Invalid endConfiguration/classDesignation on B16.11 row '.$row['nps']);
                }
                $fitting = $row['fitting'] ?? null;
                if (in_array($fitting, ['SQUARE_HEAD_PLUG','ROUND_HEAD_PLUG','HEX_PLUG_BUSHING'], true)) {
                    $key = $fitting.'|'.$row['endConfiguration'].'|'.$row['classDesignation'].'|'.$row['nps'];
                    if (isset($index[$key])) throw new RuntimeException('Duplicate plug/bushing key '.$key);
                    if ($row['sourceTable'] !== 'Table 6.1-6') throw new RuntimeException('Plug/bushing must be Table 6.1-6 '.$row['nps']);
                    $index[$key] = $row;
                } elseif ($fitting === 'STREET_ELBOW') {
                    $key = $fitting.'|'.$row['endConfiguration'].'|'.$row['classDesignation'].'|'.$row['nps'];
                    if (isset($index[$key])) throw new RuntimeException('Duplicate street elbow key '.$key);
                    foreach (['centerToFemaleEndAMm','centerToMaleEndJmm','outsideDiaBandHmm','minWallG1Mm','minWallG2Mm','minLengthPerfectThreadBMm'] as $f) {
                        if (! self::positiveNumber($row[$f] ?? null)) throw new RuntimeException('Street elbow field '.$f.' missing/invalid '.$row['nps']);
                    }
                    if ($row['sourceTable'] !== 'Table 6.1-4') throw new RuntimeException('Street elbow must be Table 6.1-4');
                    $index[$key] = $row;
                } elseif (in_array($fitting, ['SOCKET_WELD_TABLE_6_1_2','THREADED_TABLE_6_1_5'], true) || isset($row['outsideDiaDmm']) || isset($row['endToEndCouplingWmm']) || in_array($row['sourceTable'], ['Table 6.1-2','Table 6.1-5'], true)) {
                    $f = $fitting ?? 'COUPLING';
                    $key = $f.'|'.$row['endConfiguration'].'|'.$row['classDesignation'].'|'.$row['nps'];
                    if (isset($index[$key])) throw new RuntimeException('Duplicate coupling key '.$key);
                    $index[$key] = $row;
                } elseif (isset($row['bendDimensions'])) {
                    $key = self::elbowKey($row['endConfiguration'], $row['classDesignation'], $row['nps']);
                    if (isset($index[$key])) throw new RuntimeException('Duplicate elbow key '.$key);
                    if (! isset($coverage[$key])) throw new RuntimeException('Elbow row outside coverage '.$key);
                    if ($row['endConfiguration'] === 'SOCKET_WELD_BOTH_ENDS') {
                        if ($row['sourceTable'] !== 'Table 6.1-1' || ! self::positiveNumber($row['socketDepthMinMm'] ?? null)) throw new RuntimeException('Socket elbow invalid '.$key);
                        if (array_diff(array_keys($row['bendDimensions']), ['45','90']) !== [] || array_diff(['45','90'], array_keys($row['bendDimensions'])) !== []) throw new RuntimeException('Socket elbow bendDimensions must be 45+90 '.$key);
                    } else {
                        if ($row['sourceTable'] !== 'Table 6.1-3') throw new RuntimeException('Threaded elbow must be Table 6.1-3 '.$key);
                    }
                    $index[$key] = $row;
                    $elbowCount++;
                } else {
                    $f = $fitting ?? 'UNKNOWN';
                    $key = $f.'|'.$row['endConfiguration'].'|'.$row['classDesignation'].'|'.$row['nps'].'|'.$row['sourceTable'];
                    if (isset($index[$key])) throw new RuntimeException('Duplicate generic B16.11 key '.$key);
                    $index[$key] = $row;
                }
            } elseif (isset($row['fitting']) && in_array($row['fitting'], ['SQUARE_HEAD_PLUG','ROUND_HEAD_PLUG','HEX_PLUG_BUSHING'], true)) {
                $f = $row['fitting'];
                $cfg = $row['endConfiguration'] ?? 'THREADED_BOTH_ENDS';
                $cls = $row['classDesignation'] ?? 3000;
                $key = $f.'|'.$cfg.'|'.$cls.'|'.$row['nps'];
                if (isset($index[$key])) throw new RuntimeException('Duplicate plug/bushing key '.$key);
                if ($row['sourceTable'] !== 'Table 6.1-6') throw new RuntimeException('Plug/bushing must be Table 6.1-6 '.$row['nps']);
                $index[$key] = $row;
            } else {
                throw new RuntimeException('Unrecognised B16.11 forged-fitting row shape for NPS '.$row['nps'].' table '.($row['sourceTable'] ?? '?'));
            }
        }

        if ($elbowCount !== 63) {
            throw new RuntimeException('B16.11 unified pack must contain exactly 63 elbow rows (6.1-1/3), found '.$elbowCount);
        }
        if (count($index) !== count($pack['dimensions'])) {
            throw new RuntimeException('B16.11 index/count mismatch: pack '.count($pack['dimensions']).' vs index '.count($index));
        }

        $this->coverage = $coverage;
        $this->index = $index;
        $this->pack = $pack;
    }

    private static function positiveNumber(mixed $value): bool
    {
        return (is_int($value) || is_float($value)) && is_finite((float) $value) && $value > 0;
    }
}
