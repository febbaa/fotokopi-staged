@props(['status'])
@php
    $kelas = match ($status->value) {
        'antri' => 'badge-neutral',
        'proses' => 'badge-info',
        'selesai' => 'badge-ok',
        'diambil' => 'badge-solid',
        'batal' => 'badge-danger',
    };
@endphp
<span class="badge {{ $kelas }}">{{ $status->label() }}</span>
