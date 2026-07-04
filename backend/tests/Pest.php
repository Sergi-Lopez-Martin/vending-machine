<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use VendingMachine\Domain\Aggregate\VendingMachine;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;
use VendingMachine\Infrastructure\Persistence\InMemoryVendingMachineRepository;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the Laravel application through the base TestCase and
| run against the vending_test PostgreSQL database (same compose db service
| as production), each test wrapped in a rolled-back transaction, so the
| persistent repository is exercised end-to-end on the production engine.
| Unit tests (Domain and Application layers) stay framework-free and use the
| plain Pest test case by default.
|
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Application-layer tests exercise every handler against this in-memory
 * repository. The default machine mirrors the catalog from the problem
 * statement and holds enough change for the happy paths.
 */
function anInMemoryRepository(?VendingMachine $machine = null): InMemoryVendingMachineRepository
{
    return new InMemoryVendingMachineRepository(
        $machine ?? VendingMachine::create(
            [
                Product::create('WATER', Money::fromCents(65), 5),
                Product::create('JUICE', Money::fromCents(100), 5),
                Product::create('SODA', Money::fromCents(150), 5),
            ],
            CoinCollection::empty()
                ->with(Coin::FIVE_CENTS, 10)
                ->with(Coin::TEN_CENTS, 10)
                ->with(Coin::TWENTY_FIVE_CENTS, 10),
        ),
    );
}
