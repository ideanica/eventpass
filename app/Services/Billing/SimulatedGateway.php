<?php

namespace App\Services\Billing;

use App\Models\Transaction;
use Illuminate\Support\Str;

class SimulatedGateway implements PaymentGateway
{
    public function charge(Transaction $transaction): array
    {
        return [
            'success' => true,
            'reference' => 'SIM-'.strtoupper(Str::random(10)),
            'message' => 'Pembayaran simulasi berhasil — tidak ada dana nyata yang dipindahkan.',
        ];
    }

    public function refund(Transaction $transaction): array
    {
        return [
            'success' => true,
            'reference' => 'SIMR-'.strtoupper(Str::random(10)),
            'message' => 'Refund simulasi berhasil.',
        ];
    }
}
