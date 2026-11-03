<?php

namespace App\Services\Exceptions;

use RuntimeException;

class EventPassException extends RuntimeException
{
    protected int $statusCode = 422;

    protected string $state = 'blocked';

    public function publicMessage(): string
    {
        return $this->getMessage();
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function state(): string
    {
        return $this->state;
    }
}
