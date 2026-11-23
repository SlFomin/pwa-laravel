<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Events;

use Illuminate\Http\Request;
use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;

final readonly class ManifestResolved
{
    public function __construct(
        public Request $request,
        public ManifestBuilder $manifest,
    ) {}
}
