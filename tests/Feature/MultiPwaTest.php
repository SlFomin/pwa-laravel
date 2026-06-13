<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use SlFomin\PwaLaravel\Facades\Pwa;
use SlFomin\PwaLaravel\PwaManager;
use SlFomin\PwaLaravel\PwaRegistry;

it('default scope reflects the flat config (backward compatible)', function (): void {
    config([
        'pwa.manifest.driver' => 'static',
        'pwa.manifest.route' => '/manifest.webmanifest',
        'pwa.service_worker.url' => '/sw.js',
        'pwa.service_worker.scope' => '/',
    ]);

    $registry = app(PwaRegistry::class);

    expect($registry->scope())->toBeInstanceOf(PwaManager::class)
        ->and($registry->scope()->manifestUrl(Request::create('/')))->toBe('/manifest.webmanifest')
        ->and($registry->scope()->serviceWorkerUrl())->toBe('/sw.js')
        ->and($registry->scope()->worker()->scope())->toBe('/');
});

it('a named scope overrides the base config', function (): void {
    config([
        'pwa.manifest.driver' => 'static',
        'pwa.manifest.route' => '/manifest.webmanifest',
        'pwa.service_worker.url' => '/sw.js',
        'pwa.pwas' => [
            'default' => [],
            'admin' => [
                'manifest' => ['route' => '/admin/manifest.webmanifest'],
                'service_worker' => ['url' => '/admin/sw.js', 'scope' => '/admin'],
            ],
        ],
    ]);

    $registry = app(PwaRegistry::class);

    expect($registry->scope('admin')->manifestUrl(Request::create('/admin')))->toBe('/admin/manifest.webmanifest')
        ->and($registry->scope('admin')->serviceWorkerUrl())->toBe('/admin/sw.js')
        ->and($registry->scope('admin')->worker()->scope())->toBe('/admin');

    // default scope is unaffected by the admin overrides
    expect($registry->scope('default')->serviceWorkerUrl())->toBe('/sw.js')
        ->and($registry->scope('default')->manifestUrl(Request::create('/')))->toBe('/manifest.webmanifest');
});

it('names() lists the configured PWAs', function (): void {
    config(['pwa.pwas' => ['default' => [], 'admin' => []]]);

    expect(app(PwaRegistry::class)->names())->toBe(['default', 'admin']);
});

it('names() falls back to default when no pwas are configured', function (): void {
    config(['pwa.pwas' => null]);

    expect(app(PwaRegistry::class)->names())->toBe(['default']);
});

it('the Pwa facade exposes scope() for named PWAs and still delegates the default', function (): void {
    config([
        'pwa.service_worker.url' => '/sw.js',
        'pwa.pwas' => [
            'default' => [],
            'admin' => ['service_worker' => ['url' => '/admin/sw.js']],
        ],
    ]);

    expect(Pwa::scope('admin')->serviceWorkerUrl())->toBe('/admin/sw.js')
        ->and(Pwa::serviceWorkerUrl())->toBe('/sw.js');
});
