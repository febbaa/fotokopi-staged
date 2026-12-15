@props(['aktif'])
<span class="badge {{ $aktif ? 'badge-ok' : 'badge-neutral' }}">{{ $aktif ? 'Aktif' : 'Nonaktif' }}</span>
