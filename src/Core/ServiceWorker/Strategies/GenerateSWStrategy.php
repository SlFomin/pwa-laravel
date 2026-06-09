<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\ServiceWorker\Strategies;

use SlFomin\PwaLaravel\Core\Contracts\ServiceWorkerStrategy;
use SlFomin\PwaLaravel\Core\ServiceWorker\ServiceWorkerConfig;
use SlFomin\PwaLaravel\Core\ServiceWorker\ViteConfig;

final class GenerateSWStrategy implements ServiceWorkerStrategy
{
    public function __construct(
        private readonly ServiceWorkerConfig $serviceWorker,
        private readonly ViteConfig $vite,
    ) {}

    public function path(): string
    {
        // vite-plugin-pwa кладёт sw.js в build-каталог Vite (public/build),
        // а не в корень public. Контроллер читает файл отсюда и отдаёт его
        // по публичному маршруту url() (по умолчанию /sw.js).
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
            'strategies' => 'generateSW',
            'filename' => ltrim($this->url(), '/'),
        ];
    }
}
