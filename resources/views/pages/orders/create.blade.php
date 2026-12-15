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

<div>
    <x-page-header title="Order baru" sub="Pilih layanan; stok bahan dipotong otomatis saat disimpan.">
        <a href="{{ route('orders.index') }}" class="btn"><x-icon name="arrow-left" size="18" /> Kembali</a>
    </x-page-header>

    <form wire:submit="save" class="grid items-start gap-6 xl:grid-cols-[1fr_24rem]">
        <div class="space-y-6">
            <section class="panel" aria-labelledby="item-order">
                <h2 id="item-order" class="panel-title mb-3">Item order</h2>
                @error('lines') <p class="field-error mb-2" role="alert">{{ $message }}</p> @enderror

                <div class="hidden grid-cols-[1fr_7rem_8rem_8rem_2.75rem] gap-3 px-1 pb-2 text-xs font-bold uppercase tracking-wider text-muted md:grid" aria-hidden="true">
                    <span>Layanan</span><span class="text-right">Jumlah</span><span class="text-right">Harga</span><span class="text-right">Subtotal</span><span></span>
                </div>

                <div class="divide-y divide-line-soft">
                @foreach ($lines as $n => $line)
                    @php $svc = $this->services->get((int) $line['service_id']); @endphp
                    <div wire:key="line{{ $n }}" class="grid gap-x-3 gap-y-2 py-3 md:grid-cols-[1fr_7rem_8rem_8rem_2.75rem] md:items-start">
                        <div>
                            <label for="svc{{ $n }}" class="label md:sr-only">Layanan</label>
                            <select id="svc{{ $n }}" wire:model.live="lines.{{ $n }}.service_id" class="input">
                                <option value="">Pilih layanan</option>
                                @foreach ($this->services as $s)
                                    <option value="{{ $s->id }}">{{ $s->nama }} ({{ $s->satuan }})</option>
                                @endforeach
                            </select>
                            @error("lines.$n.service_id") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="qty{{ $n }}" class="label md:sr-only">Jumlah</label>
                            <input id="qty{{ $n }}" type="number" min="1" wire:model.live.debounce.300ms="lines.{{ $n }}.qty" class="input text-right">
                            @error("lines.$n.qty") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex min-h-11 items-center justify-between md:justify-end">
                            <span class="text-sm text-muted md:hidden">Harga</span>
                            @if ($svc) <x-rupiah :value="$svc->harga" /> @else <span class="text-muted">-</span> @endif
                        </div>
                        <div class="flex min-h-11 items-center justify-between font-semibold md:justify-end">
                            <span class="text-sm font-normal text-muted md:hidden">Subtotal</span>
                            <x-rupiah :value="($svc?->harga ?? 0) * max(0, (int) $line['qty'])" />
                        </div>
                        <div class="flex md:justify-end">
                            @if (count($lines) > 1)
                                <button type="button" wire:click="removeLine({{ $n }})" class="btn btn-quiet size-11 !px-0" aria-label="Hapus item {{ $n + 1 }}"><x-icon name="x" /></button>
                            @endif
                        </div>
                        <div class="md:col-span-5">
                            <label for="spek{{ $n }}" class="sr-only">Spesifikasi item {{ $n + 1 }} (opsional)</label>
                            <input id="spek{{ $n }}" wire:model="lines.{{ $n }}.spesifikasi" class="input" placeholder="Spesifikasi (opsional), mis. cover biru, bolak-balik">
                            @error("lines.$n.spesifikasi") <p class="field-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endforeach
                </div>

                <button type="button" wire:click="addLine" class="btn mt-2 w-full border-dashed"><x-icon name="plus" size="18" /> Tambah item</button>
            </section>

            <section class="panel" aria-labelledby="detail-order">
                <h2 id="detail-order" class="panel-title mb-3">Detail order</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nama" class="label">Nama pelanggan (opsional)</label>
                        <input id="nama" wire:model="nama_pelanggan" class="input">
                        @error('nama_pelanggan') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="catatan" class="label">Catatan (opsional)</label>
                        <input id="catatan" wire:model="catatan" class="input">
                        @error('catatan') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="metode" class="label">Metode bayar</label>
                        <select id="metode" wire:model="metode_bayar" class="input">
                            @foreach (PaymentMethod::cases() as $m) <option value="{{ $m->value }}">{{ $m->label() }}</option> @endforeach
                        </select>
                        @error('metode_bayar') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="status" class="label">Status awal</label>
                        <select id="status" wire:model="status" class="input">
                            @foreach (OrderStatus::forNewOrder() as $s) <option value="{{ $s->value }}">{{ $s->label() }}</option> @endforeach
                        </select>
                        @error('status') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>
        </div>

        <aside class="panel space-y-3 xl:sticky xl:top-8" aria-live="polite" aria-label="Ringkasan order">
            <h2 class="panel-title">Ringkasan</h2>
            <div class="flex justify-between"><span>Subtotal</span><x-rupiah :value="$subtotal" /></div>
            <div>
                <label for="diskon" class="label">Diskon (%)</label>
                <input id="diskon" type="number" min="0" max="100" wire:model.live.debounce.300ms="diskon_persen" class="input">
                @error('diskon_persen') <p class="field-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-between"><span>Potongan diskon</span><span>- <x-rupiah :value="$diskon" /></span></div>
            <div class="flex items-baseline justify-between border-t-2 border-ink pt-3 text-2xl font-bold"><span>Nilai order</span><x-rupiah :value="$total" /></div>

            @if ($errors->has('stok'))
                <div class="flash flash-warn" role="alert">
                    <p class="flex items-center gap-2 font-bold"><x-icon name="alert" size="18" /> Stok tidak cukup, order belum disimpan</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->get('stok') as $pesan) <li>{{ $pesan }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <button class="btn btn-primary w-full" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">Simpan order</span>
                <span wire:loading wire:target="save">Menyimpan…</span>
            </button>
        </aside>
    </form>
</div>
