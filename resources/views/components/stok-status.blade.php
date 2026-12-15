@props(['status'])
@php
    $kelas = match ($status->value) {
        'aman' => 'badge-ok',
        'menipis' => 'badge-warn',
        'habis' => 'badge-danger',
    };
@endphp
<span class="badge {{ $kelas }}">{{ $status->label() }}</span>
