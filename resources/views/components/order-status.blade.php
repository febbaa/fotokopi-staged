@props(['status'])
@php
    $kelas = match ($status->value) {
        'antri' => 'bg-[#ecebe6] text-[#4a4943]',
        'proses' => 'bg-brand-soft text-brand',
        'selesai' => 'bg-[#e3f4e9] text-ok',
        'diambil' => 'bg-[#d6eedd] text-ok',
        'batal' => 'bg-[#fbe4e1] text-danger',
    };
@endphp
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $kelas }}">{{ $status->label() }}</span>
