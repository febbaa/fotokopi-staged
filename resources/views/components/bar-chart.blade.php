{{-- Grafik batang CSS tanpa library. Nilai selalu tampil sebagai teks; tabel untuk pembaca layar. --}}
@props(['days', 'label' => 'Nilai order'])
@php
    $max = max(1, max(array_column($days, 'nilai')));
    $ringkas = fn (int $n) => $n >= 1_000_000
        ? rtrim(rtrim(number_format($n / 1_000_000, 1, ',', '.'), '0'), ',').' jt'
        : ($n >= 1_000 ? number_format(round($n / 1_000), 0, ',', '.').' rb' : (string) $n);
@endphp
<figure>
    <div class="flex h-60 items-stretch gap-2 sm:gap-4" aria-hidden="true">
        @foreach ($days as $d)
            <div class="flex min-w-0 flex-1 flex-col items-center justify-end gap-1">
                <span class="text-[11px] font-semibold text-ink">{{ $d['nilai'] > 0 ? $ringkas($d['nilai']) : '0' }}</span>
                <div class="flex w-full flex-1 items-end">
                    <div class="w-full rounded-t-sm {{ $d['nilai'] > 0 ? 'bg-cyan' : 'bg-line' }}" style="height: {{ $d['nilai'] > 0 ? max(3, round($d['nilai'] / $max * 100)) : 1 }}%"></div>
                </div>
                <span class="text-xs text-muted">{{ $d['tanggal']->format('d/m') }}</span>
            </div>
        @endforeach
    </div>
    <figcaption class="sr-only">{{ $label }} per hari</figcaption>
    <table class="sr-only">
        <caption>{{ $label }} per hari</caption>
        <thead><tr><th>Tanggal</th><th>{{ $label }}</th><th>Jumlah order</th></tr></thead>
        <tbody>
        @foreach ($days as $d)
            <tr><td>{{ $d['tanggal']->format('d/m/Y') }}</td><td>Rp {{ number_format($d['nilai'], 0, ',', '.') }}</td><td>{{ $d['jumlah'] }}</td></tr>
        @endforeach
        </tbody>
    </table>
</figure>
