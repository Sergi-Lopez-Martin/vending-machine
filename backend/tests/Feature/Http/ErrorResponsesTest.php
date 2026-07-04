<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| The API's error contract
|--------------------------------------------------------------------------
|
| Business rejections carry {"error": <CODE>, "message": <text>} with a
| status per rule: 404 unknown selector, 409 machine-state conflicts,
| 422 unprocessable requests. Shape violations are rejected before any
| handler runs, with Laravel's standard validation body.
|
*/

it('rejects a purchase for an unknown selector with 404', function (): void {
    $this->postJson('/api/machine/purchase', ['selector' => 'COLA'])
        ->assertNotFound()
        ->assertExactJson([
            'error' => 'UNKNOWN_PRODUCT_SELECTOR',
            'message' => 'No product is assigned to selector "COLA".',
        ]);
});

it('rejects a purchase of an out-of-stock product with 409 and preserves the credit', function (): void {
    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => 10, '10' => 10, '25' => 10, '100' => 0],
        'stockBySelector' => ['WATER' => 0],
    ])->assertNoContent();
    $this->postJson('/api/machine/coins', ['coin' => 100])->assertNoContent();

    $this->postJson('/api/machine/purchase', ['selector' => 'WATER'])
        ->assertStatus(409)
        ->assertJson(['error' => 'PRODUCT_OUT_OF_STOCK']);

    $this->getJson('/api/machine')->assertJson(['creditInCents' => 100]);
});

it('rejects a purchase with insufficient credit with 422', function (): void {
    $this->postJson('/api/machine/coins', ['coin' => 10])->assertNoContent();

    $this->postJson('/api/machine/purchase', ['selector' => 'SODA'])
        ->assertStatus(422)
        ->assertJson(['error' => 'INSUFFICIENT_CREDIT']);
});

it('refuses the sale with 409 and preserves the credit when exact change cannot be formed', function (): void {
    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => 0, '10' => 0, '25' => 0, '100' => 0],
        'stockBySelector' => [],
    ])->assertNoContent();
    $this->postJson('/api/machine/coins', ['coin' => 100])->assertNoContent();

    $this->postJson('/api/machine/purchase', ['selector' => 'WATER'])
        ->assertStatus(409)
        ->assertJson(['error' => 'CANNOT_FORM_EXACT_CHANGE']);

    // The sale was refused, not the coins: the customer's credit survives.
    $this->getJson('/api/machine')->assertJson(['creditInCents' => 100]);
});

it('rejects a denomination the machine does not accept with 422', function (): void {
    $this->postJson('/api/machine/coins', ['coin' => 3])
        ->assertStatus(422)
        ->assertExactJson([
            'error' => 'UNACCEPTED_COIN',
            'message' => 'The machine does not accept 3-cent coins.',
        ]);
});

it('rejects servicing stock for an unknown selector with 404', function (): void {
    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => 1, '10' => 1, '25' => 1, '100' => 1],
        'stockBySelector' => ['COLA' => 5],
    ])
        ->assertNotFound()
        ->assertJson(['error' => 'UNKNOWN_PRODUCT_SELECTOR']);
});

it('rejects an insert-coin request without an integer coin', function (): void {
    $this->postJson('/api/machine/coins', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('coin');

    $this->postJson('/api/machine/coins', ['coin' => 'abc'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('coin');
});

it('rejects a purchase request without a selector', function (): void {
    $this->postJson('/api/machine/purchase', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors('selector');
});

it('rejects a service request with an incomplete coin inventory', function (): void {
    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => 1, '10' => 1, '25' => 1],
        'stockBySelector' => [],
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('coinInventory.100');
});

it('rejects a service request with an unknown denomination', function (): void {
    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => 1, '10' => 1, '25' => 1, '100' => 1, '7' => 1],
        'stockBySelector' => [],
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('coinInventory');
});

it('rejects a service request with negative quantities', function (): void {
    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => -1, '10' => 1, '25' => 1, '100' => 1],
        'stockBySelector' => [],
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('coinInventory.5');

    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => 1, '10' => 1, '25' => 1, '100' => 1],
        'stockBySelector' => ['WATER' => -1],
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('stockBySelector.WATER');
});
