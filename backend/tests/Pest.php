<?php

declare(strict_types=1);

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the Laravel application through the base TestCase.
| Unit tests (Domain and Application layers) stay framework-free and use
| the plain Pest test case by default.
|
*/

pest()->extend(TestCase::class)->in('Feature');
