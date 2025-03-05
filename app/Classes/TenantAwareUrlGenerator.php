<?php

namespace App\Classes;

use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator;

class TenantAwareUrlGenerator extends DefaultUrlGenerator
{
    public function getUrl(): string
    {
        $disk = app('tenant.filesystem.disk');

        // Get the path relative to root and add tenant prefix
        $path = $this->getPathRelativeToRoot();
        $tenantPrefix = tenant() ? 'tenant-' . tenant()->getTenantKey() : 'central';
        $fullPath = $tenantPrefix . '/' . $path;

        // If using MinIO/S3
        if ($disk === 'tenant' && !empty($path)) {
            return $this->getS3Url($fullPath);
        }

        // Default to local storage URL
        return $this->getLocalUrl($fullPath);
    }

    protected function getS3Url(string $path): string
    {
        $config = config('filesystems.disks.tenant');

        if (!$config) {
            return $this->getLocalUrl($path);
        }

        $endpoint = rtrim($config['endpoint'], '/');
        $endpoint = preg_replace('#^https?://#', '', $endpoint);

        return "https://{$endpoint}/demo-tafra-ess/{$path}";
    }

    protected function getLocalUrl(string $path): string
    {
        if (empty($path)) {
            return '';
        }

        $host = $this->getHostWithFallback();
        return "https://{$host}/storage/{$path}";
    }

    protected function getHostWithFallback(): string
    {
        // First try: Get from current request
        if (request()->getHost()) {
            return request()->getHost();
        }

        // Second try: Get from tenant domains
        if (tenancy()->initialized && tenant()->domains) {
            $domain = tenant()->domains->first();
            if ($domain) {
                return $domain->domain;
            }
        }

        // Final fallback: Use APP_URL from config
        return parse_url(config('app.url'), PHP_URL_HOST);
    }
}
