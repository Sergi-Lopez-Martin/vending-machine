<?php

declare(strict_types=1);

namespace VendingMachine\Application\Query;

use VendingMachine\Application\Dto\MachineState;
use VendingMachine\Application\Dto\ProductState;
use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;

/**
 * Read-only snapshot of the machine. The query takes no parameters, so no
 * empty query object accompanies this handler.
 */
final readonly class GetMachineStateHandler
{
    public function __construct(private VendingMachineRepository $repository) {}

    public function __invoke(): MachineState
    {
        $machine = $this->repository->get();

        return new MachineState(
            $machine->credit()->cents(),
            array_map(
                static fn (Product $product): ProductState => new ProductState(
                    $product->selector(),
                    $product->price()->cents(),
                    $product->stock(),
                ),
                $machine->products(),
            ),
            self::countsPerDenomination($machine->insertedCoins()),
            self::countsPerDenomination($machine->coinInventory()),
        );
    }

    /**
     * @return array<int, int> coin value in cents => quantity, zeroes included
     */
    private static function countsPerDenomination(CoinCollection $coins): array
    {
        $counts = [];

        foreach (Coin::cases() as $coin) {
            $counts[$coin->value] = $coins->quantityOf($coin);
        }

        return $counts;
    }
}
