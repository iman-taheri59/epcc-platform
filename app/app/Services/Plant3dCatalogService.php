<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Reference\FittingDimensions;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Synthetic Plant 3D catalog: download + read-only verification.
 *
 * Rotation in EPCC does NOT require CTPL/PCAT — it uses fitting-dimensions v1.6.0
 * directly. This service only exposes a versioned synthetic artifact derived 1:1
 * from that pack and verifies an uploaded external catalog against it without
 * mutating any geometry.
 */
final class Plant3dCatalogService
{
    public const CATALOG_ID = 'EPCC_B16.9-2018_SYNTHETIC_PLANT3D_V1';

    public const SYNTHETIC_JSON = 'standards-packs/plant3d/B16.9-2018-EPCC-Synthetic-Catalog.json';

    public const SYNTHETIC_CSV = 'standards-packs/plant3d/B16.9-2018-EPCC-Synthetic-Spec.pcat.csv';

    public function __construct(
        private readonly FittingDimensions $fittingDimensions,
    ) {}

    /** @return array{path:string,filename:string,mime:string} */
    public function syntheticJson(): array
    {
        $path = $this->resolvePackPath(self::SYNTHETIC_JSON);
        if (! is_file($path)) {
            throw new InvalidArgumentException('Synthetic Plant 3D JSON catalog is not available.');
        }

        return ['path' => $path, 'filename' => 'B16.9-2018-EPCC-Synthetic-Catalog.json', 'mime' => 'application/json'];
    }

    /** @return array{path:string,filename:string,mime:string} */
    public function syntheticCsv(): array
    {
        $path = $this->resolvePackPath(self::SYNTHETIC_CSV);
        if (! is_file($path)) {
            throw new InvalidArgumentException('Synthetic Plant 3D PCAT CSV is not available.');
        }

        return ['path' => $path, 'filename' => 'B16.9-2018-EPCC-Synthetic-Spec.pcat.csv', 'mime' => 'text/csv'];
    }

    private function resolvePackPath(string $relative): string
    {
        // $relative is like 'standards-packs/...' from repo root.
        // In Laravel app/ context base_path is app/, so repo root is base_path('../'.$relative).
        // In plain PHPUnit (no app booted) fallback to dirname traversal.
        if (function_exists('base_path')) {
            try {
                $candidate = base_path('../' . $relative);
                if (is_string($candidate) && $candidate !== '') {
                    return $candidate;
                }
            } catch (\Throwable $e) {
                // fall through to filesystem fallback
            }
        }

        // Fallback: Service is at app/app/Services -> 3 levels up is repo root.
        return dirname(__DIR__, 3) . '/' . $relative;
    }

    /**
     * Verify an uploaded external catalog against the pinned v1.6.0 reference.
     * Never writes, never mutates geometry — read-only audit.
     *
     * @return array{status:string,reason:string,details:array<string,mixed>}
     */
    public function verify(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $originalName = (string) $file->getClientOriginalName();
        $contents = (string) file_get_contents((string) $file->getRealPath());

        if ($contents === '') {
            return ['status' => 'MISMATCH', 'reason' => 'EMPTY_FILE', 'details' => ['filename' => $originalName]];
        }

        // Try JSON first
        $decoded = json_decode($contents, true);
        if (is_array($decoded)) {
            return $this->verifyJson($decoded, $originalName, $extension);
        }

        // Try CSV
        if (str_contains($contents, 'Table,') || $extension === 'csv') {
            return $this->verifyCsv($contents, $originalName);
        }

        // Binary CTPL/PCAT (Autodesk proprietary) — cannot parse without Plant 3D SDK
        return [
            'status' => 'UNASSESSED',
            'reason' => 'BINARY_CTPL_NOT_PARSED',
            'details' => [
                'filename' => $originalName,
                'extension' => $extension,
                'hint' => 'Upload the synthetic JSON or PCAT CSV exported from Plant 3D Catalog Editor, or use the Download buttons to obtain the EPCC synthetic catalog. Binary *.ctpl/*.pcat requires Autodesk Plant 3D tooling to parse.',
                'reference' => $this->referenceFingerprint(),
            ],
        ];
    }

