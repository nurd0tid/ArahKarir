<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FinalizeMediaUploadRequest;
use App\Http\Requests\Admin\IssueMediaUploadSignatureRequest;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\Media\CloudinaryUploadFinalizer;
use App\Services\Media\CloudinaryUploadSigner;
use Illuminate\Http\JsonResponse;

final class MediaUploadController extends Controller
{
    public function signature(IssueMediaUploadSignatureRequest $request, CloudinaryUploadSigner $signer, ApiResponse $api): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);
        $data = $request->validated();
        $signed = $signer->issue(
            $actor,
            (string) $data['purpose'],
            (string) $data['mime_type'],
            (int) $data['bytes'],
            (string) $data['original_filename'],
        );

        return $api->success($request, 'MEDIA_UPLOAD_SIGNATURE_ISSUED', 'Signature upload media diterbitkan.', [
            'asset_id' => (string) $signed['asset']->public_id,
            'upload_url' => $signed['upload_url'],
            'upload_parameters' => $signed['upload_parameters'],
            'expires_at' => $signed['expires_at'],
        ], 201);
    }

    public function finalize(FinalizeMediaUploadRequest $request, CloudinaryUploadFinalizer $finalizer, ApiResponse $api): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);
        $data = $request->validated();
        $asset = $finalizer->finalize(
            $actor,
            (string) $data['asset_id'],
            (string) $data['public_id'],
            (int) $data['version'],
            (string) $data['signature'],
        );

        return $api->success($request, 'MEDIA_UPLOAD_FINALIZED', 'Metadata media tersimpan.', [
            'asset_id' => (string) $asset->public_id,
            'resource_type' => (string) $asset->resource_type,
            'delivery_type' => (string) $asset->delivery_type,
            'visibility' => (string) $asset->visibility,
            'mime_type' => (string) $asset->mime_type,
            'bytes' => (int) $asset->bytes,
            'status' => (string) $asset->status,
        ]);
    }
}
