<?php

declare(strict_types=1);

namespace App\Support\Reference;

use RuntimeException;

/** Read-only B16.9 lookup. Missing coverage is not physical invalidity.
 * No interpolation, radius formulas, pressure ratings or end-to-end inference.
 * Pack verification metadata is a source claim, not independent certification.
 */
final class FittingDimensions
{
    private ?array $pack = null;
    private array $index = [];

    public function __construct(private readonly string $refDir, private readonly PipeReference $pipe) {}

    /**
     * Standard scope is distinct from the loaded rows and from the pipe pack.
     * A custom NPS outside the standard requires project-spec definition, not
     * a fabricated universal reference size. This does not validate its OD/DN.
     */
    public function sizeScope(string $nps): string
    {
        $value = $this->npsValue($nps);
        if ($value === null) {
            return 'SIZE_INVALID';
        }

        return $value < 0.5 || $value > 48 ? 'PROJECT_SPEC_REQUIRED' : 'WITHIN_STANDARD_RANGE';
    }

    private function npsValue(string $nps): ?float
    {
        $nps = strtr(trim($nps), [
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            '∕'=>'/', '٫'=>'.',
        ]);
        $nps = trim((string) preg_replace('/["”″]$/u', '', $nps));
        if (strlen($nps) > 64) { return null; }
        if (preg_match('/^\d+(?:\.\d+)?$/D', $nps)) {
            $value = (float) $nps;
        } elseif (preg_match('/^(?:(\d+)[ -]+)?(\d+)\/([1-9]\d*)$/D', $nps, $m)) {
            $value = (float) ($m[1] ?: 0) + (float) $m[2] / (float) $m[3];
        } else {
            return null;
        }

        return is_finite($value) && $value > 0 ? $value : null;
    }

