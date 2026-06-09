<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\ServiceWorker;

/**
 * Framework-agnostic snapshot of service-worker settings.
 *
 * Built by the Laravel service provider from `config('pwa.service_worker.*')`
 * and the resolved public path, then injected into the worker classes so the
 * core never reaches for `config()` / `public_path()` directly.
 */
final readonly class ServiceWorkerConfig
{
    public function __construct(
        public string $url = '/sw.js',
        public string $scope = '/',
        public string $registerType = 'autoUpdate',
        public bool $autoRegister = true,
        public bool $devEnabled = false,
        public string $publicPath = '',
    ) {}
}
