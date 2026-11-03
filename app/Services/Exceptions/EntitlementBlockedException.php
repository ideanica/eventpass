<?php

namespace App\Services\Exceptions;

class EntitlementBlockedException extends EventPassException
{
    protected int $statusCode = 403;

    public function __construct(string $message, string $state = 'entitlement_expired')
    {
        parent::__construct($message);
        $this->state = $state;
    }
}