    /**
     * A result always has status/reason/row/source; unavailable rows are null.
     * For caps, the caller supplies the applicable specified wall thickness in
     * mm, not a schedule label, corrosion allowance or an inferred measurement.
     * Available cap results include selection inputs and the applicable note.
     */
    public function lookup(string $fitting, ?string $qualifier, string $nps, ?float $capWallThicknessMm = null, ?string $branchNps = null): array
    {
        $this->load();
        $scope = $this->sizeScope($nps);
        if ($scope !== 'WITHIN_STANDARD_RANGE') {
            return $this->unavailable($scope);
        }
        $fitting = strtoupper(trim($fitting));
        $qualifier = $qualifier === null ? null : strtoupper(trim($qualifier));
        $qualifier = match ($qualifier) {
            '90LR' => 'LONG_RADIUS_90',
            '45LR' => 'LONG_RADIUS_45',
            '90SR' => 'SHORT_RADIUS_90',
            '180LR' => 'LONG_RADIUS_180',
            '180SR' => 'SHORT_RADIUS_180',
            '90_3D' => 'THREE_D_90',
            '45_3D' => 'THREE_D_45',
            'LONG' => 'LONG_PATTERN',
            'SHORT' => 'SHORT_PATTERN',
            'EQUAL' => 'STRAIGHT',
            '' => null,
            default => $qualifier,
        };
        if (! in_array($fitting, ['ELBOW', 'CAP', 'TEE', 'REDUCER', 'STUB_END'], true)) {
            return $this->unavailable('FITTING_NOT_COVERED');
        }
        if ($fitting === 'ELBOW' && $qualifier === null) {
            return $this->unavailable('QUALIFIER_REQUIRED');
        }
        // The template's "45" says angle, not radius. Never silently assume LR.
        if ($fitting === 'ELBOW' && $qualifier === '45') {
            return $this->unavailable('RADIUS_UNSPECIFIED');
        }
        if (($fitting === 'CAP' && $qualifier !== null)
            || ($fitting === 'ELBOW' && ! in_array($qualifier, ['LONG_RADIUS_90', 'LONG_RADIUS_45', 'SHORT_RADIUS_90', 'LONG_RADIUS_180', 'SHORT_RADIUS_180', 'THREE_D_90', 'THREE_D_45', 'REDUCING'], true))
            || ($fitting === 'TEE' && ! in_array($qualifier, ['STRAIGHT', 'EQUAL', 'REDUCING'], true))
            || ($fitting === 'REDUCER' && ! in_array($qualifier, ['CONCENTRIC', 'ECCENTRIC'], true))
            || ($fitting === 'STUB_END' && ! in_array($qualifier, ['LONG_PATTERN', 'SHORT_PATTERN'], true))) {
            return $this->unavailable('QUALIFIER_NOT_COVERED');
        }
        $size = $this->pipe->resolveLabel((string) $this->npsValue($nps));
        if ($size === null) {
            return $this->unavailable('REFERENCE_SIZE_NOT_LOADED');
        }
        // Reducing tee/elbow requires a second (branch/small) size.
        if (($fitting === 'TEE' || $fitting === 'ELBOW') && $qualifier === 'REDUCING') {
            if ($branchNps === null || trim($branchNps) === '') {
                return $this->unavailable('BRANCH_SIZE_REQUIRED');
            }

            $branchSize = $this->pipe->resolveLabel((string) $this->npsValue($branchNps));
            if ($branchSize === null) {
                return $this->unavailable('REFERENCE_SIZE_NOT_LOADED');
            }
            if ($branchSize->npsDecimal >= $size->npsDecimal) {
                return $this->unavailable('BRANCH_NOT_SMALLER_THAN_RUN');
            }
            $row = $this->index[$this->keyPair($fitting, $qualifier, $size->dn, $branchSize->dn)] ?? null;
        } else {
            $row = $this->index[$this->key($fitting, $qualifier, $size->dn)] ?? null;
        }
        if ($row === null) {
            return $this->unavailable('REFERENCE_DATA_NOT_LOADED');
        }

        $selection = null;
        if ($fitting === 'CAP') {
            if ($row['requiresManufacturerAgreement']) {
                return $this->unavailable('CAP_MANUFACTURER_AGREEMENT_REQUIRED');
            }
            if ($capWallThicknessMm === null) {
                return $this->unavailable('CAP_THICKNESS_REQUIRED');
            }
            if (! $this->positiveNumber($capWallThicknessMm)) {
                return $this->unavailable('CAP_THICKNESS_INVALID');
            }
            // Do not round the input across the boundary. Equality belongs to E.
            // Work on a copy; selecting E1 must not mutate the memoised E row.
            $useE1 = $capWallThicknessMm > $row['limitingWallThicknessMm'];
            $selection = [
                'wallThicknessMm' => $capWallThicknessMm,
                'limitingWallThicknessMm' => $row['limitingWallThicknessMm'],
                'tabulatedEMm' => $row['mm'],
                'sourceNote' => $useE1 ? '(2)' : '(1)',
            ];
            if ($useE1) {
                $row['symbol'] = 'E1';
                $row['mm'] = $row['e1Mm'];
            }
        }

        return ['status' => 'AVAILABLE', 'reason' => null, 'row' => $row,
            'source' => $this->source(), 'selection' => $selection];
    }

    public function unavailable(string $reason): array
    {
        return ['status' => 'UNAVAILABLE', 'reason' => $reason, 'row' => null, 'source' => $this->source()];
    }

    /** Provenance accompanies both positive and negative lookup results. */
    public function source(): array
    {
        $this->load();

        return array_intersect_key($this->pack, array_flip([
            'refId', 'version', 'source', 'standard', 'units', 'verified', 'readOn', 'sizeRange',
        ]));
    }

    private function key(string $fitting, ?string $qualifier, int $dn): string
    {
        return $fitting.'|'.($qualifier ?? '').'|'.$dn;
    }

    private function keyPair(string $fitting, ?string $qualifier, int $runDn, int $branchDn): string
    {
        return $fitting.'|'.($qualifier ?? '').'|'.$runDn.'|'.$branchDn;
    }

