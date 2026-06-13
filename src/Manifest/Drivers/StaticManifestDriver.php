<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Manifest\Drivers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use SlFomin\PwaLaravel\Contracts\ManifestDriver;
use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;

final class StaticManifestDriver implements ManifestDriver
{
    /**
     * @param  array<string, mixed>  $manifest  Секция manifest конкретного PWA (scope).
     */
    public function __construct(
        private readonly array $manifest = [],
    ) {}

    public function resolve(Request $request): ManifestBuilder
    {
        $path = $this->manifest['static_path'] ?? null;

        if (! is_string($path) || ! file_exists($path)) {
            return ManifestBuilder::make($this->data());
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return ManifestBuilder::make($this->data());
        }

        $data = json_decode($contents, true);
        if (! is_array($data)) {
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::warning('[PWA] manifest.webmanifest contains invalid JSON: '.json_last_error_msg(), [
                    'path' => $path,
                ]);
            }

            return ManifestBuilder::make($this->data());
        }

        return ManifestBuilder::make($data);
    }

    public function url(Request $request): string
    {
        $route = $this->manifest['route'] ?? '/manifest.webmanifest';

        return is_string($route) ? $route : '/manifest.webmanifest';
    }

    /**
     * @return array<string, string>
     */
    public function linkAttributes(Request $request): array
    {
        return [
            'rel' => 'manifest',
            'href' => $this->url($request),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        /** @var array<string, mixed> $data */
        $data = is_array($this->manifest['data'] ?? null) ? $this->manifest['data'] : [];

        return $data;
    }
}
