<?php

use App\Actions\CreateOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Service;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Order baru')] class extends Component
{
    public string $nama_pelanggan = '';
    public string $metode_bayar = 'tunai';
    public string $status = 'antri';
    public int|string $diskon_persen = 0;
    public string $catatan = '';
    /** @var array<int, array{service_id: int|string, qty: int|string, spesifikasi: string}> */
    public array $lines = [];

    public function mount(): void
    {
        $this->addLine();
    }

    protected function rules(): array
    {
        return [
            'nama_pelanggan' => ['nullable', 'string', 'max:100'],
            'metode_bayar' => ['required', Rule::enum(PaymentMethod::class)],
            'status' => ['required', Rule::in(array_map(fn ($s) => $s->value, OrderStatus::forNewOrder()))],
            'diskon_persen' => ['required', 'integer', 'between:0,100'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.service_id' => ['required', Rule::exists('services', 'id')->where('aktif', true)],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.spesifikasi' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'nama_pelanggan' => 'Nama pelanggan', 'metode_bayar' => 'Metode bayar', 'status' => 'Status',
            'diskon_persen' => 'Diskon', 'catatan' => 'Catatan', 'lines' => 'Item',
            'lines.*.service_id' => 'Layanan', 'lines.*.qty' => 'Jumlah', 'lines.*.spesifikasi' => 'Spesifikasi',
        ];
    }

    #[Computed]
    public function services()
    {
        return Service::query()->where('aktif', true)->orderBy('nama')->get()->keyBy('id');
    }

    public function addLine(): void
    {
        $this->lines[] = ['service_id' => '', 'qty' => 1, 'spesifikasi' => ''];
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function save(CreateOrder $createOrder)
    {
        $this->authorize('manage-orders');
        $data = $this->validate();

        $order = $createOrder->execute(auth()->user(), $data);

        return $this->redirectRoute('orders.show', $order);
    }

    /** @return array{subtotal: int, diskon: int, total: int} pratinjau; angka resmi dihitung CreateOrder. */
    public function with(): array
    {
        $subtotal = collect($this->lines)->sum(fn ($l) => ($this->services->get((int) $l['service_id'])?->harga ?? 0) * max(0, (int) $l['qty']));
        $persen = min(100, max(0, (int) $this->diskon_persen));
        $diskon = intdiv($subtotal * $persen, 100);

        return ['subtotal' => $subtotal, 'diskon' => $diskon, 'total' => $subtotal - $diskon];
    }
};
?>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight">Order baru</h1>
        <a href="{{ route('orders.index') }}" class="btn">Kembali</a>
    </div>

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @if ($errors->has('stok'))
                <div class="card border-danger text-sm text-danger" role="alert">
                    <p class="font-semibold">Order ditolak, stok tidak cukup:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->get('stok') as $pesan) <li>{{ $pesan }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <section class="card space-y-4" aria-labelledby="item-order">
                <h2 id="item-order" class="font-semibold">Item</h2>
                @error('lines') <p class="text-sm text-danger" role="alert">{{ $message }}</p> @enderror

                @foreach ($lines as $n => $line)
                    <div wire:key="line{{ $n }}" class="grid gap-3 rounded-lg border border-line p-3 sm:grid-cols-6">
                        <div class="sm:col-span-3">
                            <label for="svc{{ $n }}" class="mb-1 block text-xs font-semibold text-muted">Layanan</label>
                            <select id="svc{{ $n }}" wire:model.live="lines.{{ $n }}.service_id" class="input">
                                <option value="">Pilih layanan</option>
                                @foreach ($this->services as $s)
                                    <option value="{{ $s->id }}">{{ $s->nama }} (Rp {{ number_format($s->harga, 0, ',', '.') }}/{{ $s->satuan }})</option>
                                @endforeach
                            </select>
                            @error("lines.$n.service_id") <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="qty{{ $n }}" class="mb-1 block text-xs font-semibold text-muted">Jumlah</label>
                            <input id="qty{{ $n }}" type="number" min="1" wire:model.live.debounce.300ms="lines.{{ $n }}.qty" class="input">
                            @error("lines.$n.qty") <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2 flex items-end justify-between gap-2">
                            <div class="text-sm">
                                <div class="text-xs font-semibold text-muted">Subtotal</div>
                                <x-rupiah :value="($this->services->get((int) $line['service_id'])?->harga ?? 0) * max(0, (int) $line['qty'])" />
                            </div>
                            @if (count($lines) > 1)
                                <button type="button" wire:click="removeLine({{ $n }})" class="btn" aria-label="Hapus item {{ $n + 1 }}">Hapus</button>
                            @endif
                        </div>
                        <div class="sm:col-span-6">
                            <label for="spek{{ $n }}" class="mb-1 block text-xs font-semibold text-muted">Spesifikasi (opsional)</label>
                            <input id="spek{{ $n }}" wire:model="lines.{{ $n }}.spesifikasi" class="input" placeholder="mis. cover biru, bolak-balik">
                            @error("lines.$n.spesifikasi") <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endforeach

                <button type="button" wire:click="addLine" class="btn">Tambah item</button>
            </section>
        </div>

        <aside class="space-y-4">
            <section class="card space-y-4">
                <h2 class="font-semibold">Detail order</h2>
                <div>
                    <label for="nama" class="mb-1 block text-xs font-semibold text-muted">Nama pelanggan (opsional)</label>
                    <input id="nama" wire:model="nama_pelanggan" class="input">
                    @error('nama_pelanggan') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="metode" class="mb-1 block text-xs font-semibold text-muted">Metode bayar</label>
                        <select id="metode" wire:model="metode_bayar" class="input">
                            @foreach (PaymentMethod::cases() as $m) <option value="{{ $m->value }}">{{ $m->label() }}</option> @endforeach
                        </select>
                        @error('metode_bayar') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="status" class="mb-1 block text-xs font-semibold text-muted">Status</label>
                        <select id="status" wire:model="status" class="input">
                            @foreach (OrderStatus::forNewOrder() as $s) <option value="{{ $s->value }}">{{ $s->label() }}</option> @endforeach
                        </select>
                        @error('status') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="diskon" class="mb-1 block text-xs font-semibold text-muted">Diskon (%)</label>
                    <input id="diskon" type="number" min="0" max="100" wire:model.live.debounce.300ms="diskon_persen" class="input">
                    @error('diskon_persen') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="catatan" class="mb-1 block text-xs font-semibold text-muted">Catatan (opsional)</label>
                    <input id="catatan" wire:model="catatan" class="input">
                    @error('catatan') <p class="mt-1 text-sm text-danger" role="alert">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="card space-y-2 text-sm" aria-live="polite">
                <div class="flex justify-between"><span>Subtotal</span><x-rupiah :value="$subtotal" /></div>
                <div class="flex justify-between"><span>Diskon</span><span>- <x-rupiah :value="$diskon" /></span></div>
                <div class="flex justify-between border-t border-line pt-2 text-base font-bold"><span>Nilai order</span><x-rupiah :value="$total" /></div>
                <button class="btn btn-primary mt-2 w-full" wire:loading.attr="disabled">Simpan order</button>
            </section>
        </aside>
    </form>
</div>
