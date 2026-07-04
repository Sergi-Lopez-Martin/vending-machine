<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Boundary validation only checks the shape: an unknown selector is the
 * domain's 404, not a validation failure.
 */
final class PurchaseProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'selector' => ['required', 'string'],
        ];
    }

    public function selector(): string
    {
        return $this->string('selector')->toString();
    }
}
