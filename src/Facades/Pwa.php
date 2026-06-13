<?php

declare(strict_types=1);

namespace SlFomin\PwaLaravel\Facades;

use Illuminate\Support\Facades\Facade;
use SlFomin\PwaLaravel\Core\Manifest\ManifestBuilder;
use SlFomin\PwaLaravel\Core\ServiceWorker\WorkerManager;
use SlFomin\PwaLaravel\PwaManager;
use SlFomin\PwaLaravel\PwaRegistry;

/**
 * @method static PwaManager scope(string $name = 'default')
 * @method static list<string> names()
 * @method static ManifestBuilder manifest(?\Illuminate\Http\Request $request = null)
 * @method static string manifestUrl(?\Illuminate\Http\Request $request = null)
 * @method static string serviceWorkerUrl()
 * @method static WorkerManager worker()
 * @method static \SlFomin\PwaLaravel\Contracts\ManifestDriver driver()
 *
 * @see PwaRegistry
 */
final class Pwa extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PwaRegistry::class;
    }
}
