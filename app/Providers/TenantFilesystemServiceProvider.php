<?php

namespace App\Providers;

use App\Settings\FilesSettings;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\AwsS3V3\AwsS3V3Adapter;
use Illuminate\Filesystem\FilesystemAdapter;

class TenantFilesystemServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->app->singleton('tenant.filesystem.disk', function () {
            try {
                $settings = app(FilesSettings::class);
                if ($settings->have_custom_disk) {
                    $config = json_decode($settings->custom_disk_config, true);

                    if (is_array($config) && isset($config['key'], $config['secret'], $config['region'], $config['bucket'], $config['endpoint'])) {
                        // Add tenant-specific path if in tenant context
                        if (tenancy()->initialized) {
                            $config['root'] = 'tenant-' . tenant()->getTenantKey();
                        }

                        // Configure the tenant disk with necessary url support
                        Config::set('filesystems.disks.tenant', array_merge($config, [
                            'driver' => 's3',
                            'use_path_style_endpoint' => true,
                            'throw' => false,
                            'visibility' => 'public',
                            'url' => $config['endpoint'] . '/' . $config['bucket'],
                        ]));

                        return 'tenant';
                    }
                }
            } catch (\Exception $e) {
                Log::error('Failed to configure tenant disk: ' . $e->getMessage());
            }

            return 'public';
        });

        // Configure S3 driver
        Storage::extend('s3', function ($app, $config) {
            $s3Client = new \Aws\S3\S3Client([
                'credentials' => [
                    'key'    => $config['key'],
                    'secret' => $config['secret'],
                ],
                'region'   => $config['region'],
                'version'  => 'latest',
                'endpoint' => $config['endpoint'],
                'use_path_style_endpoint' => $config['use_path_style_endpoint'] ?? true,
                'bucket_endpoint' => false,
            ]);

            $adapter = new AwsS3V3Adapter(
                $s3Client,
                $config['bucket'],
                $config['root'] ?? '',
                null,
                null,
                $config['options'] ?? []
            );

            $driver = new \League\Flysystem\Filesystem($adapter, [
                'visibility' => $config['visibility'] ?? 'public'
            ]);

            return new FilesystemAdapter($driver, $adapter, array_merge($config, [
                'client' => $s3Client,
            ]));
        });
    }
}
