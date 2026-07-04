<?php

declare(strict_types=1);

namespace VendingMachine\Infrastructure\Http\Controller;

use Illuminate\Http\Response;
use VendingMachine\Application\Command\ServiceMachine;
use VendingMachine\Application\Command\ServiceMachineHandler;
use VendingMachine\Infrastructure\Http\Request\ServiceMachineRequest;

final readonly class ServiceMachineController
{
    public function __construct(private ServiceMachineHandler $handler) {}

    public function __invoke(ServiceMachineRequest $request): Response
    {
        ($this->handler)(new ServiceMachine(
            $request->coinInventory(),
            $request->stockBySelector(),
        ));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
