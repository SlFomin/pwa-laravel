<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\ServiceWorker\Strategies;

use SlFomin\PwaLaravel\Core\Contracts\ServiceWorkerStrategy;
use SlFomin\PwaLaravel\Core\ServiceWorker\ServiceWorkerConfig;
use SlFomin\PwaLaravel\Core\ServiceWorker\ViteConfig;

final class InjectManifestStrategy implements ServiceWorkerStrategy
{
    public function __construct(
        private readonly ServiceWorkerConfig $serviceWorker,
        private readonly ViteConfig $vite,
    ) {}

    public function path(): string
    {
        // Итоговый sw.js (с впрыснутым precache-манифестом) vite-plugin-pwa
        // кладёт в build-каталог Vite (public/build), а не в корень public.
        return rtrim($this->vite->buildPath, '/').'/'.basename($this->url());
    }

    public function url(): string
    {
        return $this->serviceWorker->url;
    }

    public function exists(): bool
    {
        return file_exists($this->path());
    }

    public function viteOptions(): array
    {
        return [
            'strategies' => 'injectManifest',
            'srcDir' => 'resources/js',
            'filename' => 'sw.js',
        ];
    }
}
