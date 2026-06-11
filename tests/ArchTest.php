<?php

declare(strict_types=1);

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

arch('ядро не зависит от фреймворка')
    ->expect('SlFomin\PwaLaravel\Core')
    ->not->toUse([
        'Illuminate',
        'Inertia',
        'Spatie\LaravelPackageTools',
        'Intervention\Image',
    ]);
