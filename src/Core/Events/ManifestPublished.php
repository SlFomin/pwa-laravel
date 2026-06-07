<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\Events;

use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;

final class ManifestPublished
{
    public function __construct(
        public readonly string $path,
        public readonly ManifestBuilder $manifest,
        public readonly int $bytes,
    ) {}
}
