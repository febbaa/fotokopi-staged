# AGENTS.md

Panduan untuk agent coding yang bekerja di repo **Sistem Informasi Manajemen Fotokopi**. Baca `PRD.md` sebelum mengerjakan fitur. Desain UI: https://claude.ai/artifact/2jNX4QKysHQQwUBdJQB7NX

## Ringkasan

Web app satu toko fotokopi: dashboard, order, master data, stok, laporan. Tugas kuliah, tenggat sekitar 2026-12-22, dikerjakan solo. Stack: PHP + Laravel, MySQL, Livewire, Tailwind. Antarmuka berbahasa Indonesia, zona waktu Asia/Jakarta.

## Perintah

Cek `composer.json` dan `package.json` untuk script yang benar-benar ada sebelum menjalankan.

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan serve
npm run dev
php artisan test
./vendor/bin/pint
```

Jalankan test dan formatter sebelum menyatakan pekerjaan selesai.

## Aturan yang tidak boleh dilanggar

1. **Uang = integer rupiah.** Tanpa float/decimal untuk nominal.
2. **Snapshot harga.** `order_items` menyimpan harga satuan dan nama layanan saat transaksi.
3. **Stok lewat ledger.** `items.stok_saat_ini` hanya diubah oleh action mutasi, selalu bersama satu baris `stock_movements` (tipe: masuk, keluar_order, batal_order, penyesuaian). Jangan `update` stok langsung dari controller atau komponen Livewire.
4. **Satu transaksi database.** Buat order, simpan item, dan potong stok dalam satu `DB::transaction`. Gagal sebagian = rollback.
5. **Stok tidak boleh negatif.** Kunci baris bahan saat memotong (`lockForUpdate`) dan tolak order dengan pesan jelas (bahan dan sisa stok). Harus ada test.
6. **Tidak ada modul pembayaran.** `metode_bayar` hanya field enum di `orders`. Jangan menambah tabel/fitur payment, piutang, status bayar, DP.
7. **Item order tidak diedit setelah disimpan.** Koreksi lewat batal (admin, wajib alasan, stok dikembalikan lewat mutasi balik) lalu buat ulang.
8. **Status order hanya maju** (Antri, Proses, Selesai, Diambil). Mundur hanya admin. Order baru boleh langsung berstatus Selesai.
9. **Master data tidak dihapus jika sudah dipakai order**; nonaktifkan.
10. **Label UI "Nilai order"**, bukan "Omzet" atau "Pendapatan": tidak ada pencatatan uang masuk.
11. Pembuat dan waktu dicatat di order, mutasi stok, dan pembatalan.

## Peran

`owner` (baca saja: dashboard, laporan, lihat stok), `admin` (semua), `staff` (buat order, ubah status, lihat stok). Detail di PRD bagian 5. Otorisasi lewat Policy/Gate, jangan `if` role tersebar di view.

## Arsitektur dan konvensi

- Komponen Livewire tipis: validasi dan alur UI di komponen, logika bisnis di `app/Actions` (mis. `CreateOrder`, `CancelOrder`, `RecordStockIn`, `PerformStockOpname`), bukan di komponen atau view.
- Stok disimpan dalam satuan terkecil (lembar, pcs). Konversi (rim) hanya di tampilan.
- Nomor order `OR-YYYYMMDD-0001`, urutan reset per hari, unik, dibuat di dalam transaksi.
- Enum PHP untuk peran, status order, metode bayar, tipe mutasi, status stok.
- Laporan: agregasi di database (`groupBy`, `sum`), bukan loop di PHP. Index untuk kolom filter (tanggal, status, foreign key).
- Hindari N+1 (`with`) di daftar order dan laporan.
- Migration satu perubahan per file dan punya `down()`. Jangan edit migration yang sudah dijalankan; buat yang baru.
- PSR-12 dan Pint. Nama kode bahasa Inggris, teks UI dan validasi bahasa Indonesia (`lang/id`).
- UI mengikuti desain di link atas: sidebar kiri, aksen biru, target sentuh minimal 44 px, status memakai teks selain warna. Form order dibuat sendiri; komponen siap pakai boleh untuk tabel dan modal.
- Tidak ada query mentah dengan input pengguna. Tidak ada dependency baru tanpa alasan; sebutkan package dan alasannya.
- Versi dan opsi package (Livewire, starter kit, komponen UI) diverifikasi ke dokumentasi resmi sebelum dipakai; jangan mengandalkan ingatan.

## Seeder

Satu akun per peran (owner, admin, staff) untuk dev, beberapa kategori, layanan, bahan, pemetaan layanan ke bahan, dan beberapa order contoh. Jangan seed password lemah di luar lingkungan lokal.

## Testing (fokus)

- Potong stok saat order disimpan, ditolak saat stok kurang, dan dikembalikan saat batal.
- Dua permintaan bersamaan tidak melewati batas stok.
- Opname membuat mutasi selisih yang benar.
- Hak akses per peran (owner, admin, staff) pada aksi utama.
- Nomor order unik dan berurutan per hari.
- Database test terpisah (`.env.testing`).

## Cara kerja agent

- Ikuti urutan kerja di PRD bagian 11. Jangan melompat ke fitur di luar cakupan (PRD bagian 4).
- Jika sebuah keputusan tidak ada di PRD, tanyakan; jangan menebak diam-diam.
- Perubahan kecil dan terfokus per commit, pesan commit singkat imperatif.
- Jangan commit `.env`, kredensial, atau dump database.
- Jangan menjalankan perintah destruktif (`migrate:fresh`, `db:wipe`) selain di database lokal/test.

## Definition of done

- Sesuai PRD dan desain; aturan di atas tidak dilanggar.
- Test baru lulus, test lama tidak rusak, Pint bersih.
- Tidak ada N+1 di halaman daftar utama.
- Otorisasi per peran sudah diuji.
