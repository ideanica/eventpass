<?php

namespace App\Services\Billing;

use App\Models\Transaction;

interface PaymentGateway
{
    /** @return array{success:bool,reference:string,message:string} */
    public function charge(Transaction $transaction): array;

    /** @return array{success:bool,reference:string,message:string} */
    public function refund(Transaction $transaction): array;
}
