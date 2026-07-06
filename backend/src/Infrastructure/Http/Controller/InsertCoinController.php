<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Controller;

use Illuminate\Http\Response;
use VendingMachine\Application\Command\InsertCoin;
use VendingMachine\Application\Command\InsertCoinHandler;
use VendingMachine\Infrastructure\Http\Request\InsertCoinRequest;

final readonly class InsertCoinController
{
    public function __construct(private InsertCoinHandler $handler) {}

    /**
     * Insert a coin
     *
     * Insert a single coin. It is held in escrow (insertedCoins) and counts
     * toward creditInCents; it joins the machine's change inventory only when a
     * sale completes. Accepted denominations are 5, 10, 25 and 100 cents.
     *
     * @group Customer
     *
     * @bodyParam coin integer required The coin value in cents. Example: 25
     *
     * @response 204 scenario="Coin accepted"
     * @response 422 scenario="Denomination not accepted" {"error": "UNACCEPTED_COIN", "message": "The machine does not accept 3-cent coins."}
     */
    public function __invoke(InsertCoinRequest $request): Response
    {
        ($this->handler)(new InsertCoin($request->coin()));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
