# Fotokopi

Sistem informasi manajemen toko fotokopi: order, stok otomatis, opname, dashboard, dan laporan.
Laravel 13, Livewire 4, MySQL, Tailwind 4. Kebutuhan lengkap ada di `PRD.md`, fakta produk di `PRODUCT.md`,
sistem desain di `DESIGN.md`.

## Menjalankan
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # isi DB_* untuk MySQL lokal
php artisan migrate:fresh --seed                  # hanya di lokal
npm run build && php artisan serve
```
Akun demo (hanya lokal): `owner@fotokopi.test`, `admin@fotokopi.test`, `staff@fotokopi.test`, kata sandi `password`.

## Tes
```bash
cp .env.testing.example .env.testing              # basis data terpisah berakhiran _test
php artisan test
```
Tes konkurensi memakai proses PHP paralel sungguhan (grup `concurrency`).

## Riwayat
Versi pertama diarsipkan di branch `arsip-v1` dan tag `lama-tahap-1` sampai `lama-tahap-7`.
Tampilan dibangun ulang pada tag `tahap-1` sampai `tahap-6`.
