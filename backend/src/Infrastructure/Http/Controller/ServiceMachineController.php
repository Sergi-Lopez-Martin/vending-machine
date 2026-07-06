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

    /**
     * Service the machine (technician)
     *
     * Replaces the whole change inventory and sets stock for the given
     * selectors (unlisted products keep their stock). The customer's escrowed
     * coins are untouched. Every accepted denomination (5, 10, 25, 100) must be
     * present in coinInventory.
     *
     * @group Technician
     *
     * @bodyParam coinInventory object required Change stock to load, as denomination(cents) => quantity. All of 5, 10, 25 and 100 are required. Example: {"5": 20, "10": 20, "25": 20, "100": 0}
     * @bodyParam coinInventory.5 integer required Number of 5-cent coins. Example: 20
     * @bodyParam coinInventory.10 integer required Number of 10-cent coins. Example: 20
     * @bodyParam coinInventory.25 integer required Number of 25-cent coins. Example: 20
     * @bodyParam coinInventory.100 integer required Number of 100-cent coins. Example: 0
     * @bodyParam stockBySelector object required Stock to set per selector (may be empty). Example: {"WATER": 9, "SODA": 5}
     *
     * @response 204 scenario="Machine serviced"
     * @response 404 scenario="Unknown selector in stock map" {"error": "UNKNOWN_PRODUCT_SELECTOR", "message": "No product is assigned to selector \"COLA\"."}
     */
    public function __invoke(ServiceMachineRequest $request): Response
    {
        ($this->handler)(new ServiceMachine(
            $request->coinInventory(),
            $request->stockBySelector(),
        ));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
