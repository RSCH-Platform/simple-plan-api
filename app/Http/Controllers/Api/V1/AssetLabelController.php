<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Services\AssetLabelService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AssetLabelController extends Controller
{
    public function show(Request $request, Asset $asset, AssetLabelService $service): Response
    {
        Gate::authorize('printLabel', $asset);

        $validated = $request->validate([
            'format' => [
                'sometimes',
                'string',
                Rule::in(['html', 'png', 'pdf']),
            ],
            'width_mm' => ['sometimes', 'numeric', 'min:50', 'max:150'],
            'height_mm' => ['sometimes', 'numeric', 'min:25', 'max:100'],
        ], [
            'format.string' => 'Format label harus berupa teks.',
            'format.in' => 'Format label harus berupa html, png, atau pdf.',
            'width_mm.numeric' => 'Lebar label (mm) harus berupa angka.',
            'width_mm.min' => 'Lebar label tidak boleh kurang dari :min mm.',
            'width_mm.max' => 'Lebar label tidak boleh lebih dari :max mm.',
            'height_mm.numeric' => 'Tinggi label (mm) harus berupa angka.',
            'height_mm.min' => 'Tinggi label tidak boleh kurang dari :min mm.',
            'height_mm.max' => 'Tinggi label tidak boleh lebih dari :max mm.',
        ], [
            'format' => 'format label',
            'width_mm' => 'lebar label (mm)',
            'height_mm' => 'tinggi label (mm)',
        ]);

        $format = $validated['format'] ?? 'html';
        $widthMm = (float) ($validated['width_mm'] ?? 50);
        $heightMm = (float) ($validated['height_mm'] ?? 60);

        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($format === 'png') {
            return response(
                $service->generatePng($asset, $widthMm, $heightMm),
                200,
                array_merge($headers, [
                    'Content-Type' => 'image/png',
                    'Content-Disposition' => 'attachment; filename="asset-label-'
                        .$asset->asset_uid.'.png"',
                ])
            );
        }

        if ($format === 'pdf') {
            return response(
                $service->generatePdf($asset, $widthMm, $heightMm),
                200,
                array_merge($headers, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="asset-label-'
                        .$asset->asset_uid.'.pdf"',
                ])
            );
        }

        return response(
            $service->renderHtml($asset, $widthMm, $heightMm),
            200,
            array_merge($headers, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Content-Disposition' => 'inline',
            ])
        );
    }
}
