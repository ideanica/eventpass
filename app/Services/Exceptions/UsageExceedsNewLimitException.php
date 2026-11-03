<?php

namespace App\Services\Exceptions;

class UsageExceedsNewLimitException extends EventPassException
{
    protected int $statusCode = 422;

    protected string $state = 'upgrade_conflict';

    /** @param array<int,string> $conflicts */
    public function __construct(array $conflicts)
    {
        parent::__construct(
            'Upgrade ditolak: pemakaian saat ini melebihi batas paket baru ('
            .implode('; ', $conflicts).'). Selesaikan konflik terlebih dahulu.'
        );
    }
}
