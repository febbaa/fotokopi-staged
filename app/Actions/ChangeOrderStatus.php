<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChangeOrderStatus
{
    /** Status hanya maju (boleh melompat). Mundur hanya untuk yang punya revert-order-status. Batal lewat CancelOrder. */
    public function execute(Order $order, OrderStatus $to, User $user): Order
    {
        return DB::transaction(function () use ($order, $to, $user) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === OrderStatus::Batal) {
                throw ValidationException::withMessages(['status' => 'Order yang sudah dibatalkan tidak bisa diubah.']);
            }
            if ($to === OrderStatus::Batal) {
                throw ValidationException::withMessages(['status' => 'Pembatalan dilakukan lewat aksi batalkan order.']);
            }
            if ($to === $order->status) {
                throw ValidationException::withMessages(['status' => 'Order sudah berstatus '.$to->label().'.']);
            }
            if ($to->rank() < $order->status->rank() && ! Gate::forUser($user)->allows('revert-order-status')) {
                throw new AuthorizationException('Hanya admin yang boleh memundurkan status order.');
            }

            $order->update(['status' => $to]);

            return $order;
        });
    }
}
