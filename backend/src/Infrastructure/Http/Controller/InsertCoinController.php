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

    public function __invoke(InsertCoinRequest $request): Response
    {
        ($this->handler)(new InsertCoin($request->coin()));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
