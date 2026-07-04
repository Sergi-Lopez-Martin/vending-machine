<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Acceptance examples from the problem statement, end-to-end over HTTP
|--------------------------------------------------------------------------
|
| Each test drives the real stack: routes, controllers, handlers, the
| aggregate and the persistent repository on a fresh database, which the
| repository provisions with the default machine (WATER 0.65, JUICE 1.00,
| SODA 1.50, stock 5 each; change: 10 x 0.05, 10 x 0.10, 10 x 0.25).
|
*/

// Example 1: 1, 0.25, 0.25, GET-SODA -> SODA
it('vends a SODA paid with exact credit and gives no change', function (): void {
    $this->postJson('/api/machine/coins', ['coin' => 100])->assertNoContent();
    $this->postJson('/api/machine/coins', ['coin' => 25])->assertNoContent();
    $this->postJson('/api/machine/coins', ['coin' => 25])->assertNoContent();

    $this->postJson('/api/machine/purchase', ['selector' => 'SODA'])
        ->assertOk()
        ->assertExactJson(['product' => 'SODA', 'changeInCents' => []]);

    // The sale completed: credit cleared, stock decremented, and the
    // escrowed coins joined the machine's change inventory.
    $this->getJson('/api/machine')
        ->assertOk()
        ->assertJson([
            'creditInCents' => 0,
            'coinInventory' => ['5' => 10, '10' => 10, '25' => 12, '100' => 1],
        ])
        ->assertJsonPath('products.2.selector', 'SODA')
        ->assertJsonPath('products.2.stock', 4);
});

// Example 2: 0.10, 0.10, RETURN-COIN -> 0.10, 0.10
it('returns the exact coins inserted on RETURN-COIN', function (): void {
    $this->postJson('/api/machine/coins', ['coin' => 10])->assertNoContent();
    $this->postJson('/api/machine/coins', ['coin' => 10])->assertNoContent();

    $this->postJson('/api/machine/coins/return')
        ->assertOk()
        ->assertExactJson(['returnedCoins' => [10, 10]]);

    // Escrowed coins never touched the machine's change inventory.
    $this->getJson('/api/machine')
        ->assertOk()
        ->assertJson([
            'creditInCents' => 0,
            'coinInventory' => ['5' => 10, '10' => 10, '25' => 10, '100' => 0],
        ]);
});

// Example 3: 1, GET-WATER -> WATER, 0.25, 0.10
it('vends a WATER and gives 0.25 and 0.10 as change', function (): void {
    $this->postJson('/api/machine/coins', ['coin' => 100])->assertNoContent();

    $this->postJson('/api/machine/purchase', ['selector' => 'WATER'])
        ->assertOk()
        ->assertExactJson(['product' => 'WATER', 'changeInCents' => [25, 10]]);
});
