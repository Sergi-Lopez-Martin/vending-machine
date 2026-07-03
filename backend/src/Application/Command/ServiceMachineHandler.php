<?php

declare(strict_types=1);

namespace VendingMachine\Application\Command;

use VendingMachine\Application\Exception\UnacceptedCoin;
use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Domain\Exception\UnknownProductSelector;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;

final readonly class ServiceMachineHandler
{
    public function __construct(private VendingMachineRepository $repository) {}

    /**
     * @throws UnacceptedCoin
     * @throws UnknownProductSelector
     */
    public function __invoke(ServiceMachine $command): void
    {
        $inventory = CoinCollection::empty();

        foreach ($command->coinInventory as $cents => $quantity) {
            $coin = Coin::tryFrom($cents) ?? throw UnacceptedCoin::ofValue($cents);
            $inventory = $inventory->with($coin, $quantity);
        }

        $machine = $this->repository->get();
        $machine->service($inventory, $command->stockBySelector);
        $this->repository->save($machine);
    }
}
