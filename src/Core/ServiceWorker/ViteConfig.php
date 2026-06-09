<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\ServiceWorker;

/**
 * Framework-agnostic snapshot of the Vite build locations used by the
 * service-worker subsystem. Built by the Laravel service provider from
 * `config('pwa.vite.*')`.
 */
final readonly class ViteConfig
{
    public function __construct(
        public ?string $manifestPath = null,
        public string $baseUrl = '/build/',
        public string $buildPath = '',
    ) {}
}
