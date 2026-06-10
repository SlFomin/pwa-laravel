<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\Manifest;

/**
 * Framework-agnostic snapshot of icon-generation settings.
 *
 * Built by the Laravel service provider from `config('pwa.icons.*')` (the
 * maskable background falls back to the manifest background colour) and injected
 * into the icon generator so the implementation never reaches for `config()`.
 */
final readonly class IconGenerationConfig
{
    /**
     * @param  list<int>  $sizes
     * @param  list<int>  $maskableSizes
     * @param  list<int>  $faviconSizes
     */
    public function __construct(
        public array $sizes = [72, 96, 128, 144, 152, 192, 384, 512],
        public bool $generateMaskable = true,
        public array $maskableSizes = [192, 512],
        public float $maskablePadding = 0.1,
        public string $maskableBackground = '#ffffff',
        public bool $generateAppleTouch = true,
        public int $appleTouchSize = 180,
        public bool $generateFavicon = true,
        public array $faviconSizes = [16, 32],
        public int $quality = 90,
        public string $outputUrlPrefix = '/icons',
    ) {}
}
