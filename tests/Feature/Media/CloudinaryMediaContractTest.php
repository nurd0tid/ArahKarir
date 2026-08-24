<?php

use App\Contracts\Media\ProtectedVideoUrlGenerator;
use App\Models\MediaAsset;
use App\Models\VideoLesson;
use App\Services\Media\CloudinaryProtectedVideoUrlGenerator;
use App\Services\Media\CloudinaryUploadPolicyResolver;
use Illuminate\Validation\ValidationException;

it('binds protected delivery to the Cloudinary implementation', function () {
    expect(app(ProtectedVideoUrlGenerator::class))->toBeInstanceOf(CloudinaryProtectedVideoUrlGenerator::class);
});

it('generates a short lived signed download URL without exposing the API secret', function () {
    config()->set('services.cloudinary', [
        'cloud_name' => 'demo-cloud',
        'api_key' => 'public-key',
        'api_secret' => 'server-only-secret',
    ]);
    config()->set('media.cloudinary.delivery_ttl_seconds', 300);
    $asset = new MediaAsset([
        'provider' => 'cloudinary',
        'purpose' => 'premium_video',
        'cloudinary_public_id' => 'career-learning/protected/videos/example',
        'resource_type' => 'video',
        'delivery_type' => 'authenticated',
        'format' => 'mp4',
        'mime_type' => 'video/mp4',
        'bytes' => 2048,
        'folder' => 'career-learning/protected/videos',
        'visibility' => 'protected',
        'status' => 'ready',
    ]);
    $video = new VideoLesson(['provider_asset_id' => $asset->cloudinary_public_id]);
    $video->setRelation('mediaAsset', $asset);

    $url = app(ProtectedVideoUrlGenerator::class)->temporaryUrl($video);
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)
        ->toStartWith('https://api.cloudinary.com/v1_1/demo-cloud/video/download?')
        ->toContain('signature=')
        ->not->toContain('server-only-secret')
        ->and((int) $query['expires_at'])->toBeBetween(now()->addSeconds(295)->timestamp, now()->addSeconds(305)->timestamp);
});

it('enforces MIME extension and size policy server side', function () {
    $resolver = app(CloudinaryUploadPolicyResolver::class);
    $policy = $resolver->resolve('premium_document');

    expect(fn () => $resolver->validateDeclaration($policy, 'text/html', 512, 'payload.html'))
        ->toThrow(ValidationException::class);
    expect(fn () => $resolver->validateDeclaration($policy, 'application/pdf', 30 * 1024 * 1024, 'notes.pdf'))
        ->toThrow(ValidationException::class);
    expect($resolver->validateDeclaration($policy, 'application/pdf', 1024, 'notes.pdf'))->toBe('pdf');
});

it('protects signed upload endpoints from anonymous access with the API envelope', function () {
    $this->postJson('/api/v1/admin/media/uploads/signature', [])->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED')
        ->assertJsonStructure(['success', 'code', 'message', 'data', 'errors', 'meta' => ['request_id', 'timestamp']]);
});
