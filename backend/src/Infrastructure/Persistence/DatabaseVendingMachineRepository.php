<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Persistence;

use Illuminate\Database\ConnectionInterface;
use RuntimeException;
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
 * When no row exists yet, get() provisions the default machine: production
 * boots and fresh test databases share the same bootstrap path.
 */
final readonly class DatabaseVendingMachineRepository implements VendingMachineRepository
{
    private const int SINGLE_ROW_ID = 1;

    private const string TABLE = 'vending_machine';

    public function __construct(private ConnectionInterface $connection) {}

    public function get(): VendingMachine
    {
        $row = $this->connection->table(self::TABLE)->find(self::SINGLE_ROW_ID);

        if ($row === null) {
            $machine = DefaultMachine::create();
            $this->save($machine);

            return $machine;
        }

        return VendingMachine::reconstitute(
            $this->deserializeProducts($this->stringColumn($row, 'products')),
            $this->deserializeCoins($this->stringColumn($row, 'coin_inventory')),
            $this->deserializeCoins($this->stringColumn($row, 'inserted_coins')),
        );
    }

    public function save(VendingMachine $machine): void
    {
        $this->connection->table(self::TABLE)->updateOrInsert(
            ['id' => self::SINGLE_ROW_ID],
            [
                'products' => $this->serializeProducts($machine->products()),
                'coin_inventory' => $this->serializeCoins($machine->coinInventory()),
                'inserted_coins' => $this->serializeCoins($machine->insertedCoins()),
            ],
        );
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
