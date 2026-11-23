<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\Events;

final readonly class IconsGenerated
{
    /**
     * @param  list<array{src: string, sizes: string, type: string, purpose?: string}>  $icons
     */
    public function __construct(
        public string $sourcePath,
        public string $outputPath,
        public array $icons,
    ) {}
}
