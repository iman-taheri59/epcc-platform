<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Plant3dCatalogService;
use App\Support\Reference\FittingDimensions;
use App\Support\Reference\PipeReference;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

final class Plant3dCatalogServiceTest extends TestCase
{
    private function service(): Plant3dCatalogService
    {
        // FittingDimensions is file-backed; use the real reference dir
        $refDir = dirname(__DIR__, 3) . '/standards-packs/reference';
        $pipe = new PipeReference($refDir);
        $fitting = new FittingDimensions($refDir, $pipe);

        return new Plant3dCatalogService($fitting);
    }

    public function test_synthetic_files_exist_and_verify_as_match(): void
    {
        $service = $this->service();

        $json = $service->syntheticJson();
        self::assertFileExists($json['path']);
        self::assertSame('B16.9-2018-EPCC-Synthetic-Catalog.json', $json['filename']);

        $csv = $service->syntheticCsv();
        self::assertFileExists($csv['path']);
        self::assertSame('B16.9-2018-EPCC-Synthetic-Spec.pcat.csv', $csv['filename']);

        // Verify the synthetic JSON as MATCH
        $uploadedJson = new UploadedFile($json['path'], $json['filename'], $json['mime'], null, true);
        $resultJson = $service->verify($uploadedJson);
        self::assertSame('MATCH', $resultJson['status']);
        self::assertSame('SYNTHETIC_JSON_MATCH', $resultJson['reason']);
        self::assertSame(628, $resultJson['details']['uploadedDims']);

        // Verify the synthetic CSV as MATCH
        $uploadedCsv = new UploadedFile($csv['path'], $csv['filename'], $csv['mime'], null, true);
        $resultCsv = $service->verify($uploadedCsv);
        self::assertSame('MATCH', $resultCsv['status']);
        self::assertSame('PCAT_CSV_MATCH', $resultCsv['reason']);
        self::assertSame(628, $resultCsv['details']['uploadedRows']);
    }

    public function test_truncated_csv_is_mismatch_and_binary_is_unassessed(): void
    {
        $service = $this->service();

        // Truncated CSV: 2 data rows only -> MISMATCH
        $tmp = tempnam(sys_get_temp_dir(), 'pcat_');
        file_put_contents($tmp, "Table,Fitting,Qualifier,NPS,BranchNPS,DN,BranchDN,OD_mm,BranchOD_mm,Symbol,Dimension,mm,SourceTable\nTable 6.1-1,ELBOW,90LR,6,,150,,168.3,,A,CENTRE_TO_END,229,Table 6.1-1\nTable 6.1-1,ELBOW,90LR,8,,200,,219.1,,A,CENTRE_TO_END,305,Table 6.1-1\n");
        $uploaded = new UploadedFile($tmp, 'truncated.pcat.csv', 'text/csv', null, true);
        $result = $service->verify($uploaded);
        self::assertSame('MISMATCH', $result['status']);
        self::assertSame('PCAT_CSV_MISMATCH', $result['reason']);
        @unlink($tmp);

        // Binary CTPL stub -> UNASSESSED
        $tmp2 = tempnam(sys_get_temp_dir(), 'ctpl_');
        file_put_contents($tmp2, "\x00\x01\x02 binary ctpl stub");
        $uploaded2 = new UploadedFile($tmp2, 'catalog.ctpl', 'application/octet-stream', null, true);
        $result2 = $service->verify($uploaded2);
        self::assertSame('UNASSESSED', $result2['status']);
        self::assertSame('BINARY_CTPL_NOT_PARSED', $result2['reason']);
        @unlink($tmp2);
    }

    public function test_empty_file_is_mismatch(): void
    {
        $service = $this->service();
        $tmp = tempnam(sys_get_temp_dir(), 'empty_');
        file_put_contents($tmp, '');
        $uploaded = new UploadedFile($tmp, 'empty.json', 'application/json', null, true);
        $result = $service->verify($uploaded);
        self::assertSame('MISMATCH', $result['status']);
        self::assertSame('EMPTY_FILE', $result['reason']);
        @unlink($tmp);
    }
}
