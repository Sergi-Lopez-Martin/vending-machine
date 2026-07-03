<?php

declare(strict_types=1);

namespace VendingMachine\Domain\Event;

/**
 * Marker for events recorded by the aggregate. An extension point: listeners
 * and a dispatcher can be added later without touching the domain.
 */
interface DomainEvent {}
