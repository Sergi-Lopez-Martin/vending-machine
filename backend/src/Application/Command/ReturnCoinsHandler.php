<?php

declare(strict_types=1);

namespace VendingMachine\Application\Command;

use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Domain\ValueObject\Coin;

final readonly class ReturnCoinsHandler
{
    public function __construct(private VendingMachineRepository $repository) {}

    /**
     * @return list<int> the exact coins returned, as values in cents, highest denomination first
     */
    public function __invoke(ReturnCoins $command): array
    {
        $machine = $this->repository->get();
        $returned = $machine->returnCoins();
        $this->repository->save($machine);

        return array_map(
            static fn (Coin $coin): int => $coin->value,
            $returned->toCoins(),
        );
    }
}
