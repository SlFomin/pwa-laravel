<?php

declare(strict_types=1);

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
use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;
use SlFomin\PwaLaravel\Core\ServiceWorker\Strategies\GenerateSWStrategy;
use SlFomin\PwaLaravel\Core\ServiceWorker\Strategies\InjectManifestStrategy;
use SlFomin\PwaLaravel\Core\ServiceWorker\ViteManifestBridge;
use SlFomin\PwaLaravel\Core\ServiceWorker\WorkerManager;
use SlFomin\PwaLaravel\Core\Shortcuts\AttributeIconSetRegistry;
use SlFomin\PwaLaravel\Core\Shortcuts\CompositeIconSetRegistry;

it('keeps legacy FQCNs working as aliases to their Core classes', function (string $legacy, string $canonical): void {
    expect(class_exists($legacy) || interface_exists($legacy))->toBeTrue("Legacy alias {$legacy} should resolve");
    expect((new ReflectionClass($legacy))->getName())->toBe($canonical);
})->with([
    'PwaException' => ['SlFomin\PwaLaravel\Exceptions\PwaException', PwaException::class],
    'InvalidManifestException' => ['SlFomin\PwaLaravel\Exceptions\InvalidManifestException', InvalidManifestException::class],
    'IconGenerationException' => ['SlFomin\PwaLaravel\Exceptions\IconGenerationException', IconGenerationException::class],
    'IconSetNotFoundException' => ['SlFomin\PwaLaravel\Exceptions\IconSetNotFoundException', IconSetNotFoundException::class],
    'AmbiguousIconSetException' => ['SlFomin\PwaLaravel\Exceptions\AmbiguousIconSetException', AmbiguousIconSetException::class],
    'PwaShortcut' => ['SlFomin\PwaLaravel\Attributes\PwaShortcut', PwaShortcut::class],
    'PwaIconSet' => ['SlFomin\PwaLaravel\Attributes\PwaIconSet', PwaIconSet::class],
    'ManifestBuilder' => ['SlFomin\PwaLaravel\Manifest\ManifestBuilder', ManifestBuilder::class],
    'IconGenerator' => ['SlFomin\PwaLaravel\Contracts\IconGenerator', IconGenerator::class],
    'ServiceWorkerStrategy' => ['SlFomin\PwaLaravel\Contracts\ServiceWorkerStrategy', ServiceWorkerStrategy::class],
    'IconsGenerated' => ['SlFomin\PwaLaravel\Events\IconsGenerated', IconsGenerated::class],
    'ManifestPublished' => ['SlFomin\PwaLaravel\Events\ManifestPublished', ManifestPublished::class],
    'AttributeIconSetRegistry' => ['SlFomin\PwaLaravel\Shortcuts\AttributeIconSetRegistry', AttributeIconSetRegistry::class],
    'CompositeIconSetRegistry' => ['SlFomin\PwaLaravel\Shortcuts\CompositeIconSetRegistry', CompositeIconSetRegistry::class],
    'WorkerManager' => ['SlFomin\PwaLaravel\ServiceWorker\WorkerManager', WorkerManager::class],
    'ViteManifestBridge' => ['SlFomin\PwaLaravel\ServiceWorker\ViteManifestBridge', ViteManifestBridge::class],
    'GenerateSWStrategy' => ['SlFomin\PwaLaravel\ServiceWorker\Strategies\GenerateSWStrategy', GenerateSWStrategy::class],
    'InjectManifestStrategy' => ['SlFomin\PwaLaravel\ServiceWorker\Strategies\InjectManifestStrategy', InjectManifestStrategy::class],
]);
