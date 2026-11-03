<?php

namespace App\Services\Exceptions;

class PlanNotAvailableException extends EventPassException
{
    protected int $statusCode = 422;

    protected string $state = 'plan_unavailable';
}
