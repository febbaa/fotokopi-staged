<?php

namespace App\Models;

use App\Enums\StockStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// stok_saat_ini sengaja tidak fillable: hanya diubah action mutasi stok (tahap 3).
#[Fillable(['nama', 'satuan', 'stok_minimum', 'aktif'])]
class Item extends Model
{
    protected function casts(): array
    {
        return [
            'stok_minimum' => 'integer',
            'stok_saat_ini' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function status(): StockStatus
    {
        return StockStatus::for($this->stok_saat_ini, $this->stok_minimum);
    }
}