    private function load(): void
    {
        if ($this->pack !== null) {
            return;
        }
        $path = $this->refDir.'/fitting-dimensions.ref.json';
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Fitting dimension reference pack is missing or unreadable.');
        }
        $pack = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($pack)
            || ($pack['refId'] ?? null) !== 'fitting-dimensions'
            || ($pack['units']['length'] ?? null) !== 'mm'
            || ($pack['standard']['code'] ?? null) !== 'B16.9'
            || ($pack['sizeRange']['minNps'] ?? null) !== 0.5
            || ($pack['sizeRange']['maxNps'] ?? null) !== 48
            || ($pack['sizeRange']['outsideRangePolicy'] ?? null) !== 'PROJECT_SPEC_REQUIRED'
            || ! is_int($pack['standard']['editionYear'] ?? null)
            || ! is_array($pack['standard']['sourceTables'] ?? null)
            || ! is_bool($pack['verified'] ?? null)
            || ! is_string($pack['source'] ?? null)
            || ! is_string($pack['version'] ?? null)
            || ! is_string($pack['readOn'] ?? null)
            || ! is_array($pack['dimensions'] ?? null)
            || ! array_is_list($pack['dimensions']) || $pack['dimensions'] === []) {
            throw new RuntimeException('Invalid fitting dimension reference metadata.');
        }
        $index = [];
        foreach ($pack['dimensions'] as $row) {
            if (! is_array($row) || ! array_key_exists('qualifier', $row)
                || ! is_string($row['nps'] ?? null) || ! is_int($row['dn'] ?? null)) {
                throw new RuntimeException('Invalid fitting dimension row.');
            }
            $definition = match ([$row['fitting'] ?? null, $row['qualifier']]) {
                ['ELBOW', 'LONG_RADIUS_90'] => ['CENTRE_TO_END', 'A', 'Table 6.1-1'],
                ['ELBOW', 'LONG_RADIUS_45'] => ['CENTRE_TO_END', 'B', 'Table 6.1-1'],
                ['ELBOW', 'SHORT_RADIUS_90'] => ['CENTRE_TO_END', 'A', 'Table 6.1-4'],
                ['ELBOW', 'LONG_RADIUS_180'] => ['CENTRE_TO_CENTRE', 'O', 'Table 6.1-3'],
                ['ELBOW', 'SHORT_RADIUS_180'] => ['CENTRE_TO_CENTRE', 'O', 'Table 6.1-5'],
                ['ELBOW', 'THREE_D_90'] => ['CENTRE_TO_END', 'A', 'Table 6.1-6'],
                ['ELBOW', 'THREE_D_45'] => ['CENTRE_TO_END', 'B', 'Table 6.1-6'],
                ['ELBOW', 'REDUCING'] => ['CENTRE_TO_END', 'A', 'Table 6.1-2'],
                ['CAP', null] => ['LENGTH', 'E', 'Table 6.1-10'],
                ['TEE', 'STRAIGHT'] => ['CENTRE_TO_END', 'C', 'Table 6.1-7'],
                ['TEE', 'EQUAL'] => ['CENTRE_TO_END', 'C', 'Table 6.1-7'],
                ['TEE', 'REDUCING'] => ['CENTRE_TO_END', 'C', 'Table 6.1-8'],
                ['REDUCER', 'CONCENTRIC'] => ['LENGTH', 'H', 'Table 6.1-11'],
                ['REDUCER', 'ECCENTRIC'] => ['LENGTH', 'H', 'Table 6.1-11'],
                ['STUB_END', 'LONG_PATTERN'] => ['LENGTH', 'F', 'Table 6.1-9'],
                ['STUB_END', 'SHORT_PATTERN'] => ['LENGTH', 'F', 'Table 6.1-9'],
                default => null,
            };
            $size = $this->pipe->resolveLabel($row['nps']);
            if ($definition === null
                || [$row['dimension'] ?? null, $row['symbol'] ?? null, $row['sourceTable'] ?? null] !== $definition
                || ! in_array($row['sourceTable'], $pack['standard']['sourceTables'], true)
                || $size === null || $size->dn !== $row['dn']
                || $this->sizeScope($row['nps']) !== 'WITHIN_STANDARD_RANGE'
                || ! $this->positiveNumber($row['odMm'] ?? null)
                || abs($size->odMm - $row['odMm']) > 0.11
                || ! $this->positiveNumber($row['mm'] ?? null)) {
                throw new RuntimeException('Inconsistent fitting dimension row.');
            }
            if ($row['fitting'] === 'TEE') {
                if (! $this->positiveNumber($row['branchCentreToEndMm'] ?? null)
                    || ($row['branchSymbol'] ?? null) !== 'M') {
                    throw new RuntimeException('Incomplete or inconsistent tee branch dimension.');
                }
                if (($row['qualifier'] ?? null) === 'REDUCING') {
                    if (! is_string($row['branchNps'] ?? null) || ! is_int($row['branchDn'] ?? null) || ! $this->positiveNumber($row['branchOdMm'] ?? null)) {
                        throw new RuntimeException('Incomplete reducing tee branch identity.');
                    }
                    $branchSize = $this->pipe->resolveLabel($row['branchNps']);
                    if ($branchSize === null || $branchSize->dn !== $row['branchDn'] || abs($branchSize->odMm - $row['branchOdMm']) > 0.25 || $branchSize->dn >= $size->dn) {
                        throw new RuntimeException('Inconsistent reducing tee branch identity.');
                    }
                    if (($row['sourceTable'] ?? null) !== 'Table 6.1-8') {
                        throw new RuntimeException('Reducing tee must be Table 6.1-8.');
                    }

                } else {
                    if (array_key_exists('branchNps', $row) || array_key_exists('branchDn', $row) || array_key_exists('branchOdMm', $row)) {
                        throw new RuntimeException('Branch identity fields on straight tee.');
                    }
                    if (($row['sourceTable'] ?? null) !== 'Table 6.1-7') {
                        throw new RuntimeException('Straight tee must be Table 6.1-7.');
                    }
                }
            } elseif (($row['fitting'] ?? null) === 'ELBOW' && ($row['qualifier'] ?? null) === 'REDUCING') {
                if (! is_string($row['branchNps'] ?? null) || ! is_int($row['branchDn'] ?? null) || ! $this->positiveNumber($row['branchOdMm'] ?? null)) {
                    throw new RuntimeException('Incomplete reducing elbow branch identity.');
                }
                $branchSize = $this->pipe->resolveLabel($row['branchNps']);
                if ($branchSize === null || $branchSize->dn !== $row['branchDn'] || abs($branchSize->odMm - $row['branchOdMm']) > 0.25 || $branchSize->dn >= $size->dn) {
                    throw new RuntimeException('Inconsistent reducing elbow branch identity.');
                }
                if (($row['sourceTable'] ?? null) !== 'Table 6.1-2') {
                    throw new RuntimeException('Reducing elbow must be Table 6.1-2.');
                }
                if (array_key_exists('branchCentreToEndMm', $row) || array_key_exists('branchSymbol', $row)) {
                    throw new RuntimeException('Branch centre fields on elbow.');
                }
            } elseif (array_key_exists('branchCentreToEndMm', $row) || array_key_exists('branchSymbol', $row) || array_key_exists('branchNps', $row) || array_key_exists('branchDn', $row) || array_key_exists('branchOdMm', $row)) {
                throw new RuntimeException('Branch dimension fields on a non-tee/non-elbow-reducing row.');
            }
            if ($row['fitting'] === 'CAP') {
                if ($size->npsDecimal <= 24) {
                    if (($row['requiresManufacturerAgreement'] ?? null) !== false
                        || ! $this->positiveNumber($row['limitingWallThicknessMm'] ?? null)
                        || ! $this->positiveNumber($row['e1Mm'] ?? null)
                        || $row['e1Mm'] < $row['mm']) {
                        throw new RuntimeException('Incomplete or inconsistent cap applicability.');
                    }
                } elseif (($row['requiresManufacturerAgreement'] ?? null) !== true
                    || ! array_key_exists('limitingWallThicknessMm', $row)
                    || ! array_key_exists('e1Mm', $row)
                    || $row['limitingWallThicknessMm'] !== null || $row['e1Mm'] !== null) {
                    throw new RuntimeException('Large cap requires agreement, not invented threshold/E1.');
                }
            } elseif (array_key_exists('limitingWallThicknessMm', $row) || array_key_exists('e1Mm', $row)
                || array_key_exists('requiresManufacturerAgreement', $row)) {
                throw new RuntimeException('Cap applicability fields on a non-cap row.');
            }
            # ELBOW returns (CENTRE_TO_CENTRE) carry backToFaceKmm
            if (($row['fitting'] ?? null) === 'ELBOW' && ($row['dimension'] ?? null) === 'CENTRE_TO_CENTRE') {
                if (! $this->positiveNumber($row['backToFaceKmm'] ?? null)) {
                    throw new RuntimeException('ELBOW return backToFaceKmm missing or invalid.');
                }
                if (($row['qualifier'] ?? null) === 'LONG_RADIUS_180' && ($row['sourceTable'] ?? null) !== 'Table 6.1-3') {
                    throw new RuntimeException('LONG_RADIUS_180 must be Table 6.1-3.');
                }
                if (($row['qualifier'] ?? null) === 'SHORT_RADIUS_180' && ($row['sourceTable'] ?? null) !== 'Table 6.1-5') {
                    throw new RuntimeException('SHORT_RADIUS_180 must be Table 6.1-5.');
                }
            } elseif (array_key_exists('backToFaceKmm', $row)) {
                throw new RuntimeException('backToFaceKmm on non-return row.');
            }
            # STUB_END carries barrel and lap fields
            if (($row['fitting'] ?? null) === 'STUB_END') {
                foreach (['barrelOdMaxMm','barrelOdMinMm','filletRmm','lapDiaGmm'] as $field) {
                    if (! $this->positiveNumber($row[$field] ?? null)) {
                        throw new RuntimeException('STUB_END field '.$field.' missing or invalid.');
                    }
                }
                if ($row['barrelOdMinMm'] >= $row['barrelOdMaxMm']) {
                    throw new RuntimeException('STUB_END barrel min >= max.');
                }
                if (($row['sourceTable'] ?? null) !== 'Table 6.1-9') {
                    throw new RuntimeException('STUB_END must be Table 6.1-9.');
                }
                if (! in_array($row['dimension'] ?? null, ['LENGTH'], true) || ($row['symbol'] ?? null) !== 'F') {
                    throw new RuntimeException('STUB_END must be LENGTH F.');
                }
            } elseif (array_key_exists('barrelOdMaxMm', $row) || array_key_exists('barrelOdMinMm', $row) || array_key_exists('filletRmm', $row) || array_key_exists('lapDiaGmm', $row)) {
                throw new RuntimeException('Stub fields on non-STUB_END row.');
            }
            if ((($row['fitting'] ?? null) === 'TEE' || ($row['fitting'] ?? null) === 'ELBOW') && ($row['qualifier'] ?? null) === 'REDUCING') {
                $key = $this->keyPair($row['fitting'], $row['qualifier'], $row['dn'], $row['branchDn']);
            } else {
                $key = $this->key($row['fitting'], $row['qualifier'], $row['dn']);
            }
            if (isset($index[$key])) {
                throw new RuntimeException('Duplicate fitting dimension key.');
            }
            $index[$key] = $row;
        }
        // Publish only after the whole pack validates; a failure cannot cache partial data.
        $this->index = $index;
        $this->pack = $pack;
    }

    private function positiveNumber(mixed $value): bool
    {
        return (is_int($value) || is_float($value)) && is_finite((float) $value) && $value > 0;
    }
}
