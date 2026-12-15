<?php

namespace App\Actions;

use App\Enums\StockMovementType;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PerformStockOpname
{
    public function __construct(private MoveStock $moveStock) {}

    /**
     * Samakan saldo dengan hitungan fisik. Selisih dihitung dari saldo terkunci saat ini, bukan dari angka
     * yang tampil di layar, dan menjadi satu mutasi penyesuaian per bahan. Selisih 0 tidak membuat mutasi.
     *
     * @param  array<int, int|string>  $counts  item_id => stok fisik (satuan terkecil)
     * @return Collection<int, StockMovement>
     */
    public function execute(array $counts, string $alasan, User $user): Collection
    {
        $alasan = trim($alasan);
        if ($alasan === '' || mb_strlen($alasan) > 200) {
            throw ValidationException::withMessages(['alasan' => 'Alasan opname wajib diisi, maksimal 200 karakter.']);
        }
        if ($counts === []) {
            throw ValidationException::withMessages(['fisik' => 'Isi stok fisik minimal satu bahan.']);
        }
        foreach ($counts as $itemId => $fisik) {
            if (filter_var($fisik, FILTER_VALIDATE_INT) === false || (int) $fisik < 0) {
                throw ValidationException::withMessages(["fisik.$itemId" => 'Stok fisik harus bilangan bulat 0 atau lebih.']);
            }
        }

        return DB::transaction(function () use ($counts, $alasan, $user) {
            $items = Item::whereIn('id', array_keys($counts))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $movements = collect();
            foreach ($counts as $itemId => $fisik) {
                $item = $items->get($itemId)
                    ?? throw ValidationException::withMessages(["fisik.$itemId" => 'Bahan tidak ditemukan.']);

                $selisih = (int) $fisik - $item->stok_saat_ini;
                if ($selisih !== 0) {
                    $movements->push($this->moveStock->execute($item, StockMovementType::Penyesuaian, $selisih, $user, "Opname: $alasan"));
                }
            }

            return $movements;
        });
    }
}
