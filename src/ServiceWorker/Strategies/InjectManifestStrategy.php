<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\ServiceWorker\Strategies;

use SlFomin\PwaLaravel\Core\Contracts\ServiceWorkerStrategy;

final class InjectManifestStrategy implements ServiceWorkerStrategy
{
    public function path(): string
    {
        // Итоговый sw.js (с впрыснутым precache-манифестом) vite-plugin-pwa
        // кладёт в build-каталог Vite (public/build), а не в корень public.
        $buildPath = config('pwa.vite.build_path', public_path('build'));

        return rtrim((string) $buildPath, '/').'/'.basename($this->url());
    }

    public function url(): string
    {
        return config('pwa.service_worker.url', '/sw.js');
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
