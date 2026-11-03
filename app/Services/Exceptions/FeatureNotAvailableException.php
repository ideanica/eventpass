<?php

namespace App\Services\Exceptions;

class FeatureNotAvailableException extends EventPassException
{
    protected int $statusCode = 403;

    protected string $state = 'feature_disabled';

    public function __construct(string $message = 'Fitur ini tidak termasuk dalam paket event tersebut.')
    {
        parent::__construct($message);
    }
}
