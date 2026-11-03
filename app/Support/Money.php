<?php

namespace App\Support;

final class Money
{
    public static function format(int $amount, string $currency = 'IDR'): string
    {
        return match ($currency) {
            'IDR' => 'Rp '.number_format($amount, 0, ',', '.'),
            'USD' => '$ '.number_format($amount, 2),
            default => $currency.' '.number_format($amount, 0, ',', '.'),
        };
    }
}
