<?php

declare(strict_types=1);

namespace VendingMachine\Domain\ValueObject;

/**
 * The coin denominations the machine accepts, backed by their value in cents.
 */
enum Coin: int
{
    case FIVE_CENTS = 5;
    case TEN_CENTS = 10;
    case TWENTY_FIVE_CENTS = 25;
    case ONE_UNIT = 100;

    public function money(): Money
    {
        return Money::fromCents($this->value);
    }

    /**
     * Denominations from highest to lowest, the order the greedy change algorithm consumes them in.
     *
     * @return list<self>
     */
    public static function descending(): array
    {
        $coins = self::cases();
        usort($coins, static fn (self $a, self $b): int => $b->value <=> $a->value);

        return $coins;
    }
}
