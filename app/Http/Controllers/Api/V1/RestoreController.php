<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateRestoreRequest;
use App\Http\Requests\ListRestoresRequest;
use App\Http\Resources\RestoreHistoryResource;
use App\Services\RestoreService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RestoreController extends Controller
{
    public function __construct(private readonly RestoreService $service) {}

    public function index(ListRestoresRequest $request): AnonymousResourceCollection
    {
        return RestoreHistoryResource::collection(
            $this->service->histories($request->validated(), $request->integer('per_page', 15))
        );
    }

    public function show(Request $request, int $id): RestoreHistoryResource|JsonResponse
    {
        abort_unless($request->user()->hasRole('super-admin'), Response::HTTP_FORBIDDEN);

        try {
            return new RestoreHistoryResource($this->service->history($id));
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Resource not found.'], Response::HTTP_NOT_FOUND);
        }
    }

    public function store(CreateRestoreRequest $request): JsonResponse
    {
        try {
            $history = $this->service->create(
                (int) $request->validated('backup_history_id'),
                (int) $request->user()->getAuthIdentifier(),
                $request->user()->name
            );
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Resource not found.'], Response::HTTP_NOT_FOUND);
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Gagal memasukkan restore ke antrean.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if ($history === null) {
            return response()->json(['message' => 'Masih ada operasi backup atau restore yang aktif.'], Response::HTTP_CONFLICT);
        }

        return response()->json([
            'message' => 'Restore berhasil dimasukkan ke antrean.',
            'data' => new RestoreHistoryResource($history),
        ], Response::HTTP_ACCEPTED);
    }
}
