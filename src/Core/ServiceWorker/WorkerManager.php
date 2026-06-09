<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Core\ServiceWorker;

final class WorkerManager
{
    public function __construct(
        protected readonly ServiceWorkerConfig $config,
        protected readonly ViteManifestBridge $vite,
    ) {}

    public function registrationUrl(): string
    {
        return $this->config->url;
    }

    public function scope(): string
    {
        return $this->config->scope;
    }

    public function registerType(): string
    {
        return $this->config->registerType;
    }

    public function isAutoRegister(): bool
    {
        return $this->config->autoRegister;
    }

    public function shouldRegisterInDev(): bool
    {
        return $this->config->devEnabled;
    }

    public function isAvailable(): bool
    {
        return $this->vite->exists()
            || file_exists(rtrim($this->config->publicPath, '/').'/'.ltrim($this->registrationUrl(), '/'));
    }

    public function registrationScript(): string
    {
        $url = json_encode($this->registrationUrl(), JSON_UNESCAPED_SLASHES);
        $scope = json_encode($this->scope(), JSON_UNESCAPED_SLASHES);
        $autoUpdate = $this->registerType() === 'autoUpdate' ? 'true' : 'false';

        return <<<JS
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register({$url}, { scope: {$scope} })
                        .then(function (reg) {
                            if ({$autoUpdate}) {
                                reg.addEventListener('updatefound', function () {
                                    var nw = reg.installing;
                                    if (!nw) return;
                                    nw.addEventListener('statechange', function () {
                                        if (nw.state === 'installed' && navigator.serviceWorker.controller) {
                                            nw.postMessage({ type: 'SKIP_WAITING' });
                                        }
                                    });
                                });
                            }
                            window.dispatchEvent(new CustomEvent('pwa:registered', { detail: { registration: reg } }));
                        })
                        .catch(function (err) {
                            console.error('[PWA] SW registration failed:', err);
                            window.dispatchEvent(new CustomEvent('pwa:error', { detail: { error: err } }));
                        });
                });
            }
            JS;
    }
}
