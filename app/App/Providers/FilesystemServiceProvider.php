<?php

namespace BookStack\App\Providers;

use Google\Cloud\Storage\StorageClient;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use League\Flysystem\Filesystem as Flysystem;
use League\Flysystem\GoogleCloudStorage\GoogleCloudStorageAdapter;

class FilesystemServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Storage::extend('gcs', function ($app, array $config) {
            if (empty($config['bucket'])) {
                throw new InvalidArgumentException('The Google Cloud Storage disk configuration requires a bucket name.');
            }

            $clientConfig = [];

            if (!empty($config['project_id'])) {
                $clientConfig['projectId'] = $config['project_id'];
            }

            if (!empty($config['key_file_path'])) {
                $clientConfig['keyFilePath'] = $config['key_file_path'];
            }

            if (!empty($config['key_file'])) {
                $decoded = json_decode($config['key_file'], true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                    $base64Decoded = base64_decode($config['key_file'], true);
                    if ($base64Decoded !== false) {
                        $decoded = json_decode($base64Decoded, true);
                    }
                }

                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $clientConfig['keyFile'] = $decoded;
                }
            }

            if (!empty($config['storage_api_uri'])) {
                $clientConfig['apiEndpoint'] = $config['storage_api_uri'];
            }

            $client = new StorageClient(array_filter(
                $clientConfig,
                static fn ($value) => $value !== null && $value !== ''
            ));

            $bucket = $client->bucket($config['bucket']);
            $prefix = trim((string) ($config['path_prefix'] ?? ''), '/');
            $adapter = new GoogleCloudStorageAdapter($bucket, $prefix === '' ? null : $prefix);

            $visibility = $config['visibility'] ?? 'public';
            $directoryVisibility = $config['directory_visibility'] ?? $visibility;

            $filesystem = new Flysystem($adapter, array_filter([
                'visibility' => $visibility,
                'directory_visibility' => $directoryVisibility,
            ]));

            return new FilesystemAdapter($filesystem, $adapter, $config);
        });
    }
}
