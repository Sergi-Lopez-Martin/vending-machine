<?php

declare(strict_types=1);

it('exposes the full machine state as the wire contract', function (): void {
    $this->getJson('/api/machine')
        ->assertOk()
        ->assertExactJson([
            'creditInCents' => 0,
            'products' => [
                ['selector' => 'WATER', 'priceInCents' => 65, 'stock' => 5],
                ['selector' => 'JUICE', 'priceInCents' => 100, 'stock' => 5],
                ['selector' => 'SODA', 'priceInCents' => 150, 'stock' => 5],
            ],
            'insertedCoins' => ['5' => 0, '10' => 0, '25' => 0, '100' => 0],
            'coinInventory' => ['5' => 10, '10' => 10, '25' => 10, '100' => 0],
        ]);
});

it('reflects inserted coins in the credit and the escrow', function (): void {
    $this->postJson('/api/machine/coins', ['coin' => 25])->assertNoContent();
    $this->postJson('/api/machine/coins', ['coin' => 10])->assertNoContent();

    $this->getJson('/api/machine')
        ->assertOk()
        ->assertJson([
            'creditInCents' => 35,
            'insertedCoins' => ['5' => 0, '10' => 1, '25' => 1, '100' => 0],
        ]);
});
