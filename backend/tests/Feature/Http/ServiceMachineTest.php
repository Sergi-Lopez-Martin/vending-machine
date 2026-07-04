<?php

declare(strict_types=1);

it('replaces the coin inventory and sets stock per selector', function (): void {
    $this->postJson('/api/machine/coins', ['coin' => 25])->assertNoContent();

    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => 20, '10' => 0, '25' => 0, '100' => 2],
        'stockBySelector' => ['WATER' => 9],
    ])->assertNoContent();

    // The technician replaced change and stock; the customer's escrowed
    // credit is untouched, and so is the stock of unserviced products.
    $this->getJson('/api/machine')
        ->assertOk()
        ->assertJson([
            'creditInCents' => 25,
            'insertedCoins' => ['5' => 0, '10' => 0, '25' => 1, '100' => 0],
            'coinInventory' => ['5' => 20, '10' => 0, '25' => 0, '100' => 2],
        ])
        ->assertJsonPath('products.0.stock', 9)
        ->assertJsonPath('products.1.stock', 5)
        ->assertJsonPath('products.2.stock', 5);
});

it('accepts a coins-only service with an empty stock map', function (): void {
    $this->putJson('/api/machine/service', [
        'coinInventory' => ['5' => 1, '10' => 1, '25' => 1, '100' => 1],
        'stockBySelector' => [],
    ])->assertNoContent();

    $this->getJson('/api/machine')
        ->assertOk()
        ->assertJson(['coinInventory' => ['5' => 1, '10' => 1, '25' => 1, '100' => 1]]);
});
