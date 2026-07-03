<?php

declare(strict_types=1);

namespace VendingMachine\Application\Port;

use VendingMachine\Domain\Aggregate\VendingMachine;

/**
 * Port through which use cases load and persist the vending machine.
 * The problem models a single machine, so the port carries no identity.
 */
interface VendingMachineRepository
{
    public function get(): VendingMachine;

    public function save(VendingMachine $machine): void;
}
