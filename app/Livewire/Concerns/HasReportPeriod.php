<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

/** Pilihan periode laporan (dari-sampai tanggal), default awal bulan ini sampai hari ini. */
trait HasReportPeriod
{
    #[Url(as: 'dari')]
    public string $dari = '';

    #[Url(as: 'sampai')]
    public string $sampai = '';

    protected function initPeriod(): void
    {
        $this->dari = $this->parseDate($this->dari) ? $this->dari : now()->startOfMonth()->toDateString();
        $this->sampai = $this->parseDate($this->sampai) ? $this->sampai : now()->toDateString();
    }

    /** @return array{0: Carbon, 1: Carbon}|null null jika tanggal tidak valid atau terbalik */
    protected function period(): ?array
    {
        $dari = $this->parseDate($this->dari);
        $sampai = $this->parseDate($this->sampai);

        return $dari && $sampai && $dari->lte($sampai) ? [$dari, $sampai] : null;
    }

    public function periodError(): ?string
    {
        if (! $this->parseDate($this->dari) || ! $this->parseDate($this->sampai)) {
            return 'Isi tanggal dengan benar.';
        }

        return $this->period() ? null : 'Tanggal "dari" tidak boleh setelah tanggal "sampai".';
    }

    private function parseDate(string $value): ?Carbon
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))
            ? Carbon::parse($value) : null;
    }
}