    /** @return array{status:string,reason:string,details:array<string,mixed>} */
    private function verifyJson(array $decoded, string $filename, string $extension): array
    {
        $ref = $this->referenceFingerprint();

        // Synthetic catalog shape: has catalogId + profiles
        if (isset($decoded['catalogId'], $decoded['profiles']) && is_array($decoded['profiles'])) {
            $uploadedCount = 0;
            foreach ($decoded['profiles'] as $rows) {
                if (is_array($rows)) {
                    $uploadedCount += count($rows);
                }
            }
            $match = $uploadedCount === $ref['dims'] && ($decoded['catalogId'] ?? null) === self::CATALOG_ID;

            return [
                'status' => $match ? 'MATCH' : 'MISMATCH',
                'reason' => $match ? 'SYNTHETIC_JSON_MATCH' : 'SYNTHETIC_JSON_MISMATCH',
                'details' => [
                    'filename' => $filename,
                    'extension' => $extension,
                    'uploadedDims' => $uploadedCount,
                    'referenceDims' => $ref['dims'],
                    'referenceVersion' => $ref['version'],
                    'referenceTables' => $ref['tables'],
                    'catalogId' => $decoded['catalogId'] ?? null,
                ],
            ];
        }

        // Raw fitting-dimensions shape
        if (isset($decoded['dimensions']) && is_array($decoded['dimensions'])) {
            $uploadedCount = count($decoded['dimensions']);
            $match = $uploadedCount === $ref['dims'];

            return [
                'status' => $match ? 'MATCH' : 'MISMATCH',
                'reason' => $match ? 'FITTING_DIMENSIONS_MATCH' : 'FITTING_DIMENSIONS_MISMATCH',
                'details' => [
                    'filename' => $filename,
                    'extension' => $extension,
                    'uploadedDims' => $uploadedCount,
                    'referenceDims' => $ref['dims'],
                    'referenceVersion' => $ref['version'],
                ],
            ];
        }

        return [
            'status' => 'MISMATCH',
            'reason' => 'JSON_SHAPE_UNRECOGNIZED',
            'details' => ['filename' => $filename, 'extension' => $extension, 'reference' => $ref],
        ];
    }

    /** @return array{status:string,reason:string,details:array<string,mixed>} */
    private function verifyCsv(string $contents, string $filename): array
    {
        $ref = $this->referenceFingerprint();
        $lines = array_filter(array_map('trim', explode("\n", $contents)));
        // Subtract header if present
        $hasHeader = str_starts_with(strtolower((string) ($lines[array_key_first($lines)] ?? '')), 'table,');
        $rowCount = count($lines) - ($hasHeader ? 1 : 0);

        $match = $rowCount === $ref['dims'];

        return [
            'status' => $match ? 'MATCH' : 'MISMATCH',
            'reason' => $match ? 'PCAT_CSV_MATCH' : 'PCAT_CSV_MISMATCH',
            'details' => [
                'filename' => $filename,
                'uploadedRows' => $rowCount,
                'referenceDims' => $ref['dims'],
                'referenceVersion' => $ref['version'],
                'hasHeader' => $hasHeader,
            ],
        ];
    }

    /** @return array{version:string,dims:int,tables:list<string>} */
    private function referenceFingerprint(): array
    {
        // Derive from the live reference pack, not hardcoded
        $packPath = $this->resolvePackPath('standards-packs/reference/fitting-dimensions.ref.json');
        $pack = json_decode((string) file_get_contents($packPath), true);
        $tables = $pack['standard']['sourceTables'] ?? [];

        return [
            'version' => (string) ($pack['version'] ?? 'unknown'),
            'dims' => is_array($pack['dimensions'] ?? null) ? count($pack['dimensions']) : 0,
            'tables' => array_values($tables),
        ];
    }
}
