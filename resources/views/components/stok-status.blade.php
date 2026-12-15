@props(['status'])
@php
    $kelas = match ($status->value) {
        'aman' => 'bg-[#e3f4e9] text-ok',
        'menipis' => 'bg-[#fdf0dc] text-warn',
        'habis' => 'bg-[#fbe4e1] text-danger',
    };
@endphp
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $kelas }}">{{ $status->label() }}</span>
