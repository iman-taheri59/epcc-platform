<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Plant3dCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class Plant3dCatalogController extends Controller
{
    public function __construct(private readonly Plant3dCatalogService $catalogs) {}

    public function index(Request $request, string $projectCode): View
    {
        // Read-only verification page — no geometry mutation
        return view('plant3d.verify', [
            'projectCode' => $projectCode,
            'catalogId' => Plant3dCatalogService::CATALOG_ID,
            'jsonPath' => Plant3dCatalogService::SYNTHETIC_JSON,
            'csvPath' => Plant3dCatalogService::SYNTHETIC_CSV,
        ]);
    }

    public function downloadJson(string $projectCode): BinaryFileResponse
    {
        $file = $this->catalogs->syntheticJson();

        return response()->download($file['path'], $file['filename'], ['Content-Type' => $file['mime']]);
    }

    public function downloadCsv(string $projectCode): BinaryFileResponse
    {
        $file = $this->catalogs->syntheticCsv();

        return response()->download($file['path'], $file['filename'], ['Content-Type' => $file['mime']]);
    }

    public function verify(Request $request, string $projectCode): View
    {
        $request->validate([
            'catalog_file' => ['required', 'file', 'max:5120', 'mimes:json,csv,txt,ctpl,pcat,pspx'],
        ]);

        $result = $this->catalogs->verify($request->file('catalog_file'));

        return view('plant3d.verify', [
            'projectCode' => $projectCode,
            'catalogId' => Plant3dCatalogService::CATALOG_ID,
            'jsonPath' => Plant3dCatalogService::SYNTHETIC_JSON,
            'csvPath' => Plant3dCatalogService::SYNTHETIC_CSV,
            'result' => $result,
        ]);
    }
}
