<?php

namespace App\Enums;

/** Hanya dicatat di order. Tidak ada modul pembayaran. */
enum PaymentMethod: string
{
    case Tunai = 'tunai';
    case Qris = 'qris';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Qris => 'QRIS',
            self::Transfer => 'Transfer',
        };
    }
}
