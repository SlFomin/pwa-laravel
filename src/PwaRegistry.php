<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use SlFomin\PwaLaravel\Contracts\ManifestDriver;
use SlFomin\PwaLaravel\Contracts\ManifestResolver;
use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;
use SlFomin\PwaLaravel\Core\ServiceWorker\ServiceWorkerConfig;
use SlFomin\PwaLaravel\Core\ServiceWorker\ViteConfig;
use SlFomin\PwaLaravel\Core\ServiceWorker\ViteManifestBridge;
use SlFomin\PwaLaravel\Core\ServiceWorker\WorkerManager;
use SlFomin\PwaLaravel\Core\Shortcuts\ShortcutDiscoverer;
use SlFomin\PwaLaravel\Manifest\Drivers\DynamicManifestDriver;
use SlFomin\PwaLaravel\Manifest\Drivers\StaticManifestDriver;

/**
 * Resolves a per-scope {@see PwaManager} for each configured PWA.
 *
 * Each named PWA under `config('pwa.pwas')` is a set of partial overrides on top
 * of the flat `pwa.*` config (which acts as the `default` scope), so a single-PWA
 * app keeps working unchanged. Managers are built fresh on each call (no caching)
 * so the resolved config always reflects the current request — safe under
 * Octane/Swoole and for tests that mutate config before resolving.
 *
 * Default-scope methods are delegated for backward compatibility, so the `Pwa`
 * facade keeps exposing `manifest()`, `manifestUrl()`, `serviceWorkerUrl()`,
 * `worker()` and `driver()` alongside the new `scope()`.
 */
final class PwaRegistry
{
    public function __construct(
        private readonly Container $app,
        private readonly Repository $config,
    ) {}

    /**
     * Names of the configured PWAs (always includes `default`).
     *
     * @return list<string>
     */
    public function names(): array
    {
        $pwas = $this->config->get('pwa.pwas', ['default' => []]);

        if (! is_array($pwas) || $pwas === []) {
            return ['default'];
        }

        return array_map('strval', array_keys($pwas));
    }

    /**
     * Effective config for a scope: flat `pwa.*` base with the scope's overrides.
     *
     * @return array<string, mixed>
     */
    public function config(string $name = 'default'): array
    {
        /** @var array<string, mixed> $base */
        $base = (array) $this->config->get('pwa', []);
        unset($base['pwas']);

        /** @var array<string, mixed> $override */
        $override = is_array($o = $this->config->get('pwa.pwas.'.$name, [])) ? $o : [];

        /** @var array<string, mixed> $merged */
        $merged = array_replace_recursive($base, $override);

        return $merged;
    }

    public function scope(string $name = 'default'): PwaManager
    {
        $cfg = $this->config($name);

        return new PwaManager(
            $this->buildDriver($cfg),
            $this->buildWorker($cfg),
            $this->app->make(Dispatcher::class),
        );
    }

    public function manifest(?Request $request = null): ManifestBuilder
    {
        return $this->scope()->manifest($request);
    }

    public function manifestUrl(?Request $request = null): string
    {
        return $this->scope()->manifestUrl($request);
    }

    public function serviceWorkerUrl(): string
    {
        return $this->scope()->serviceWorkerUrl();
    }

    public function worker(): WorkerManager
    {
        return $this->scope()->worker();
    }

    public function driver(): ManifestDriver
    {
        return $this->scope()->driver();
    }

    /**
     * @param  array<string, mixed>  $cfg
     */
    private function buildDriver(array $cfg): ManifestDriver
    {
        /** @var array<string, mixed> $manifest */
        $manifest = is_array($cfg['manifest'] ?? null) ? $cfg['manifest'] : [];
        $shortcuts = is_array($cfg['shortcuts'] ?? null) ? $cfg['shortcuts'] : [];
        $shortcutsEnabled = (bool) ($shortcuts['enabled'] ?? true);

        return match ($manifest['driver'] ?? 'static') {
            'dynamic' => new DynamicManifestDriver(
                $this->app->make(ManifestResolver::class),
                $this->app->make(CacheFactory::class),
                $this->app->make(ShortcutDiscoverer::class),
                $manifest,
                $shortcutsEnabled,
            ),
            default => new StaticManifestDriver($manifest),
        };
    }

    /**
     * @param  array<string, mixed>  $cfg
     */
    private function buildWorker(array $cfg): WorkerManager
    {
        $sw = is_array($cfg['service_worker'] ?? null) ? $cfg['service_worker'] : [];
        $vite = is_array($cfg['vite'] ?? null) ? $cfg['vite'] : [];

        $publicPath = (string) $this->app->make('path.public');

        $swConfig = new ServiceWorkerConfig(
            url: (string) ($sw['url'] ?? '/sw.js'),
            scope: (string) ($sw['scope'] ?? '/'),
            registerType: (string) ($sw['register_type'] ?? 'autoUpdate'),
            autoRegister: (bool) ($sw['auto_register'] ?? true),
            devEnabled: (bool) ($sw['dev_enabled'] ?? false),
            publicPath: $publicPath,
        );

        $manifestPath = $vite['manifest_path'] ?? null;
        $viteConfig = new ViteConfig(
            manifestPath: is_string($manifestPath) ? $manifestPath : null,
            baseUrl: (string) ($vite['base_url'] ?? '/build/'),
            buildPath: (string) ($vite['build_path'] ?? ($publicPath.'/build')),
        );

        return new WorkerManager($swConfig, new ViteManifestBridge($viteConfig));
    }
}
