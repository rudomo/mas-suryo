<?php

namespace App\Http\Controllers;

use App\Services\ScanLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScanLookupController extends Controller
{
    public function __invoke(Request $request, ScanLookupService $service): JsonResponse
    {
        $data = $request->validate(['kode' => ['required', 'string', 'max:100']]);

        return response()->json($service->cari($request->user(), $data['kode']));
    }
}
