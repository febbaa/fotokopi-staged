# PRD: Sistem Informasi Manajemen Fotokopi

Versi: 1.0 · Tanggal: 2026-12-08 · Tenggat: sekitar 2026-12-22
Desain UI (canvas): https://claude.ai/artifact/2jNX4QKysHQQwUBdJQB7NX

## 1. Ringkasan

Web app untuk mengelola operasional satu toko fotokopi: mencatat order, mengelola layanan dan bahan, memantau stok dengan pemotongan otomatis, dan melihat dashboard serta laporan. Proyek tugas kuliah Sistem Informasi Manajemen dan Pemrograman Web. Yang dinilai adalah aplikasi web yang berjalan.

Klasifikasi: **Transaction Processing System (TPS)** untuk order dan stok, dengan komponen **MIS** (dashboard dan laporan) untuk keputusan operasional.

## 2. Masalah

- Order dicatat manual: rawan salah hitung dan sulit direkap.
- Stok bahan (kertas, toner) habis tanpa peringatan.
- Pemilik tidak punya gambaran nilai order dan layanan terlaris tanpa rekap manual.

## 3. Tujuan

- Staff mencatat order umum (1-3 item) dalam waktu singkat.
- Stok bahan akurat: terpotong otomatis, bisa dikoreksi lewat opname, dan semua perubahan tercatat.
- Admin dan owner melihat dashboard dan laporan tanpa rekap manual.
- Peringatan stok menipis terlihat langsung di aplikasi.

## 4. Non-goals (di luar MVP)

- Pencatatan pembayaran sungguhan (piutang, DP, pelunasan). Metode bayar hanya field di order.
- Harga bertingkat, cetak nota, tabel pelanggan dan supplier, ekspor Excel/PDF, draft order.
- Notifikasi di luar aplikasi (email, WhatsApp, push).
- Multi-cabang, aplikasi mobile, hosting produksi.

## 5. Pengguna dan hak akses

| Aksi | Owner | Admin | Staff |
|---|---|---|---|
| Dashboard dan laporan | ✔ | ✔ | ✘ |
| Buat order, ubah status order | ✘ | ✔ | ✔ |
| Batalkan order | ✘ | ✔ | ✘ |
| Master data (layanan, kategori, bahan) | ✘ | ✔ | ✘ |
| Stok masuk dan opname | ✘ | ✔ | ✘ |
| Lihat stok dan alert | ✔ | ✔ | ✔ |
| Kelola pengguna | ✘ | ✔ | ✘ |

Owner hanya memantau (baca saja). Tidak ada pendaftaran sendiri; pengguna dibuat admin.

## 6. Kebutuhan fungsional

### 6.1 Autentikasi
- Login dan logout. Akses halaman dan aksi dibatasi per peran (Policy/Gate).

### 6.2 Dashboard (owner, admin)
- KPI: nilai order hari ini, jumlah order hari ini, order selesai, jumlah stok menipis.
- Grafik nilai order 7 hari, daftar order terbaru, daftar stok menipis.

### 6.3 Order (admin, staff)
- Buat order: nama pelanggan (teks, opsional), item (layanan, qty, spesifikasi), diskon, catatan, metode bayar (tunai, QRIS, transfer; hanya dicatat), status.
- Harga satuan diambil dari harga layanan lalu disimpan sebagai snapshot di item order.
- Nomor order otomatis format `OR-YYYYMMDD-0001` (urutan reset tiap hari).
- Status: Antri, Proses, Selesai, Diambil (+ Batal). Order baru boleh langsung disimpan sebagai Selesai. Status hanya maju; mundur hanya oleh admin.
- Stok bahan terpotong otomatis **saat order disimpan**.
- Item tidak bisa diedit setelah disimpan. Koreksi: admin membatalkan (wajib alasan, stok dikembalikan lewat mutasi) lalu membuat ulang.
- Order ditolak jika stok bahan tidak cukup (stok tidak boleh negatif); pesan menyebut bahan dan sisa stoknya.
- Daftar order dengan filter tanggal, status, dan pencarian nomor/nama.

### 6.4 Master data (admin)
- Layanan: kode, nama, kategori, satuan, harga, status aktif.
- Pemetaan layanan ke bahan: satu layanan memakai banyak bahan, dengan jumlah bahan per satu satuan layanan.
- Bahan: nama, satuan terkecil (lembar, pcs), stok minimum.
- Kategori dan pengguna.
- Data yang sudah dipakai order tidak dihapus; dinonaktifkan.

