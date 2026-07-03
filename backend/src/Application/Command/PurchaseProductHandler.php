<?php

declare(strict_types=1);

namespace VendingMachine\Application\Command;

use VendingMachine\Application\Dto\PurchaseResult;
use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Domain\Exception\CannotFormExactChange;
use VendingMachine\Domain\Exception\InsufficientCredit;
use VendingMachine\Domain\Exception\ProductOutOfStock;
use VendingMachine\Domain\Exception\UnknownProductSelector;
use VendingMachine\Domain\ValueObject\Coin;

final readonly class PurchaseProductHandler
{
    public function __construct(private VendingMachineRepository $repository) {}

    /**
     * @throws UnknownProductSelector
     * @throws ProductOutOfStock
     * @throws InsufficientCredit
     * @throws CannotFormExactChange
     */
    public function __invoke(PurchaseProduct $command): PurchaseResult
    {
        $machine = $this->repository->get();
        $change = $machine->vend($command->selector);
        $this->repository->save($machine);

        return new PurchaseResult(
            $command->selector,
            array_map(
                static fn (Coin $coin): int => $coin->value,
                $change->toCoins(),
            ),
        );
    }
}
