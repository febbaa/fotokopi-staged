<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelOrder
{
    public function __construct(private MoveStock $moveStock) {}

    /** Batalkan order dan kembalikan stok lewat mutasi balik; mutasi lama tidak dihapus. Otorisasi di pemanggil. */
    public function execute(Order $order, string $alasan, User $user): Order
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan pembatalan wajib diisi.']);
        }
        if (mb_strlen($alasan) > 255) {
            throw ValidationException::withMessages(['alasan' => 'Alasan pembatalan maksimal 255 karakter.']);
        }

        return DB::transaction(function () use ($order, $alasan, $user) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status === OrderStatus::Batal) {
                throw ValidationException::withMessages(['alasan' => 'Order ini sudah dibatalkan.']);
            }

            // Balik dari ledger, bukan dari pemetaan layanan saat ini (pemetaan bisa sudah berubah).
            $keluar = StockMovement::where('order_id', $order->id)
                ->where('tipe', StockMovementType::KeluarOrder)->get()->groupBy('item_id');
            $items = Item::whereIn('id', $keluar->keys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($keluar as $itemId => $movements) {
                $this->moveStock->execute(
                    $items[$itemId], StockMovementType::BatalOrder, -$movements->sum('qty'), $user, "Batal {$order->nomor}", $order->id,
                );
            }

            $order->update([
                'status' => OrderStatus::Batal,
                'alasan_batal' => $alasan,
                'dibatalkan_oleh' => $user->id,
                'dibatalkan_pada' => now(),
            ]);

            return $order;
        });
    }
}
