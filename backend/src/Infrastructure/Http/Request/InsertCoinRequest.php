<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Boundary validation only checks the shape: whether the machine accepts the
 * denomination is an application-layer rule (UnacceptedCoin), so it is not
 * duplicated here and stays testable over HTTP.
 */
final class InsertCoinRequest extends FormRequest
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
            'coin' => ['required', 'integer'],
        ];
    }

    public function coin(): int
    {
        return $this->integer('coin');
    }
}
