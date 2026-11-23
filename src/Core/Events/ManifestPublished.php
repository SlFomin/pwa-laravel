<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\Events;

use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;

final readonly class ManifestPublished
{
    public function __construct(
        public string $path,
        public ManifestBuilder $manifest,
        public int $bytes,
    ) {}
}
