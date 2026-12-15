@props(['aktif'])
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $aktif ? 'bg-[#e3f4e9] text-ok' : 'bg-[#ecebe6] text-[#4a4943]' }}">{{ $aktif ? 'Aktif' : 'Nonaktif' }}</span>
