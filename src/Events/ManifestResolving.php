<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Events;

use Illuminate\Http\Request;

final readonly class ManifestResolving
{
    public function __construct(
        public Request $request,
    ) {}
}
