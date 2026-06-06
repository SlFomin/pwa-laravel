<?php

declare(strict_types=1);

use SlFomin\PwaLaravel\Core\Attributes\PwaIconSet;
use SlFomin\PwaLaravel\Core\Attributes\PwaShortcut;
use SlFomin\PwaLaravel\Core\Exceptions\AmbiguousIconSetException;
use SlFomin\PwaLaravel\Core\Exceptions\IconGenerationException;
use SlFomin\PwaLaravel\Core\Exceptions\IconSetNotFoundException;
use SlFomin\PwaLaravel\Core\Exceptions\InvalidManifestException;
use SlFomin\PwaLaravel\Core\Exceptions\PwaException;

it('keeps legacy FQCNs working as aliases to their Core classes', function (string $legacy, string $canonical): void {
    expect(class_exists($legacy))->toBeTrue("Legacy alias {$legacy} should resolve");
    expect((new ReflectionClass($legacy))->getName())->toBe($canonical);
})->with([
    'PwaException' => ['SlFomin\PwaLaravel\Exceptions\PwaException', PwaException::class],
    'InvalidManifestException' => ['SlFomin\PwaLaravel\Exceptions\InvalidManifestException', InvalidManifestException::class],
    'IconGenerationException' => ['SlFomin\PwaLaravel\Exceptions\IconGenerationException', IconGenerationException::class],
    'IconSetNotFoundException' => ['SlFomin\PwaLaravel\Exceptions\IconSetNotFoundException', IconSetNotFoundException::class],
    'AmbiguousIconSetException' => ['SlFomin\PwaLaravel\Exceptions\AmbiguousIconSetException', AmbiguousIconSetException::class],
    'PwaShortcut' => ['SlFomin\PwaLaravel\Attributes\PwaShortcut', PwaShortcut::class],
    'PwaIconSet' => ['SlFomin\PwaLaravel\Attributes\PwaIconSet', PwaIconSet::class],
]);
