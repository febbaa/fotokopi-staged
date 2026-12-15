<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nomor', 'nama_pelanggan', 'metode_bayar', 'status', 'diskon_persen', 'diskon', 'total', 'catatan',
    'alasan_batal', 'dibuat_oleh', 'dibatalkan_oleh', 'dibatalkan_pada',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'metode_bayar' => PaymentMethod::class,
            'status' => OrderStatus::class,
            'diskon_persen' => 'integer',
            'diskon' => 'integer',
            'total' => 'integer',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /** Order yang dihitung di dashboard dan laporan: semua kecuali Batal. */
    public function scopeCounted(Builder $query): void
    {
        $query->where('status', '!=', OrderStatus::Batal);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }
}
