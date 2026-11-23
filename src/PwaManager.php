<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use SlFomin\PwaLaravel\Contracts\ManifestDriver;
use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;
use SlFomin\PwaLaravel\Core\ServiceWorker\WorkerManager;
use SlFomin\PwaLaravel\Events\ManifestResolved;
use SlFomin\PwaLaravel\Events\ManifestResolving;

final readonly class PwaManager
{
    public function __construct(
        protected ManifestDriver $manifestDriver,
        protected WorkerManager $worker,
        protected Dispatcher $events,
    ) {}

    public function manifest(?Request $request = null): ManifestBuilder
    {
        $request ??= request();

        $this->events->dispatch(new ManifestResolving($request));

        $manifest = $this->manifestDriver->resolve($request);

        $this->events->dispatch(new ManifestResolved($request, $manifest));

        return $manifest;
    }

    public function manifestUrl(?Request $request = null): string
    {
        return $this->manifestDriver->url($request ?? request());
    }

    public function serviceWorkerUrl(): string
    {
        return $this->worker->registrationUrl();
    }

    public function worker(): WorkerManager
    {
        return $this->worker;
    }

    public function driver(): ManifestDriver
    {
        return $this->manifestDriver;
    }
}
