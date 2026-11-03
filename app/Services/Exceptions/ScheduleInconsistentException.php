<?php

namespace App\Services\Exceptions;

class ScheduleInconsistentException extends EventPassException
{
    protected int $statusCode = 422;

    protected string $state = 'schedule_inconsistent';

    public function __construct(string $message = 'Perubahan tanggal menghasilkan status entitlement yang tidak valid. Hubungi admin.')
    {
        parent::__construct($message);
    }
}
