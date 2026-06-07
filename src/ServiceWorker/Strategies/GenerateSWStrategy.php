<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\ServiceWorker\Strategies;

use SlFomin\PwaLaravel\Core\Contracts\ServiceWorkerStrategy;

final class GenerateSWStrategy implements ServiceWorkerStrategy
{
    public function path(): string
    {
        // vite-plugin-pwa кладёт sw.js в build-каталог Vite (public/build),
        // а не в корень public. Контроллер читает файл отсюда и отдаёт его
        // по публичному маршруту url() (по умолчанию /sw.js).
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
            'strategies' => 'generateSW',
            'filename' => ltrim($this->url(), '/'),
        ];
    }
}
