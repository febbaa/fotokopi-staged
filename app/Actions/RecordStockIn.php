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
    public function __construct(private MoveStock $moveStock) {}

    public function execute(Item $item, int $qty, ?string $catatan, User $user): StockMovement
    {
        if ($qty < 1) {
            throw ValidationException::withMessages(['qty' => 'Jumlah stok masuk minimal 1.']);
        }

        return DB::transaction(function () use ($item, $qty, $catatan, $user) {
            $locked = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();

            return $this->moveStock->execute($locked, StockMovementType::Masuk, $qty, $user, $catatan);
        });
    }
}
