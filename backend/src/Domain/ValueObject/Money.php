<?php

declare(strict_types=1);

namespace VendingMachine\Domain\ValueObject;

use InvalidArgumentException;

/**
 * A monetary amount expressed in integer cents. Immutable; never negative.
 */
final readonly class Money
{
    private function __construct(private int $cents)
    {
        if ($cents < 0) {
            throw new InvalidArgumentException(
                sprintf('Money cannot be negative, got %d cents.', $cents),
            );
        }
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function isGreaterThanOrEqualTo(self $other): bool
    {
        return $this->cents >= $other->cents;
    }

    public function isLessThan(self $other): bool
    {
        return $this->cents < $other->cents;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }
}
