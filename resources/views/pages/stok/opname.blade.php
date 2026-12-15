<?php

use App\Actions\PerformStockOpname;
use App\Models\Item;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Stok opname')] class extends Component
{
    public string $alasan = '';
    /** @var array<int|string, int|string> item_id => stok fisik; kosong = tidak dihitung */
    public array $fisik = [];
    /** @var array<int, array{nama: string, satuan: string, selisih: int}> */
    public array $hasil = [];
    public bool $selesai = false;

    protected function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'max:200'],
            'fisik' => ['required', 'array', 'min:1'],
            'fisik.*' => ['integer', 'min:0', 'max:100000000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['alasan' => 'Alasan', 'fisik' => 'Stok fisik', 'fisik.*' => 'Stok fisik'];
    }

    #[Computed]
    public function items()
    {
        return Item::query()->where('aktif', true)->orderBy('nama')->get();
    }

    public function save(PerformStockOpname $opname): void
    {
        $this->authorize('manage-stock');
        $this->selesai = false;

        // Kolom kosong berarti bahan tidak dihitung; hanya yang diisi diproses.
        $this->fisik = array_filter($this->fisik, fn ($v) => $v !== null && trim((string) $v) !== '');
        $this->validate();

        $allowed = $this->items->pluck('id')->all();
        $counts = array_intersect_key($this->fisik, array_flip($allowed));

        $movements = $opname->execute($counts, $this->alasan, auth()->user());

        $byId = $this->items->keyBy('id');
        $this->hasil = $movements->map(fn ($m) => [
            'nama' => $byId[$m->item_id]->nama, 'satuan' => $byId[$m->item_id]->satuan, 'selisih' => $m->qty,
        ])->all();
        $this->reset('alasan', 'fisik');
        $this->selesai = true;
        unset($this->items);
    }
};
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight">Stok opname</h1>
        <a href="{{ route('stok.index') }}" class="btn">Kembali ke stok</a>
    </div>

    @if ($selesai)
        <section class="card border-ok text-sm" role="status">
            <p class="font-semibold text-ok">Opname disimpan.</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($hasil as $h)
                    <li>{{ $h['nama'] }}: {{ $h['selisih'] > 0 ? '+' : '' }}{{ number_format($h['selisih'], 0, ',', '.') }} {{ $h['satuan'] }}</li>
                @endforeach
            </ul>
            @if ($hasil === []) <p>Semua hitungan sama dengan stok sistem, tidak ada penyesuaian.</p> @endif
        </section>
    @endif

    <form wire:submit="save" class="space-y-6">
        <section class="card max-w-xl">
            <label for="alasan" class="mb-1 block text-xs font-semibold text-muted">Alasan opname (wajib)</label>
            <input id="alasan" wire:model="alasan" class="input" placeholder="mis. Opname akhir bulan">
            @error('alasan') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
        </section>

        <section class="card overflow-x-auto" aria-labelledby="hitungan">
            <h2 id="hitungan" class="mb-1 font-semibold">Hitungan fisik</h2>
            <p class="mb-3 text-sm text-muted">Isi hanya bahan yang dihitung; kolom kosong dilewati. Selisih final dihitung ulang dari stok terbaru saat disimpan.</p>
            @error('fisik') <p class="mb-2 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
            <table class="w-full text-sm">
                <thead><tr class="border-b border-line text-left text-xs text-muted">
                    <th class="p-3">Bahan</th><th class="p-3 text-right">Stok sistem</th>
                    <th class="p-3">Stok fisik</th><th class="p-3 text-right">Selisih</th>
                </tr></thead>
                <tbody>
                @foreach ($this->items as $i)
                    @php($input = $fisik[$i->id] ?? '')
                    @php($selisih = $input === '' || ! is_numeric($input) ? null : (int) $input - $i->stok_saat_ini)
                    <tr wire:key="op{{ $i->id }}" class="border-b border-line/60">
                        <td class="p-3 font-medium">{{ $i->nama }}</td>
                        <td class="p-3 text-right">{{ number_format($i->stok_saat_ini, 0, ',', '.') }} {{ $i->satuan }}</td>
                        <td class="p-3">
                            <input type="number" min="0" wire:model.live.debounce.300ms="fisik.{{ $i->id }}" aria-label="Stok fisik {{ $i->nama }}" class="input max-w-40">
                            @error("fisik.$i->id") <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                        </td>
                        <td class="p-3 text-right font-medium">
                            @if ($selisih === null) <span class="text-muted">-</span>
                            @elseif ($selisih === 0) Sama
                            @else <span class="{{ $selisih > 0 ? 'text-ok' : 'text-danger' }}">{{ $selisih > 0 ? 'Lebih' : 'Kurang' }} {{ number_format(abs($selisih), 0, ',', '.') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <div><button class="btn btn-primary" wire:loading.attr="disabled">Simpan opname</button></div>
    </form>
</div>
