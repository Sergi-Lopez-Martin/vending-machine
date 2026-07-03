<?php

declare(strict_types=1);

namespace VendingMachine\Domain\ValueObject;

use InvalidArgumentException;

/**
 * An immutable count of coins per denomination. Every operation returns a new instance.
 */
final readonly class CoinCollection
{
    /**
     * @param  array<int, int>  $counts  coin value in cents => quantity; zero quantities are never stored
     */
    private function __construct(private array $counts) {}

    public static function empty(): self
    {
        return new self([]);
    }

    public static function fromCoins(Coin ...$coins): self
    {
        $collection = self::empty();

        foreach ($coins as $coin) {
            $collection = $collection->with($coin);
        }

        return $collection;
    }

    public function with(Coin $coin, int $quantity = 1): self
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException(
                sprintf('Coin quantity cannot be negative, got %d.', $quantity),
            );
        }

        if ($quantity === 0) {
            return $this;
        }

        $counts = $this->counts;
        $counts[$coin->value] = ($counts[$coin->value] ?? 0) + $quantity;

        return new self($counts);
    }

    public function merge(self $other): self
    {
        $merged = $this;

        foreach ($other->counts as $value => $quantity) {
            $merged = $merged->with(Coin::from($value), $quantity);
        }

        return $merged;
    }

    public function subtract(self $other): self
    {
        $counts = $this->counts;

        foreach ($other->counts as $value => $quantity) {
            $available = $counts[$value] ?? 0;

            if ($quantity > $available) {
                throw new InvalidArgumentException(
                    sprintf('Cannot remove %d coin(s) of %d cents: only %d available.', $quantity, $value, $available),
                );
            }

            $counts[$value] = $available - $quantity;

            if ($counts[$value] === 0) {
                unset($counts[$value]);
            }
        }

        return new self($counts);
    }

    public function quantityOf(Coin $coin): int
    {
        return $this->counts[$coin->value] ?? 0;
    }

    public function total(): Money
    {
        $cents = 0;

        foreach ($this->counts as $value => $quantity) {
            $cents += $value * $quantity;
        }

        return Money::fromCents($cents);
    }

    public function isEmpty(): bool
    {
        return $this->counts === [];
    }

    public function equals(self $other): bool
    {
        $ours = $this->counts;
        $theirs = $other->counts;
        ksort($ours);
        ksort($theirs);

        return $ours === $theirs;
    }

    /**
     * Expands the counts into a flat list of coins, highest denomination first.
     *
     * @return list<Coin>
     */
    public function toCoins(): array
    {
        $coins = [];

        foreach (Coin::descending() as $coin) {
            for ($i = 0; $i < $this->quantityOf($coin); $i++) {
                $coins[] = $coin;
            }
        }

        return $coins;
    }
}
