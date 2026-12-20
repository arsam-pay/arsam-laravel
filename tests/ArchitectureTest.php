<?php

declare(strict_types=1);

arch('all source files use strict types')
    ->expect('Arsam\Laravel')
    ->toUseStrictTypes();

arch('DTOs are final readonly classes')
    ->expect('Arsam\Laravel\DTOs')
    ->classes()
    ->toBeFinal()
    ->toBeReadonly();

arch('resources are final readonly classes')
    ->expect('Arsam\Laravel\Resources')
    ->classes()
    ->toBeFinal()
    ->toBeReadonly();

arch('enums are backed enums')
    ->expect('Arsam\Laravel\Enums')
    ->enums()
    ->toBeStringBackedEnums();

arch('no debug helpers are left in source')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();
