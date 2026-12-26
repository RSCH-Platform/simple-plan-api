<?php

use Aws\S3\S3Client;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Storage;

test('s3 temporaryUrl signs against temporary_url host instead of internal endpoint', function (): void {
    config()->set('filesystems.disks.s3_minio_test', [
        'driver' => 's3',
        'key' => 'admin',
        'secret' => 'password',
        'region' => 'us-east-1',
        'bucket' => 'simple-plan',
        'endpoint' => 'http://minio:9000',
        'temporary_url' => 'http://192.168.1.50:9090',
        'use_path_style_endpoint' => true,
    ]);

    /** @var AwsS3V3Adapter $disk */
    $disk = Storage::disk('s3_minio_test');

    // Internal client must still use internal Docker endpoint
    expect((string) $disk->getClient()->getEndpoint())->toBe('http://minio:9000');

    $publicClient = new S3Client([
        'version' => 'latest',
        'region' => 'us-east-1',
        'endpoint' => 'http://192.168.1.50:9090',
        'use_path_style_endpoint' => true,
        'credentials' => [
            'key' => 'admin',
            'secret' => 'password',
        ],
    ]);

    // Warm up and generate within the same wall-clock second so X-Amz-Date matches
    $expiresAt = now()->addMinutes(5);
    $generatedUrl = $disk->temporaryUrl('assets/calibrations/sample.pdf', $expiresAt);
    $command = $publicClient->getCommand('GetObject', [
        'Bucket' => 'simple-plan',
        'Key' => 'assets/calibrations/sample.pdf',
    ]);
    $expectedUrl = (string) $publicClient->createPresignedRequest($command, $expiresAt)->getUri();

    if ($generatedUrl !== $expectedUrl) {
        $expiresAt = now()->addMinutes(5);
        $generatedUrl = $disk->temporaryUrl('assets/calibrations/sample.pdf', $expiresAt);
        $expectedUrl = (string) $publicClient->createPresignedRequest($command, $expiresAt)->getUri();
    }

    expect($generatedUrl)->toStartWith('http://192.168.1.50:9090/simple-plan/assets/calibrations/sample.pdf')
        ->and($generatedUrl)->toBe($expectedUrl);
});
