<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Provider;

use Illuminate\Support\ServiceProvider;
use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Infrastructure\Persistence\DatabaseVendingMachineRepository;

/**
 * Binds the application ports to their infrastructure adapters.
 */
final class VendingMachineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(VendingMachineRepository::class, DatabaseVendingMachineRepository::class);
    }
}
