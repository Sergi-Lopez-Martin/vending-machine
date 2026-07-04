<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Persistence;

use Illuminate\Database\ConnectionInterface;
use RuntimeException;
use Throwable;
use VendingMachine\Application\Port\VendingMachineRepository;
use VendingMachine\Domain\Aggregate\VendingMachine;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

/**
 * Stores the single machine as a one-row snapshot. The aggregate is always
 * loaded and saved whole, so each JSON column maps one-to-one to a
 * VendingMachine::reconstitute() argument.
 *
 * Concurrency: in locking mode (the default, used by every command handler)
 * get() opens a transaction and reads the row with SELECT ... FOR UPDATE;
 * save() writes the snapshot and commits. Concurrent load-modify-save cycles
 * therefore serialize on the machine row instead of overwriting each other.
 * When a domain rule aborts the cycle between get() and save(), nothing has
 * been written yet; the next locking get() on this instance rolls the
 * abandoned transaction back before starting its own, so the adapter
 * self-heals instead of trusting a process-per-request lifecycle to tear the
 * connection down. The lock-free mode (lock: false) is what the service
 * provider wires to the read-only state query, so polling the machine never
 * queues behind a purchase.
 *
 * When no row exists yet, get() provisions the default machine: production
 * boots and fresh test databases share the same bootstrap path.
 */
final class DatabaseVendingMachineRepository implements VendingMachineRepository
{
    private const int SINGLE_ROW_ID = 1;

    private const string TABLE = 'vending_machine';

    /** True between a locking get() and the save() that commits it. */
    private bool $holdsRowLock = false;

    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly bool $lock = true,
    ) {}

    public function get(): VendingMachine
    {
        if (! $this->lock) {
            $row = $this->connection->table(self::TABLE)->find(self::SINGLE_ROW_ID)
                ?? $this->provisionDefaultRow();

            return $this->reconstitute($row);
        }

        $this->abortAbandonedCycle();

        $this->connection->beginTransaction();
        $this->holdsRowLock = true;

        try {
            $row = $this->connection->table(self::TABLE)->lockForUpdate()->find(self::SINGLE_ROW_ID)
                ?? $this->provisionDefaultRow();

            return $this->reconstitute($row);
        } catch (Throwable $exception) {
            $this->connection->rollBack();
            $this->holdsRowLock = false;

            throw $exception;
        }
    }

    public function save(VendingMachine $machine): void
    {
        if (! $this->holdsRowLock) {
            $this->connection->transaction(function () use ($machine): void {
                $this->persistSnapshot($machine);
            });

            return;
        }

        try {
            $this->persistSnapshot($machine);
            $this->connection->commit();
        } catch (Throwable $exception) {
            $this->connection->rollBack();

            throw $exception;
        } finally {
            $this->holdsRowLock = false;
        }
    }

    /**
     * A cycle is abandoned when a domain rule rejects the operation between
     * get() and save(): the handler's exception skips save(), leaving the
     * transaction open and the lock held. Nothing was written, so rolling it
     * back here — before the next cycle takes the lock — discards nothing.
     */
    private function abortAbandonedCycle(): void
    {
        if (! $this->holdsRowLock) {
            return;
        }

        $this->connection->rollBack();
        $this->holdsRowLock = false;
    }

    /**
     * INSERT ... ON CONFLICT DO NOTHING makes concurrent first boots safe:
     * whichever request wins the insert, every request ends up reading (and,
     * in locking mode, locking) the same row.
     */
    private function provisionDefaultRow(): object
    {
        $this->connection->table(self::TABLE)->insertOrIgnore(
            ['id' => self::SINGLE_ROW_ID] + $this->snapshot(DefaultMachine::create()),
        );

        $query = $this->connection->table(self::TABLE);

        if ($this->lock) {
            $query->lockForUpdate();
        }

        return $query->find(self::SINGLE_ROW_ID)
            ?? throw new RuntimeException('Machine row is missing right after provisioning.');
    }

    private function reconstitute(object $row): VendingMachine
    {
        return VendingMachine::reconstitute(
            $this->deserializeProducts($this->stringColumn($row, 'products')),
            $this->deserializeCoins($this->stringColumn($row, 'coin_inventory')),
            $this->deserializeCoins($this->stringColumn($row, 'inserted_coins')),
        );
    }

    private function persistSnapshot(VendingMachine $machine): void
    {
        $this->connection->table(self::TABLE)->updateOrInsert(
            ['id' => self::SINGLE_ROW_ID],
            $this->snapshot($machine),
        );
    }

    /**
     * @return array{products: string, coin_inventory: string, inserted_coins: string}
     */
    private function snapshot(VendingMachine $machine): array
    {
        return [
            'products' => $this->serializeProducts($machine->products()),
            'coin_inventory' => $this->serializeCoins($machine->coinInventory()),
            'inserted_coins' => $this->serializeCoins($machine->insertedCoins()),
        ];
    }

    /**
     * @param  list<Product>  $products
     */
    private function serializeProducts(array $products): string
    {
        return json_encode(
            array_map(
                static fn (Product $product): array => [
                    'selector' => $product->selector(),
                    'priceInCents' => $product->price()->cents(),
                    'stock' => $product->stock(),
                ],
                $products,
            ),
            JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Every denomination is written, zeros included, so an empty collection
     * still encodes as a JSON object and the shape stays uniform.
     */
    private function serializeCoins(CoinCollection $coins): string
    {
        $counts = [];

        foreach (Coin::cases() as $coin) {
            $counts[$coin->value] = $coins->quantityOf($coin);
        }

        return json_encode($counts, JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<Product>
     */
    private function deserializeProducts(string $json): array
    {
        $products = [];

        foreach ($this->decodeArray($json) as $entry) {
            $products[] = $this->productFromEntry($entry);
        }

        return $products;
    }

    private function deserializeCoins(string $json): CoinCollection
    {
        $coins = CoinCollection::empty();

        foreach ($this->decodeArray($json) as $value => $quantity) {
            if (! is_int($value) || ! is_int($quantity)) {
                throw new RuntimeException('Corrupt machine row: malformed coin counts.');
            }

            $coin = Coin::tryFrom($value)
                ?? throw new RuntimeException(sprintf('Corrupt machine row: unknown coin value %d.', $value));

            $coins = $coins->with($coin, $quantity);
        }

        return $coins;
    }

    private function productFromEntry(mixed $entry): Product
    {
        if (! is_array($entry)) {
            throw new RuntimeException('Corrupt machine row: malformed product entry.');
        }

        $selector = $entry['selector'] ?? null;
        $priceInCents = $entry['priceInCents'] ?? null;
        $stock = $entry['stock'] ?? null;

        if (! is_string($selector) || ! is_int($priceInCents) || ! is_int($stock)) {
            throw new RuntimeException('Corrupt machine row: malformed product entry.');
        }

        return Product::create($selector, Money::fromCents($priceInCents), $stock);
    }

    /**
     * @return array<mixed>
     */
    private function decodeArray(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new RuntimeException('Corrupt machine row: expected a JSON array or object.');
        }

        return $decoded;
    }

    private function stringColumn(object $row, string $column): string
    {
        $value = get_object_vars($row)[$column] ?? null;

        if (! is_string($value)) {
            throw new RuntimeException(sprintf('Corrupt machine row: column "%s" is not a string.', $column));
        }

        return $value;
    }
}
