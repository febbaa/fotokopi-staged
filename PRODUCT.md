# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Aplikasi internal untuk satu toko fotokopi; tidak ada pengguna dari luar toko (pelanggan tidak login dan tidak melihat layar apa pun). Pemakai dan pekerjaannya:

- **Staff kasir** (pemakai terberat, hampir sepanjang hari): membuat order sendiri dan mengubah statusnya (Antri, Proses, Selesai, Diambil), melihat stok.
- **Admin**: semua pekerjaan staff, ditambah stok masuk, opname, koreksi (batalkan order dengan alasan), master data (layanan, kategori, bahan, pengguna).
- **Owner**: hanya memantau (baca saja): dashboard, laporan, dan stok. Membuka beberapa kali sehari.

Perangkat utama: desktop atau laptop dengan mouse. PRD tetap mensyaratkan target sentuh minimal 44 px agar bisa dipakai di tablet.

## Product Purpose

Mencatat order fotokopi dan cetak, memotong stok bahan (kertas, toner, tinta, spiral) secara otomatis saat order disimpan, memberi peringatan stok menipis, mengoreksi stok lewat opname, lalu merangkum aktivitas toko di dashboard dan tiga laporan (penjualan per periode, per layanan, stok). Proyek tugas kuliah Sistem Informasi Manajemen dan Pemrograman Web; yang dinilai adalah aplikasi web yang berjalan. Tenggat 2026-12-22, dikerjakan solo.

Keberhasilan: staff mencatat order tanpa ragu pada angka dan stok, dan stok di layar selalu sama dengan yang ada di rak.

## Positioning

Stok tidak pernah diketik langsung: setiap layanan dipetakan ke bahan yang dipakainya, jadi menyimpan order otomatis memotong bahan yang benar, setiap perubahan stok tercatat sebagai mutasi (ledger), dan order ditolak dengan pesan yang menyebut bahan dan sisa stoknya sebelum stok sempat negatif.

## Operating Context

Satu toko, satu lokasi. Order diinput langsung oleh staff untuk keperluan internal. Bahasa antarmuka Indonesia, zona waktu Asia/Jakarta, nominal dalam rupiah bulat. Laporan dicetak lewat browser (tanpa ekspor Excel atau PDF). Demo lokal dengan seeder satu akun per peran.

## Capabilities and Constraints

- Tiga peran: owner (baca saja), admin (semua), staff (buat order, ubah status maju, lihat stok). Hak akses lewat Gate.
- Item order tidak diedit setelah disimpan; koreksi lewat batal (admin, alasan wajib, stok dikembalikan lewat mutasi balik) lalu buat ulang.
- Status order hanya maju; mundur hanya admin. Order baru boleh langsung Selesai. Diskon order berupa persen bulat (0 sampai 100).
- Harga dan nama layanan disimpan sebagai snapshot di item order.
- Tidak ada modul pembayaran, piutang, DP, atau status bayar; metode bayar (tunai, QRIS, transfer) hanya dicatat.
- Angka nilai selalu berlabel **"Nilai order"**, bukan omzet atau pendapatan, karena tidak ada pencatatan uang masuk.
- Master data yang sudah dipakai order dinonaktifkan, tidak dihapus.
- Status stok: Aman, Menipis (stok kurang dari atau sama dengan minimum), Habis (0). Peringatan hanya di dalam aplikasi.
- Tidak ada halaman beranda: owner dan admin masuk ke dashboard, staff ke daftar order.
- Belum diputuskan: dark mode, ekspor data, notifikasi di luar aplikasi (di luar cakupan PRD).

## Evidence on Hand

- `PRD.md`: kebutuhan lengkap, aturan bisnis, model data.
- Data demo dari seeder (4 kategori, 5 layanan, 6 bahan, stok awal, 7 order contoh) untuk mengisi layar dengan data nyata.
- Tidak ada logo, nama merek, atau foto toko; nama aplikasi sementara "Fotokopi". Jangan mengarang identitas merek.

## Product Principles

1. **Angka stok dan nilai harus bisa dipercaya sekilas.** Tidak ada angka yang ambigu atau berlabel salah; penolakan dan peringatan menyebut penyebab dan bahan yang tepat.
2. **Input order adalah pekerjaan inti, bukan formulir birokrasi.** Setiap ketukan atau klik tambahan di alur membuat order harus bisa dibenarkan.
3. **Status dan peringatan tidak bergantung pada warna saja.** Selalu ada teks.
4. **Tindakan yang menggeser stok atau status terasa disengaja.** Batalkan dan opname meminta alasan dan menampilkan dampaknya sebelum disimpan.
5. **Alat kerja internal, bukan etalase.** Ketenangan dan keterbacaan untuk pemakaian berjam-jam lebih penting daripada kesan pertama.

## Accessibility & Inclusion

Target sentuh minimal 44 px. Status memakai teks selain warna. Kontras teks minimal 4.5:1. Semua kontrol bisa dioperasikan dengan keyboard dan memiliki fokus yang terlihat. Angka pada kolom data memakai angka tabular. Gerak mengikuti `prefers-reduced-motion`.
