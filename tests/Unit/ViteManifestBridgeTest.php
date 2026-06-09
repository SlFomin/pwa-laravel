<?php

declare(strict_types=1);

use SlFomin\PwaLaravel\Core\ServiceWorker\ViteConfig;
use SlFomin\PwaLaravel\Core\ServiceWorker\ViteManifestBridge;

beforeEach(function (): void {
    $this->fixturePath = __DIR__.'/../fixtures/vite-manifest.json';
});

it('returns empty array when manifest file does not exist', function (): void {
    $bridge = new ViteManifestBridge(new ViteConfig(manifestPath: '/non/existent/path.json'));
    expect($bridge->load())->toBeEmpty();
});

it('loads manifest from file', function (): void {
    $bridge = new ViteManifestBridge(new ViteConfig(manifestPath: $this->fixturePath));
    $manifest = $bridge->load();

    expect($manifest)->toBeArray()
        ->and($manifest)->toHaveKey('resources/js/app.js');
});

it('resolves asset url', function (): void {
    $bridge = new ViteManifestBridge(new ViteConfig(manifestPath: $this->fixturePath, baseUrl: '/build/'));
    $url = $bridge->asset('resources/js/app.js');

    expect($url)->toBe('/build/assets/app-BqPH2cDD.js');
});

it('returns null for unknown asset', function (): void {
    $bridge = new ViteManifestBridge(new ViteConfig(manifestPath: $this->fixturePath));
    expect($bridge->asset('unknown/entry.js'))->toBeNull();
});

it('caches loaded manifest', function (): void {
    $bridge = new ViteManifestBridge(new ViteConfig(manifestPath: $this->fixturePath));
    $first = $bridge->load();
    $second = $bridge->load();

    expect($first)->toBe($second);
});

it('clears cache', function (): void {
    $bridge = new ViteManifestBridge(new ViteConfig(manifestPath: $this->fixturePath));
    $bridge->load();
    $bridge->clear();

    $property = new ReflectionProperty($bridge, 'manifest');
    $property->setAccessible(true);
    expect($property->getValue($bridge))->toBeNull();
});

it('exists returns false when file missing', function (): void {
    $bridge = new ViteManifestBridge(new ViteConfig(manifestPath: '/no/such/file.json'));
    expect($bridge->exists())->toBeFalse();
});

it('exists returns true when file present', function (): void {
    $bridge = new ViteManifestBridge(new ViteConfig(manifestPath: $this->fixturePath));
    expect($bridge->exists())->toBeTrue();
});
