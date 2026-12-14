<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DesignRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDesignDraftRequest;
use App\Http\Requests\StoreDesignRevisionRequest;
use App\Http\Resources\DesignRequestHistoryResource;
use App\Models\DesignRequest;
use App\Services\DesignNotificationService;
use App\Services\DesignWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class DesignWorkflowController extends Controller
{
    public function __construct(
        private readonly DesignWorkflowService $service,
        private readonly DesignNotificationService $notifications,
    ) {}

    public function history(DesignRequest $designRequest): DesignRequestHistoryResource
    {
        Gate::authorize('view', $designRequest);

        return new DesignRequestHistoryResource($this->service->loadHistory($designRequest));
    }

    public function storeDraft(StoreDesignDraftRequest $request, int|string $id): JsonResponse
    {
        $designRequest = DesignRequest::findOrFail($id);

        Gate::authorize('uploadDraft', $designRequest);

        $draft = $this->service->storeDraft(
            $designRequest,
            $request->file('file'),
            $request->input('notes'),
        );
        $this->notifications->draftUploaded($designRequest->refresh());

        return response()->json([
            'message' => 'Draft desain berhasil diunggah.',
            'data' => [
                ...$draft->toArray(),
                'url' => Storage::temporaryUrl(
                    $draft->file_object_key,
                    now()->addMinutes((int) config('filesystems.temporary_url_expiration_minutes', 5)),
                ),
            ],
        ], Response::HTTP_CREATED);
    }

    public function storeRevision(StoreDesignRevisionRequest $request, int|string $id): JsonResponse
    {
        $designRequest = DesignRequest::findOrFail($id);

        Gate::authorize('revise', $designRequest);

        $revision = $this->service->storeRevision(
            $designRequest,
            (string) $request->input('revision_note'),
        );
        $this->notifications->revisionRequested($designRequest->refresh());

        return response()->json([
            'message' => 'Revisi desain berhasil diajukan.',
            'data' => $revision,
        ], Response::HTTP_CREATED);
    }

    public function storeApproval(Request $request, int|string $id): JsonResponse
    {
        $designRequest = DesignRequest::findOrFail($id);

        Gate::authorize('approve', $designRequest);

        $isWaitingApproval = ($designRequest->status === DesignRequestStatus::MenungguPersetujuan)
            || in_array((string) ($designRequest->status?->value ?? $designRequest->status), [
                'menunggu_persetujuan',
                'MenungguPersetujuan',
            ], true);

        if (! $isWaitingApproval) {
            return response()->json([
                'message' => 'Hanya request desain berstatus MenungguPersetujuan yang dapat disetujui.',
            ], Response::HTTP_FORBIDDEN);
        }

        $this->service->approve($designRequest);
        $this->notifications->approved($designRequest->refresh());

        return response()->json([
            'message' => 'Request desain berhasil disetujui.',
        ], Response::HTTP_OK);
    }

    public function downloadFinal(Request $request, int|string $id): JsonResponse
    {
        $designRequest = DesignRequest::findOrFail($id);

        Gate::authorize('downloadFinal', $designRequest);

        $isCompleted = ($designRequest->status === DesignRequestStatus::Selesai)
            || in_array((string) ($designRequest->status?->value ?? $designRequest->status), [
                'selesai',
                'Selesai',
            ], true);

        if (! $isCompleted) {
            return response()->json([
                'message' => 'File final hanya dapat diunduh untuk request desain yang sudah selesai.',
            ], Response::HTTP_FORBIDDEN);
        }

        $url = $this->service->getFinalFileUrl($designRequest);
        $draft = $designRequest->drafts()->latest()->firstOrFail();

        return response()->json([
            'final_file_url' => $url,
            'file' => [
                'original_name' => $draft->file_original_name,
                'mime_type' => $draft->file_mime_type,
                'size' => $draft->file_size,
            ],
        ], Response::HTTP_OK);
    }
}
