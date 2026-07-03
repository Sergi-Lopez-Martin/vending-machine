<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Exception;

use Exception;

/**
 * Base class for every business-rule violation raised by the domain.
 */
abstract class VendingMachineException extends Exception {}
