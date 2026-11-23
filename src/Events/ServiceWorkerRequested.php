<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Events;

use Illuminate\Http\Request;

final readonly class ServiceWorkerRequested
{
    public function __construct(
        public Request $request,
        public string $path,
        public string $url,
    ) {}
}
