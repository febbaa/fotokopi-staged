<?php

namespace App\Enums;

enum StockStatus: string
{
    case Aman = 'aman';
    case Menipis = 'menipis';
    case Habis = 'habis';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public static function for(int $stok, int $minimum): self
    {
        return match (true) {
            $stok <= 0 => self::Habis,
            $stok <= $minimum => self::Menipis,
            default => self::Aman,
        };
    }
}
