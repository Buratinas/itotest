<?php

declare(strict_types=1);

namespace App\Exception;

final class EventCapacityReachedException extends \DomainException
{
    public function __construct(string $message = 'This event is already full.')
    {
        parent::__construct($message);
    }
}
