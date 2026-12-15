# Sistem Informasi Manajemen Fotokopi

Web app untuk satu toko fotokopi: order, master data, stok dengan pemotongan otomatis, opname, dashboard, dan laporan. Tugas kuliah Sistem Informasi Manajemen dan Pemrograman Web. Antarmuka berbahasa Indonesia, zona waktu Asia/Jakarta.

Repo ini dikerjakan **bertahap**: tiap tahap punya commit sendiri dan tag `tahap-N`, jadi hasil setiap tahap bisa dilihat terpisah (lihat [Melihat satu tahap](#melihat-satu-tahap)). Kebutuhan lengkap ada di [`PRD.md`](PRD.md), aturan untuk agent coding di [`AGENTS.md`](AGENTS.md), dan catatan tahap di [`PROGRES.md`](PROGRES.md).

## Teknologi

PHP 8.3, Laravel 13, Livewire 4, MySQL, Tailwind CSS 4 (Vite). Tidak ada library grafik atau modul pembayaran; grafik dashboard dibuat dengan CSS.

## Fitur

| Tahap | Isi |
|---|---|
| 1. Fondasi | Login, tiga peran (owner, admin, staff), hak akses lewat Gate, layout sidebar |
| 2. Master data | Kategori, layanan, bahan, pemetaan layanan ke bahan, pengguna (dinonaktifkan, tidak dihapus) |
| 3. Stok | Stok masuk, ledger `stock_movements`, status Aman/Menipis/Habis, badge di menu |
| 4. Order | Form order, potong stok dalam satu transaksi, nomor `OR-YYYYMMDD-0001`, status, batal dengan alasan |
| 5. Opname | Hitungan fisik menjadi mutasi penyesuaian sebesar selisih |
| 6. Dashboard dan laporan | KPI, grafik 7 hari, laporan penjualan, per layanan, dan stok (bisa dicetak) |
| 7. Pengujian | Matriks hak akses, test konkurensi, pengecekan N+1, seeder dan README final |

## Menjalankan secara lokal

Butuh PHP 8.3+, Composer, Node.js, dan MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Buat database `fotokopi_staged` di MySQL (sesuaikan `DB_*` di `.env` bila perlu), lalu:

```bash
php artisan migrate --seed
npm run build            # atau: npm run dev saat mengembangkan
php artisan serve
```

Buka http://localhost:8000. `composer dev` menjalankan server dan Vite sekaligus.

### Akun demo

Seeder membuat satu akun per peran. Kata sandi sederhana ini hanya dibuat di lingkungan `local` dan `testing`; seeder menolak berjalan di lingkungan lain.

| Peran | Email | Kata sandi | Bisa |
|---|---|---|---|
| Owner | `owner@fotokopi.test` | `password` | Dashboard, laporan, lihat stok (hanya baca) |
| Admin | `admin@fotokopi.test` | `password` | Semua, termasuk batal order, stok masuk, opname, master data, pengguna |
| Staff | `staff@fotokopi.test` | `password` | Buat order, ubah status maju, lihat stok |

Data contoh: 4 kategori, 5 layanan, 6 bahan dengan pemetaannya, stok awal (dua bahan sengaja di bawah minimum agar alert terlihat), dan 7 order selama 3 hari terakhir termasuk satu yang dibatalkan. Semuanya lewat action yang sama dengan aplikasi, jadi stok dan ledger konsisten. Seeder aman dijalankan berulang.

## Test dan format kode

Test memakai database MySQL terpisah. Buat database `fotokopi_staged_test` lalu salin `.env.testing.example` menjadi `.env.testing`.

```bash
php artisan test                           # semua, sekitar 30 detik
php artisan test --exclude-group=concurrency   # tanpa test konkurensi, sekitar 8 detik
./vendor/bin/pint                          # format kode (PSR-12)
```

Yang diuji:

- Potong stok saat order disimpan, ditolak saat stok kurang (pesan menyebut bahan dan sisa), dikembalikan saat batal, dan semua gagal-sebagian di-rollback.
- **Konkurensi**: beberapa proses PHP terpisah membuat order bersamaan. Stok tidak pernah melewati batas dan nomor order tetap unik dan berurutan. Test ini memakai `DatabaseMigrations` dan menolak berjalan di database yang namanya tidak berakhiran `_test`.
- Opname membuat mutasi selisih yang benar dan menghitung dari saldo terbaru.
- Matriks hak akses: peran x Gate, peran x halaman, dan peran x aksi komponen.
- Tidak ada N+1: jumlah query halaman utama tetap saat data bertambah.
- Agregasi dashboard dan laporan, termasuk order Batal yang tidak dihitung.

## Melihat satu tahap

```bash
git checkout tahap-3                   # isi folder menjadi kondisi tahap 3
php artisan migrate:fresh --seed       # samakan database lokal (hanya di database lokal!)
git checkout main                      # kembali ke versi terbaru
```

Beberapa tahap berdampingan: `git worktree add ../fotokopi-tahap-3 tahap-3`.

## Aturan penting

Ringkasan; rinciannya di `AGENTS.md`.

- Uang adalah integer rupiah. Harga dan nama layanan disalin ke item order (snapshot).
- Stok hanya berubah lewat action mutasi (`MoveStock`) bersama satu baris `stock_movements`; stok tidak boleh negatif (baris dikunci dengan `lockForUpdate`).
- Order, item, dan potong stok dalam satu transaksi. Item order tidak diedit; koreksi lewat batal (admin, wajib alasan) lalu buat ulang.
- Status order hanya maju; mundur hanya admin.
- Tidak ada modul pembayaran. Angka di dashboard dan laporan berlabel **Nilai order**, bukan omzet.
- Master data yang sudah dipakai dinonaktifkan, tidak dihapus.

## Struktur kode

```
app/Actions/      logika bisnis: CreateOrder, CancelOrder, ChangeOrderStatus, RecordStockIn,
                  PerformStockOpname, MoveStock (satu-satunya pengubah saldo stok)
app/Queries/      agregasi dashboard dan laporan (ReportQueries)
app/Enums/        Role, OrderStatus, PaymentMethod, StockMovementType, StockStatus
app/Providers/    matriks hak akses (Gate) di AppServiceProvider
resources/views/pages/   halaman Livewire (komponen tipis, memanggil action)
database/seeders/        akun, master data, stok awal, order contoh
tests/                   Feature (alur dan hak akses), Support (skrip proses test konkurensi)
```
