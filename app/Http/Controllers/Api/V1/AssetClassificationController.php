<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetClassificationRequest;
use App\Http\Requests\UpdateAssetClassificationRequest;
use App\Models\AssetClassification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssetClassificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AssetClassification::class);
        $query = AssetClassification::query();

        if ($search = $request->string('search')->trim()->value()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->has('per_page') || $request->has('page')) {
            $perPage = min(max($request->integer('per_page', 15), 1), 100);

            return response()->json($query->paginate($perPage));
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(StoreAssetClassificationRequest $request): JsonResponse
    {
        $this->authorize('create', AssetClassification::class);
        $classification = AssetClassification::create($request->safe()->only(['name']));

        return response()->json([
            'data' => $classification,
            'message' => 'Klasifikasi aset berhasil ditambahkan.',
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $classification = AssetClassification::findOrFail($id);
        $this->authorize('view', $classification);

        return response()->json([
            'data' => $classification,
        ]);
    }

    public function update(UpdateAssetClassificationRequest $request, string $id): JsonResponse
    {
        $classification = AssetClassification::findOrFail($id);
        $this->authorize('update', $classification);
        $classification->update($request->safe()->only(['name']));

        return response()->json([
            'data' => $classification,
            'message' => 'Klasifikasi aset berhasil diperbarui.',
        ]);
    }
}
