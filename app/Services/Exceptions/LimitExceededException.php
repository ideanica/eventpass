<?php

namespace App\Services\Exceptions;

class LimitExceededException extends EventPassException
{
    public function __construct(string $message, string $state = 'limit_reached')
    {
        parent::__construct($message);
        $this->state = $state;
    }
}
