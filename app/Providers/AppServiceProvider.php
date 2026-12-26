<?php

namespace App\Providers;

use App\Models\AssetClassification;
use App\Models\AssetItem;
use App\Models\AssetLocation;
use App\Policies\AssetMasterPolicy;
use App\Services\BackupArchiveStagingService;
use Aws\S3\S3Client;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Spatie\Backup\Events\BackupManifestWasCreated;
use Spatie\Backup\Events\BackupZipWasCreated;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(BackupArchiveStagingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerS3TemporaryUrlSigning();

        Gate::policy(AssetClassification::class, AssetMasterPolicy::class);
        Gate::policy(AssetLocation::class, AssetMasterPolicy::class);
        Gate::policy(AssetItem::class, AssetMasterPolicy::class);

        Event::listen(BackupManifestWasCreated::class, [BackupArchiveStagingService::class, 'stage']);
        Event::listen(BackupZipWasCreated::class, [BackupArchiveStagingService::class, 'verifyArchive']);

        ResetPassword::createUrlUsing(function (object $notifiable, string $token): string {
            $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
            $email = urlencode($notifiable->getEmailForPasswordReset());

            return "{$frontendUrl}/reset-password/{$token}?email={$email}";
        });

        VerifyEmail::createUrlUsing(fn (object $notifiable): string => URL::temporarySignedRoute(
            'api.v1.auth.email.verify',
            now()->addMinutes(config('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        ));
    }

    /**
     * Sign S3/MinIO presigned URLs directly against the public temporary_url endpoint
     * so the signed Host header matches the browser request instead of internal minio:9000.
     */
    private function registerS3TemporaryUrlSigning(): void
    {
        Storage::extend('s3', function (Application $app, array $config): AwsS3V3Adapter {
            $filesystem = $app->make('filesystem');
            $internal = $filesystem->createS3Driver($config);
            $temporaryUrl = isset($config['temporary_url']) ? trim((string) $config['temporary_url']) : '';

            if ($temporaryUrl === '' || $temporaryUrl === ($config['endpoint'] ?? '')) {
                return $internal;
            }

            $signingClientFactory = static fn (): S3Client => $filesystem->createS3Driver([
                ...$config,
                'endpoint' => $temporaryUrl,
                'temporary_url' => null,
            ])->getClient();

            return new class(
                $internal->getDriver(),
                $internal->getAdapter(),
                $internal->getConfig(),
                $internal->getClient(),
                $signingClientFactory,
            ) extends AwsS3V3Adapter {
                private ?S3Client $signingClient = null;

                /** @param \Closure(): S3Client $signingClientFactory */
                public function __construct(
                    $driver,
                    $adapter,
                    array $config,
                    S3Client $client,
                    private readonly \Closure $signingClientFactory,
                ) {
                    parent::__construct($driver, $adapter, $config, $client);
                }

                public function temporaryUrl($path, $expiration, array $options = [])
                {
                    $command = $this->signingClient()->getCommand('GetObject', array_merge([
                        'Bucket' => $this->config['bucket'],
                        'Key' => $this->prefixer->prefixPath($path),
                    ], $options));

                    return (string) $this->signingClient()
                        ->createPresignedRequest($command, $expiration, $options)
                        ->getUri();
                }

                public function temporaryUploadUrl($path, $expiration, array $options = [])
                {
                    $command = $this->signingClient()->getCommand('PutObject', array_merge([
                        'Bucket' => $this->config['bucket'],
                        'Key' => $this->prefixer->prefixPath($path),
                    ], $options));

                    $signedRequest = $this->signingClient()
                        ->createPresignedRequest($command, $expiration, $options);

                    return [
                        'url' => (string) $signedRequest->getUri(),
                        'headers' => $signedRequest->getHeaders(),
                    ];
                }

                private function signingClient(): S3Client
                {
                    return $this->signingClient ??= ($this->signingClientFactory)();
                }
            };
        });
    }
}
