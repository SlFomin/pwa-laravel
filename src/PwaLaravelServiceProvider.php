<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use SlFomin\PwaLaravel\Blade\PwaDirectives;
use SlFomin\PwaLaravel\Console\GenerateIconsCommand;
use SlFomin\PwaLaravel\Console\IconSetsListCommand;
use SlFomin\PwaLaravel\Console\PublishManifestCommand;
use SlFomin\PwaLaravel\Console\ShortcutsCacheCommand;
use SlFomin\PwaLaravel\Console\ShortcutsClearCommand;
use SlFomin\PwaLaravel\Console\ShortcutsListCommand;
use SlFomin\PwaLaravel\Contracts\ManifestDriver;
use SlFomin\PwaLaravel\Contracts\ManifestResolver;
use SlFomin\PwaLaravel\Core\Attributes\PwaIconSet;
use SlFomin\PwaLaravel\Core\Attributes\PwaShortcut;
use SlFomin\PwaLaravel\Core\Contracts\IconGenerator;
use SlFomin\PwaLaravel\Core\Contracts\ServiceWorkerStrategy;
use SlFomin\PwaLaravel\Core\Events\IconsGenerated;
use SlFomin\PwaLaravel\Core\Events\ManifestPublished;
use SlFomin\PwaLaravel\Core\Exceptions\AmbiguousIconSetException;
use SlFomin\PwaLaravel\Core\Exceptions\IconGenerationException;
use SlFomin\PwaLaravel\Core\Exceptions\IconSetNotFoundException;
use SlFomin\PwaLaravel\Core\Exceptions\InvalidManifestException;
use SlFomin\PwaLaravel\Core\Exceptions\PwaException;
use SlFomin\PwaLaravel\Core\Manifest\IconGenerationConfig;
use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;
use SlFomin\PwaLaravel\Core\ServiceWorker\ServiceWorkerConfig;
use SlFomin\PwaLaravel\Core\ServiceWorker\Strategies\GenerateSWStrategy;
use SlFomin\PwaLaravel\Core\ServiceWorker\Strategies\InjectManifestStrategy;
use SlFomin\PwaLaravel\Core\ServiceWorker\ViteConfig;
use SlFomin\PwaLaravel\Core\ServiceWorker\ViteManifestBridge;
use SlFomin\PwaLaravel\Core\ServiceWorker\WorkerManager;
use SlFomin\PwaLaravel\Core\Shortcuts\AttributeIconSetRegistry;
use SlFomin\PwaLaravel\Core\Shortcuts\CompositeIconSetRegistry;
use SlFomin\PwaLaravel\Core\Shortcuts\DefaultIconResolver;
use SlFomin\PwaLaravel\Core\Shortcuts\FilesystemIconMetadataProbe;
use SlFomin\PwaLaravel\Core\Shortcuts\IconMetadataProbe;
use SlFomin\PwaLaravel\Core\Shortcuts\IconResolver;
use SlFomin\PwaLaravel\Core\Shortcuts\IconSetRegistry;
use SlFomin\PwaLaravel\Core\Shortcuts\ShortcutDiscoverer;
use SlFomin\PwaLaravel\Http\Middleware\PwaHeaders;
use SlFomin\PwaLaravel\Inertia\InertiaAdapter;
use SlFomin\PwaLaravel\Inertia\InertiaDetector;
use SlFomin\PwaLaravel\Inertia\InertiaPwaMiddleware;
use SlFomin\PwaLaravel\Manifest\Drivers\DynamicManifestDriver;
use SlFomin\PwaLaravel\Manifest\Drivers\StaticManifestDriver;
use SlFomin\PwaLaravel\Manifest\IconProcessor;
use SlFomin\PwaLaravel\Manifest\Resolvers\DefaultManifestResolver;
use SlFomin\PwaLaravel\Shortcuts\CachedDiscoverer;
use SlFomin\PwaLaravel\Shortcuts\ConfigIconSetRegistry;
use SlFomin\PwaLaravel\Shortcuts\RouteAttributeDiscoverer;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class PwaLaravelServiceProvider extends PackageServiceProvider
{
    /**
     * Карта обратной совместимости: устаревший FQCN => канонический класс в Core.
     *
     * После переноса классов в неймспейс Core\ старые имена сохраняются как
     * псевдонимы, поэтому существующие импорты пользователей продолжают работать.
     * Удаляется в следующем мажорном релизе.
     *
     * @var array<string, class-string>
     */
    private const COMPAT_ALIASES = [
        'SlFomin\\PwaLaravel\\Exceptions\\PwaException' => PwaException::class,
        'SlFomin\\PwaLaravel\\Exceptions\\InvalidManifestException' => InvalidManifestException::class,
        'SlFomin\\PwaLaravel\\Exceptions\\IconGenerationException' => IconGenerationException::class,
        'SlFomin\\PwaLaravel\\Exceptions\\IconSetNotFoundException' => IconSetNotFoundException::class,
        'SlFomin\\PwaLaravel\\Exceptions\\AmbiguousIconSetException' => AmbiguousIconSetException::class,
        'SlFomin\\PwaLaravel\\Attributes\\PwaShortcut' => PwaShortcut::class,
        'SlFomin\\PwaLaravel\\Attributes\\PwaIconSet' => PwaIconSet::class,
        'SlFomin\\PwaLaravel\\Manifest\\ManifestBuilder' => ManifestBuilder::class,
        'SlFomin\\PwaLaravel\\Contracts\\IconGenerator' => IconGenerator::class,
        'SlFomin\\PwaLaravel\\Contracts\\ServiceWorkerStrategy' => ServiceWorkerStrategy::class,
        'SlFomin\\PwaLaravel\\Events\\IconsGenerated' => IconsGenerated::class,
        'SlFomin\\PwaLaravel\\Events\\ManifestPublished' => ManifestPublished::class,
        'SlFomin\\PwaLaravel\\Shortcuts\\AttributeIconSetRegistry' => AttributeIconSetRegistry::class,
        'SlFomin\\PwaLaravel\\Shortcuts\\CompositeIconSetRegistry' => CompositeIconSetRegistry::class,
        'SlFomin\\PwaLaravel\\ServiceWorker\\WorkerManager' => WorkerManager::class,
        'SlFomin\\PwaLaravel\\ServiceWorker\\ViteManifestBridge' => ViteManifestBridge::class,
        'SlFomin\\PwaLaravel\\ServiceWorker\\Strategies\\GenerateSWStrategy' => GenerateSWStrategy::class,
        'SlFomin\\PwaLaravel\\ServiceWorker\\Strategies\\InjectManifestStrategy' => InjectManifestStrategy::class,
    ];

    public function registeringPackage(): void
    {
        $this->registerCompatibilityAliases();
    }

    public function configurePackage(Package $package): void
    {
        $package
            ->name('pwa-laravel')
            ->hasConfigFile('pwa')
            ->hasViews('pwa')
            ->hasRoute('pwa')
            ->hasCommands([
                GenerateIconsCommand::class,
                PublishManifestCommand::class,
                IconSetsListCommand::class,
                ShortcutsCacheCommand::class,
                ShortcutsClearCommand::class,
                ShortcutsListCommand::class,
            ])
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->publishConfigFile()
                    ->publishAssets()
                    ->startWith(function (InstallCommand $cmd): void {
                        $cmd->info('Welcome to Laravel Vite PWA installer.');
                    })
                    ->endWith(function (InstallCommand $cmd): void {
                        $this->printPostInstallInstructions($cmd);
                    })
                    ->askToStarRepoOnGitHub('slfomin/pwa-laravel');
            });
    }

    public function packageRegistered(): void
    {
        $this->app->bind(ServiceWorkerConfig::class, fn ($app): ServiceWorkerConfig => new ServiceWorkerConfig(
            url: (string) config('pwa.service_worker.url', '/sw.js'),
            scope: (string) config('pwa.service_worker.scope', '/'),
            registerType: (string) config('pwa.service_worker.register_type', 'autoUpdate'),
            autoRegister: (bool) config('pwa.service_worker.auto_register', true),
            devEnabled: (bool) config('pwa.service_worker.dev_enabled', false),
            publicPath: (string) $app['path.public'],
        ));

        $this->app->bind(ViteConfig::class, function (): ViteConfig {
            $manifestPath = config('pwa.vite.manifest_path');

            return new ViteConfig(
                manifestPath: is_string($manifestPath) ? $manifestPath : null,
                baseUrl: (string) config('pwa.vite.base_url', '/build/'),
                buildPath: (string) config('pwa.vite.build_path', public_path('build')),
            );
        });

        $this->app->bind(WorkerManager::class);
        $this->app->bind(ViteManifestBridge::class);
        $this->app->singleton(PwaManager::class);

        $this->app->scoped(PwaRegistry::class);

        $this->app->bind(IconGenerationConfig::class, fn (): IconGenerationConfig => new IconGenerationConfig(
            sizes: array_values(array_map('intval', (array) config('pwa.icons.sizes', [72, 96, 128, 144, 152, 192, 384, 512]))),
            generateMaskable: (bool) config('pwa.icons.generate_maskable', true),
            maskableSizes: array_values(array_map('intval', (array) config('pwa.icons.maskable_sizes', [192, 512]))),
            maskablePadding: (float) config('pwa.icons.maskable_padding', 0.1),
            maskableBackground: (string) (config('pwa.icons.maskable_background') ?? config('pwa.manifest.data.background_color', '#ffffff')),
            generateAppleTouch: (bool) config('pwa.icons.generate_apple_touch', true),
            appleTouchSize: (int) config('pwa.icons.apple_touch_size', 180),
            generateFavicon: (bool) config('pwa.icons.generate_favicon', true),
            faviconSizes: array_values(array_map('intval', (array) config('pwa.icons.favicon_sizes', [16, 32]))),
            quality: (int) config('pwa.icons.quality', 90),
            outputUrlPrefix: (string) config('pwa.icons.output_url_prefix', '/icons'),
        ));

        $this->app->bind(IconGenerator::class, IconProcessor::class);

        $this->app->bind(ServiceWorkerStrategy::class, function ($app) {
            return match (config('pwa.service_worker.strategy', 'generateSW')) {
                'injectManifest' => $app->make(InjectManifestStrategy::class),
                default => $app->make(GenerateSWStrategy::class),
            };
        });

        $this->app->bind(
            IconMetadataProbe::class,
            fn ($app) => new FilesystemIconMetadataProbe($app['path.public']),
        );

        $this->app->bind(
            ConfigIconSetRegistry::class,
            fn ($app) => new ConfigIconSetRegistry(
                $app['config'],
            ),
        );

        $this->app->singleton(
            AttributeIconSetRegistry::class,
        );

        $this->app->bind(IconSetRegistry::class, function ($app) {
            return new CompositeIconSetRegistry([
                $app->make(AttributeIconSetRegistry::class),
                $app->make(ConfigIconSetRegistry::class),
            ]);
        });

        $this->app->bind(IconResolver::class, function ($app) {
            return new DefaultIconResolver(
                $app->make(IconMetadataProbe::class),
                $app->make(IconSetRegistry::class),
            );
        });

        $this->app->bind(RouteAttributeDiscoverer::class, function ($app) {
            return new RouteAttributeDiscoverer(
                $app['router']->getRoutes(),
                $app->make(IconResolver::class),
            );
        });

        $this->app->scoped(ShortcutDiscoverer::class, function ($app) {
            $base = new RouteAttributeDiscoverer(
                $app['router']->getRoutes(),
                $app->make(IconResolver::class),
            );

            $cacheEnabled = $app['config']->get('pwa.shortcuts.cache_enabled');
            if ($cacheEnabled === null) {
                $cacheEnabled = $app->environment('production');
            }

            if (! $cacheEnabled) {
                return $base;
            }

            return new CachedDiscoverer($base, $app['cache']->store());
        });

        $this->app->bind(ManifestResolver::class, function ($app) {
            $class = config('pwa.manifest.dynamic.resolver', DefaultManifestResolver::class);

            return $app->make($class);
        });

        $this->app->bind(StaticManifestDriver::class, function (): StaticManifestDriver {
            /** @var array<string, mixed> $manifest */
            $manifest = (array) config('pwa.manifest', []);

            return new StaticManifestDriver($manifest);
        });

        $this->app->bind(DynamicManifestDriver::class, function ($app): DynamicManifestDriver {
            /** @var array<string, mixed> $manifest */
            $manifest = (array) config('pwa.manifest', []);

            return new DynamicManifestDriver(
                $app->make(ManifestResolver::class),
                $app->make(CacheFactory::class),
                $app->make(ShortcutDiscoverer::class),
                $manifest,
                (bool) config('pwa.shortcuts.enabled', true),
            );
        });

        $this->app->bind(ManifestDriver::class, function ($app) {
            return match (config('pwa.manifest.driver', 'static')) {
                'static' => $app->make(StaticManifestDriver::class),
                'dynamic' => $app->make(DynamicManifestDriver::class),
                default => throw new \InvalidArgumentException(
                    'Unknown manifest driver: '.config('pwa.manifest.driver')
                ),
            };
        });

        $this->app->alias(PwaManager::class, 'pwa');
    }

    public function packageBooted(): void
    {
        PwaDirectives::register();

        $this->app->make('router')->aliasMiddleware('pwa.headers', PwaHeaders::class);
        $this->app->make('router')->aliasMiddleware('pwa.inertia', InertiaPwaMiddleware::class);

        if (InertiaDetector::installed() && config('pwa.inertia.auto_detect', true)) {
            $this->app->make(InertiaAdapter::class)->boot();
        }
    }

    private function registerCompatibilityAliases(): void
    {
        foreach (self::COMPAT_ALIASES as $legacy => $canonical) {
            if (! class_exists($legacy, false) && ! interface_exists($legacy, false)) {
                class_alias($canonical, $legacy);
            }
        }
    }

    private function printPostInstallInstructions(InstallCommand $command): void
    {
        $command->newLine();
        $command->info('Config published to config/pwa.php');
        $command->newLine();
        $command->line('<fg=cyan>Next steps:</>');
        $command->line('  1. Place a 512×512 PNG at <info>resources/images/pwa-icon.png</info>');
        $command->line('  2. Run <info>php artisan pwa:generate-icons</info> to create icon set');
        $command->line('  3. Add <info>@pwaMeta</info> inside <head> in your layout');
        $command->line('  4. Add <info>@pwaRegisterSW</info> before </body> in your layout');
        $command->line('  5. Install JS dependencies:');
        $command->line('       <info>npm install -D vite-plugin-pwa @slfomin/pwa-laravel</info>');
        $command->line('  6. Update <info>vite.config.js</info> — see README for the laravelPwa() plugin setup');
        $command->line('  7. Build assets: <info>npm run build</info>');
        $command->newLine();
        $command->line('<fg=yellow>Without Vite?</> Run <info>php artisan pwa:publish-manifest</info> to generate manifest from config.');
    }
}
