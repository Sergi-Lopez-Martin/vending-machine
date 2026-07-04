<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Aggregate;

use InvalidArgumentException;
use VendingMachine\Domain\Entity\Product;
use VendingMachine\Domain\Event\CoinsReturned;
use VendingMachine\Domain\Event\DomainEvent;
use VendingMachine\Domain\Event\ProductVended;
use VendingMachine\Domain\Exception\CannotFormExactChange;
use VendingMachine\Domain\Exception\InsufficientCredit;
use VendingMachine\Domain\Exception\ProductOutOfStock;
use VendingMachine\Domain\Exception\UnknownProductSelector;
use VendingMachine\Domain\Service\ChangeCalculator;
use VendingMachine\Domain\ValueObject\Coin;
use VendingMachine\Domain\ValueObject\CoinCollection;
use VendingMachine\Domain\ValueObject\Money;

/**
 * Aggregate root: guards every business invariant of the machine.
 *
 * Inserted coins sit in escrow during a transaction: change is formed from the
 * machine's own coin inventory only, and the escrowed coins join that inventory
 * when — and only when — a sale completes. Every rejected operation leaves the
 * machine untouched, the customer's credit included.
 */
final class VendingMachine
{
    /** @var array<string, Product> */
    private array $products = [];

    /** @var list<DomainEvent> */
    private array $recordedEvents = [];

    private readonly ChangeCalculator $changeCalculator;

    /**
     * @param  list<Product>  $products
     */
    private function __construct(
        array $products,
        private CoinCollection $coinInventory,
        private CoinCollection $insertedCoins,
    ) {
        $this->changeCalculator = new ChangeCalculator;

        foreach ($products as $product) {
            if (isset($this->products[$product->selector()])) {
                throw new InvalidArgumentException(
                    sprintf('Duplicate product selector "%s" in the catalog.', $product->selector()),
                );
            }

            $this->products[$product->selector()] = $product;
        }
    }

    /**
     * @param  list<Product>  $products
     */
    public static function create(array $products, CoinCollection $coinInventory): self
    {
        return new self($products, $coinInventory, CoinCollection::empty());
    }

    /**
     * Rebuilds a machine from persisted state, escrowed coins included.
     * Meant for persistence adapters only.
     *
     * @param  list<Product>  $products
     */
    public static function reconstitute(
        array $products,
        CoinCollection $coinInventory,
        CoinCollection $insertedCoins,
    ): self {
        return new self($products, $coinInventory, $insertedCoins);
    }

    public function insertCoin(Coin $coin): void
    {
        $this->insertedCoins = $this->insertedCoins->with($coin);
    }

    public function credit(): Money
    {
        return $this->insertedCoins->total();
    }

    /**
     * RETURN-COIN: gives back the exact coins inserted, not an equivalent amount.
     */
    public function returnCoins(): CoinCollection
    {
        $returned = $this->insertedCoins;
        $this->insertedCoins = CoinCollection::empty();

        if (! $returned->isEmpty()) {
            $this->recordedEvents[] = new CoinsReturned($returned);
        }

        return $returned;
    }

    /**
     * GET-{PRODUCT}: dispenses the product behind the selector and returns the
     * change to give back. On success the escrowed coins join the inventory.
     *
     * @throws UnknownProductSelector
     * @throws ProductOutOfStock
     * @throws InsufficientCredit
     * @throws CannotFormExactChange when the sale is refused for lack of change
     */
    public function vend(string $selector): CoinCollection
    {
        $product = $this->productBySelector($selector);

        if (! $product->hasStock()) {
            throw ProductOutOfStock::forSelector($selector);
        }

        if ($this->credit()->isLessThan($product->price())) {
            throw InsufficientCredit::forPurchase($product->price(), $this->credit());
        }

        $changeAmount = $this->credit()->subtract($product->price());
        $change = $this->changeCalculator->calculate($changeAmount, $this->coinInventory);

        $this->coinInventory = $this->coinInventory->subtract($change)->merge($this->insertedCoins);
        $this->insertedCoins = CoinCollection::empty();
        $product->decrementStock();

        $this->recordedEvents[] = new ProductVended($selector, $product->price(), $change);

        return $change;
    }

    /**
     * SERVICE: a technician replaces the change inventory and sets stock per
     * selector. Coins inserted by a customer mid-transaction are left untouched.
     *
     * @param  array<string, int>  $stockBySelector
     *
     * @throws UnknownProductSelector
     */
    public function service(CoinCollection $coinInventory, array $stockBySelector): void
    {
        foreach (array_keys($stockBySelector) as $selector) {
            $this->productBySelector($selector);
        }

        foreach ($stockBySelector as $selector => $stock) {
            $this->productBySelector($selector)->replaceStock($stock);
        }

        $this->coinInventory = $coinInventory;
    }

    /**
     * @return list<Product>
     */
    public function products(): array
    {
        return array_values($this->products);
    }

    public function coinInventory(): CoinCollection
    {
        return $this->coinInventory;
    }

    public function insertedCoins(): CoinCollection
    {
        return $this->insertedCoins;
    }

    /**
     * Hands over the events recorded so far and clears the buffer.
     *
     * @return list<DomainEvent>
     */
    public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }

    private function productBySelector(string $selector): Product
    {
        return $this->products[$selector]
            ?? throw UnknownProductSelector::forSelector($selector);
    }
}
