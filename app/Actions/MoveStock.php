<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;

/**
 * Satu-satunya tempat saldo bahan berubah: ubah stok_saat_ini dan tulis satu baris ledger.
 * Pemanggil wajib sudah berada di dalam DB::transaction dan memegang lockForUpdate pada $item.
 */
class MoveStock
{
    public function execute(Item $item, StockMovementType $tipe, int $qty, User $user, ?string $catatan = null, ?int $orderId = null): StockMovement
    {
        $item->increment('stok_saat_ini', $qty);

        return StockMovement::create([
            'item_id' => $item->id,
            'tipe' => $tipe,
            'qty' => $qty,
            'order_id' => $orderId,
            'catatan' => $catatan,
            'user_id' => $user->id,
        ]);
    }
}