### 6.5 Stok
- Stok disimpan dalam satuan terkecil. Konversi (misal rim) hanya tampilan.
- Setiap perubahan lewat `stock_movements`: masuk, keluar karena order, batal order, penyesuaian. Angka stok tidak diedit langsung.
- Stok masuk (admin): bahan, jumlah, catatan (termasuk nama supplier sebagai teks).
- Stok opname (admin): isi stok fisik, sistem membuat mutasi penyesuaian sebesar selisih dengan alasan.
- Alert stok: status Aman, Menipis (stok <= minimum), Habis (0). Tampil di badge menu Stok, banner dashboard, dan warna status di daftar. Hanya di dalam aplikasi.

### 6.6 Laporan (owner, admin)
- Penjualan per periode, per layanan, dan stok. Periode dapat dipilih. Cetak lewat browser, tanpa ekspor.
- Angka bernama **"Nilai order"** (total nilai order tercatat), bukan omzet atau uang masuk.

## 7. Aturan bisnis

1. Nominal uang disimpan sebagai integer rupiah, tanpa float.
2. Harga satuan di item order adalah snapshot; perubahan harga master tidak mengubah order lama.
3. Total order = jumlah subtotal item dikurangi diskon.
4. Buat order, simpan item, dan potong stok terjadi dalam satu transaksi database; gagal sebagian berarti rollback.
5. Stok tidak boleh negatif. Dua order bersamaan tidak boleh melewati batas stok (kunci baris saat memotong).
6. Pembatalan mengembalikan stok lewat mutasi balik, tidak menghapus mutasi lama.
7. Pembuat dan waktu dicatat di order, mutasi stok, dan pembatalan.

## 8. Model data (ringkas)

- `users` (role: owner, admin, staff)
- `categories`
- `services` (kategori, satuan, harga, aktif)
- `items` (bahan: nama, satuan, stok_minimum, stok_saat_ini)
- `service_items` (service_id, item_id, qty_per_unit)
- `orders` (nomor, nama_pelanggan, metode_bayar, status, diskon, total, catatan, alasan_batal, dibuat_oleh)
- `order_items` (service_id, nama_snapshot, qty, harga_satuan, subtotal)
- `stock_movements` (item_id, tipe, qty bertanda, order_id nullable, catatan, user_id)

`items.stok_saat_ini` hanya diubah oleh action mutasi, selalu bersama satu baris `stock_movements`.

## 9. Kebutuhan non-fungsional

- Bahasa antarmuka Indonesia; zona waktu Asia/Jakarta.
- Validasi di sisi server untuk semua input; CSRF; password di-hash; otorisasi lewat policy.
- Target sentuh minimal 44 px, bisa dipakai di tablet.
- Demo lokal dengan seeder data contoh (layanan, bahan, beberapa order, satu akun per peran).

## 10. Teknologi

PHP + Laravel, MySQL, Livewire, Tailwind. Halaman inti (form order, dashboard, laporan) dibuat sendiri mengikuti desain; komponen siap pakai boleh untuk elemen kecil (tabel, modal). Versi dan nama package ditetapkan saat instalasi dan diverifikasi ke dokumentasi resmi, bukan dari ingatan.

## 11. Rencana kerja 14 hari (solo)

| Hari | Isi |
|---|---|
| 1 | Setup proyek, ERD, migration, seeder, login, 3 peran, layout sidebar |
| 2-3 | Master data: kategori, layanan, bahan, pemetaan layanan ke bahan, pengguna |
| 4-5 | Stok: stok masuk, riwayat mutasi, status dan alert |
| 6-8 | Order: form dinamis, potong stok (transaksi), status, batalkan, daftar order |
| 9 | Stok opname |
| 10-11 | Dashboard dan tiga laporan |
| 12 | Test (order, stok, hak akses), seeder final, rapikan UI |
| 13-14 | Buffer, latihan demo |

Jika waktu mepet, pangkas dulu grafik dashboard dan laporan per layanan. Jangan memangkas potong stok, opname, dan hak akses.

## 12. Risiko

| Risiko | Mitigasi |
|---|---|
| Potong stok otomatis salah (pemetaan, satuan) | Stok dalam satuan terkecil, test unit untuk potong dan batal, opname untuk koreksi |
| Dua order bersamaan melewati stok | Kunci baris dalam transaksi, ada test |
| Waktu 14 hari habis di fitur tambahan | Cakupan dikunci; fitur baru hanya masuk jika ada yang dipangkas |
| Label angka disangka uang masuk | Konsisten memakai "Nilai order" |
