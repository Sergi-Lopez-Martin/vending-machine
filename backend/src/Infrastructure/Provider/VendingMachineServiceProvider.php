<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Provider;

use Illuminate\Contracts\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\ServiceProvider;
use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Application\Query\GetMachineStateHandler;
use VendingMachine\Infrastructure\Persistence\DatabaseVendingMachineRepository;

/**
 * Binds the application ports to their infrastructure adapters.
 */
final class VendingMachineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scoped, not singleton: the adapter tracks the in-flight locking
        // cycle, and that state must not outlive the request on long-lived
        // runtimes (Octane, queue workers).
        $this->app->scoped(VendingMachineRepository::class, DatabaseVendingMachineRepository::class);

        // The state query never mutates machine state (it may provision the
        // default row on a virgin database), so it gets a lock-free adapter:
        // polling the machine never opens a transaction nor queues behind a
        // purchase. Command handlers keep the locking adapter above.
        $this->app->when(GetMachineStateHandler::class)
            ->needs(VendingMachineRepository::class)
            ->give(static fn (Container $app): VendingMachineRepository => new DatabaseVendingMachineRepository(
                $app->make(ConnectionInterface::class),
                lock: false,
            ));
    }
}
