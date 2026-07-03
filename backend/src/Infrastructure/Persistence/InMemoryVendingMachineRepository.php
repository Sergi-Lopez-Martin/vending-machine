<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Persistence;

use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Domain\Aggregate\VendingMachine;

/**
 * Keeps the machine in memory: the simplest possible adapter for the
 * repository port, used by the application test suite.
 */
final class InMemoryVendingMachineRepository implements VendingMachineRepository
{
    public function __construct(private VendingMachine $machine) {}

    public function get(): VendingMachine
    {
        return $this->machine;
    }

    public function save(VendingMachine $machine): void
    {
        $this->machine = $machine;
    }
}
