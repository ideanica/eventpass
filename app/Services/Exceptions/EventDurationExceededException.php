<?php

namespace App\Services\Exceptions;

class EventDurationExceededException extends EventPassException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
        $this->state = 'duration_exceeded';
    }
}
