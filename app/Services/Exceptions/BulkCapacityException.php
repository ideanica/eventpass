<?php

namespace App\Services\Exceptions;

class BulkCapacityException extends EventPassException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
        $this->state = 'bulk_capacity';
    }
}
