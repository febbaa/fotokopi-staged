# Progres Pengembangan

Aplikasi dikerjakan dalam 7 tahap. Tiap tahap punya commit sendiri, diakhiri tag `tahap-N`, dan lulus test serta Pint sebelum di-tag. Urutan mengikuti `PRD.md` bagian 11. Rencana ini sementara dan bisa berubah.

| Tahap | Isi | Tag | Status |
|---|---|---|---|
| 1. Fondasi | Setup Laravel dan Livewire, user dan 3 peran (owner, admin, staff), Gate hak akses, login, layout sidebar, seeder 3 akun | `tahap-1` | Selesai |
| 2. Master data | Kategori, layanan, bahan, pemetaan layanan ke bahan, pengguna. Dinonaktifkan, tidak dihapus | `tahap-2` | Selesai |
| 3. Stok | Stok masuk, ledger `stock_movements`, status dan alert stok menipis, stok awal di seeder | `tahap-3` | Selesai |
| 4. Order | Form order, potong stok dalam satu transaksi, tolak jika stok kurang, nomor `OR-YYYYMMDD-0001`, status maju, batal dengan alasan, daftar order, order contoh | `tahap-4` | Selesai |
| 5. Opname | Stok opname dan mutasi selisih | `tahap-5` | Selesai |
| 6. Dashboard dan laporan | Dashboard dan tiga laporan, label "Nilai order" | `tahap-6` | Selesai |
| 7. Pengujian dan finalisasi | Test lintas fitur (matriks hak akses, konkurensi, query count), seeder final, README | `tahap-7` | Berikutnya |

## Melihat satu tahap

```bash
git checkout tahap-3          # isi folder menjadi kondisi tahap 3
php artisan migrate:fresh --seed   # samakan database lokal dengan tahap itu
git checkout main             # kembali ke versi terbaru
```

Beberapa tahap berdampingan: `git worktree add ../fotokopi-tahap-3 tahap-3`.

## Cara tiap tahap dikerjakan

1. Hanya fitur tahap itu: route, menu sidebar, dan seeder berisi yang sudah ada saja.
2. Test tahap itu ditulis bersama kodenya.
3. `php artisan test` dan `./vendor/bin/pint` bersih.
4. Commit kecil (tabel dan model, lalu halaman, seeder, dan test), lalu tag `tahap-N`.

Aplikasi lengkap sebagai acuan ada di folder terpisah `D:\Projects\fotokopi-laravel` (tidak diubah).
