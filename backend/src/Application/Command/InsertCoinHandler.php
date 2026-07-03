<?php

declare(strict_types=1);

namespace VendingMachine\Application\Command;

use VendingMachine\Application\Exception\UnacceptedCoin;
use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Domain\ValueObject\Coin;

final readonly class InsertCoinHandler
{
    public function __construct(private VendingMachineRepository $repository) {}

    /**
     * @throws UnacceptedCoin
     */
    public function __invoke(InsertCoin $command): void
    {
        $coin = Coin::tryFrom($command->coinValueInCents)
            ?? throw UnacceptedCoin::ofValue($command->coinValueInCents);

        $machine = $this->repository->get();
        $machine->insertCoin($coin);
        $this->repository->save($machine);
    }
}
