<?php

declare(strict_types=1);

namespace VendingMachine\Application\Command;

/**
 * Intention: SERVICE — a technician replaces the change inventory and sets product stock.
 */
final readonly class ServiceMachine
{
    /**
     * @param  array<int, int>  $coinInventory  coin value in cents => quantity
     * @param  array<string, int>  $stockBySelector
     */
    public function __construct(
        public array $coinInventory,
        public array $stockBySelector,
    ) {}
}
