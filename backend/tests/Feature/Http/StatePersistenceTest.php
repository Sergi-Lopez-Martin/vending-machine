<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| State survives across separate HTTP requests
|--------------------------------------------------------------------------
|
| Nothing about the machine lives in PHP memory between requests: every
| request reloads the aggregate from the PostgreSQL row and writes it back.
| Each postJson()/getJson() call below is an independent HTTP request
| through the full stack, so the only way the later requests can see the
| earlier coins is through the database.
|
*/

it('accumulates state across separate HTTP requests through the database', function (): void {
    $this->postJson('/api/machine/coins', ['coin' => 100])->assertNoContent();
    $this->postJson('/api/machine/coins', ['coin' => 25])->assertNoContent();

    // A later, unrelated request observes the accumulated state.
    $this->getJson('/api/machine')
        ->assertOk()
        ->assertJson([
            'creditInCents' => 125,
            'insertedCoins' => ['5' => 0, '10' => 0, '25' => 1, '100' => 1],
        ]);

    // And the state lives in the machine row, not in any in-process cache.
    $row = DB::table('vending_machine')->find(1);

    expect($row)->not->toBeNull()
        ->and(json_decode((string) $row->inserted_coins, true))
        ->toBe(['5' => 0, '10' => 0, '25' => 1, '100' => 1]);
});
