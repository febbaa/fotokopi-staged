<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordStockIn
{
    /** Satu-satunya jalur stok masuk: ubah saldo dan tulis ledger dalam satu transaksi. */
    public function execute(Item $item, int $qty, ?string $catatan, User $user): StockMovement
    {
        if ($qty < 1) {
            throw ValidationException::withMessages(['qty' => 'Jumlah stok masuk minimal 1.']);
        }

        return DB::transaction(function () use ($item, $qty, $catatan, $user) {
            Item::whereKey($item->id)->lockForUpdate()->firstOrFail()->increment('stok_saat_ini', $qty);

            return StockMovement::create([
                'item_id' => $item->id,
                'tipe' => StockMovementType::Masuk,
                'qty' => $qty,
                'catatan' => $catatan,
                'user_id' => $user->id,
            ]);
        });
    }
}
