<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Manifest\Drivers;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Http\Request;
use SlFomin\PwaLaravel\Contracts\ManifestDriver;
use SlFomin\PwaLaravel\Contracts\ManifestResolver;
use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;
use SlFomin\PwaLaravel\Core\Shortcuts\ShortcutDiscoverer;

final class DynamicManifestDriver implements ManifestDriver
{
    /**
     * @param  array<string, mixed>  $manifest  Секция manifest конкретного PWA (scope).
     */
    public function __construct(
        protected readonly ManifestResolver $resolver,
        protected readonly CacheFactory $cacheFactory,
        protected readonly ShortcutDiscoverer $shortcuts,
        protected readonly array $manifest = [],
        protected readonly bool $shortcutsEnabled = true,
    ) {}

    public function resolve(Request $request): ManifestBuilder
    {
        /** @var array<string, mixed> $data */
        $data = is_array($this->manifest['data'] ?? null) ? $this->manifest['data'] : [];
        $default = ManifestBuilder::make($data);

        /** @var array<string, mixed> $dynamic */
        $dynamic = is_array($this->manifest['dynamic'] ?? null) ? $this->manifest['dynamic'] : [];

        if (! (bool) ($dynamic['cache'] ?? true)) {
            return $this->injectShortcuts($this->resolver->resolve($request, $default));
        }

        $cacheKey = $this->resolver->cacheKey($request);
        if ($cacheKey === null) {
            return $this->injectShortcuts($this->resolver->resolve($request, $default));
        }

        $fullKey = (string) ($dynamic['cache_key_prefix'] ?? 'pwa.manifest.').$cacheKey;
        $ttl = (int) ($dynamic['cache_ttl'] ?? 3600);
        $store = is_string($s = $dynamic['cache_store'] ?? null) ? $s : null;

        return $this->cacheFactory->store($store)->remember(
            $fullKey,
            $ttl,
            fn (): ManifestBuilder => $this->injectShortcuts($this->resolver->resolve($request, $default)),
        );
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
            'crossorigin' => 'use-credentials',
        ];
    }

    private function injectShortcuts(ManifestBuilder $builder): ManifestBuilder
    {
        if (! $this->shortcutsEnabled) {
            return $builder;
        }

        $existing = $builder->get('shortcuts', []);
        if (is_array($existing) && $existing !== []) {
            return $builder;
        }

        $collection = $this->shortcuts->discover();
        if ($collection->isEmpty()) {
            return $builder;
        }

        return $builder->shortcuts($collection->toManifestArray());
    }
}
