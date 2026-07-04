<?php

declare(strict_types=1);

use VendingMachine\Domain\Exception\VendingMachineException;

/*
|--------------------------------------------------------------------------
| Architecture rules
|--------------------------------------------------------------------------
|
| Executable form of the dependency rules the codebase is built on: the
| domain is pure PHP, the application layer builds only on the domain, and
| the framework never reaches below the infrastructure layer. A violation
| fails the suite, so the rules cannot erode silently.
|
*/

arch('the domain layer depends on nothing outside itself')
    ->expect('VendingMachine\Domain')
    ->toOnlyUse('VendingMachine\Domain');

arch('the application layer builds only on the domain and itself')
    ->expect('VendingMachine\Application')
    ->toOnlyUse([
        'VendingMachine\Domain',
        'VendingMachine\Application',
    ]);

// Redundant with the toOnlyUse rules above, but names the failure precisely
// when a framework import sneaks in. Kept as two expectations: Pest's
// not->toUse passes vacuously when expect() receives an array of namespaces.
arch('the framework never leaks into the domain layer')
    ->expect('VendingMachine\Domain')
    ->not->toUse(['Illuminate', 'App']);

arch('the framework never leaks into the application layer')
    ->expect('VendingMachine\Application')
    ->not->toUse(['Illuminate', 'App']);

arch('every domain exception extends the shared VendingMachineException base')
    ->expect('VendingMachine\Domain\Exception')
    ->toExtend(VendingMachineException::class)
    ->ignoring(VendingMachineException::class);

arch('all source files declare strict types')
    ->expect('VendingMachine')
    ->toUseStrictTypes();

arch('no debug leftovers reach production')
    ->preset()->php();
