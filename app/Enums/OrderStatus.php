<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Antri = 'antri';
    case Proses = 'proses';
    case Selesai = 'selesai';
    case Diambil = 'diambil';
    case Batal = 'batal';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Urutan alur maju; Batal di luar alur. */
    public function rank(): int
    {
        return match ($this) {
            self::Antri => 1,
            self::Proses => 2,
            self::Selesai => 3,
            self::Diambil => 4,
            self::Batal => 0,
        };
    }

    /** Status yang boleh dipilih saat order dibuat. */
    public static function forNewOrder(): array
    {
        return [self::Antri, self::Proses, self::Selesai];
    }
}
