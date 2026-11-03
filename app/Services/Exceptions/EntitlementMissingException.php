<?php

namespace App\Services\Exceptions;

class EntitlementMissingException extends EventPassException
{
    protected int $statusCode = 403;

    protected string $state = 'no_entitlement';

    public function __construct(string $message = 'Event ini belum memiliki entitlement. Hubungi admin untuk penugasan paket.')
    {
        parent::__construct($message);
    }
}
