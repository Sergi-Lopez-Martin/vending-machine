<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Request;

use Illuminate\Foundation\Http\FormRequest;
use LogicException;

/**
 * SERVICE replaces the whole coin inventory, so all denominations must be
 * present — a partial map would be ambiguous. The denomination list is
 * deliberately repeated at this boundary instead of derived from the domain
 * enum: HTTP validation stays independent of domain validation.
 */
final class ServiceMachineRequest extends FormRequest
{
    private const array COIN_VALUES = [5, 10, 25, 100];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $rules = [
            'coinInventory' => ['required', 'array:'.implode(',', self::COIN_VALUES)],
            'stockBySelector' => ['present', 'array'],
            'stockBySelector.*' => ['integer', 'min:0'],
        ];

        foreach (self::COIN_VALUES as $value) {
            $rules[sprintf('coinInventory.%d', $value)] = ['required', 'integer', 'min:0'];
        }

        return $rules;
    }

    /**
     * @return array<int, int>
     */
    public function coinInventory(): array
    {
        $counts = [];

        foreach (self::COIN_VALUES as $value) {
            $counts[$value] = $this->integer(sprintf('coinInventory.%d', $value));
        }

        return $counts;
    }

    /**
     * @return array<string, int>
     */
    public function stockBySelector(): array
    {
        $stock = [];

        foreach ($this->array('stockBySelector') as $selector => $quantity) {
            if (! is_numeric($quantity)) {
                throw new LogicException('stockBySelector values are validated as integers before this accessor runs.');
            }

            $stock[(string) $selector] = (int) $quantity;
        }

        return $stock;
    }
}
