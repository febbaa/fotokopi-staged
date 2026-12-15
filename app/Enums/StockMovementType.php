<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Masuk = 'masuk';
    case KeluarOrder = 'keluar_order';
    case BatalOrder = 'batal_order';
    case Penyesuaian = 'penyesuaian';

    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Stok masuk',
            self::KeluarOrder => 'Keluar (order)',
            self::BatalOrder => 'Batal order',
            self::Penyesuaian => 'Penyesuaian',
        };
    }
}
