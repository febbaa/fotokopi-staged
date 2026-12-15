# Desain: Lembar Proof

Sistem desain aplikasi Fotokopi. Layar kerja abu hangat tempat warna proses cetak
(cyan, magenta, kuning) hanya mengerjakan data. Token hidup di `resources/css/app.css`.

## Warna
| Token | Nilai | Pakai |
|---|---|---|
| canvas | #EFEFEC | latar halaman |
| panel / line | #FFFFFF / #DCDCD6 | panel dan garis halus |
| ink / muted | #151515 / #5C5C55 | teks, tombol utama; teks sekunder |
| rail | #151515 | rel navigasi 6 rem |
| cyan | #00A3D9 | seri data (batang grafik) |
| magenta, yellow | #D6246E, #F5C400 | strip warna proses, penanda jumlah stok |
| ok, warn, danger, info | #1B6B3F, #7A4F00, #B3261E, #005F7E | keadaan; selalu ditambah teks dan garis tepi |

## Tipografi
Figtree variabel (self-host, `resources/fonts`), satu keluarga untuk semua. Angka tabular di seluruh
`body`. Skala: 12 (label tabel, kapital berjarak), 14, 15 (isi), 16 (input), 24 (judul halaman), 30 (KPI).

## Komponen
- **Panel** `.panel`: putih, garis 1 px, radius 10 px, padding 20 px; panel tabel `overflow-x-auto` tanpa padding.
- **Tombol** `.btn` (min 44 px): `-primary` hitam (satu per layar), `-danger`, `-quiet`.
- **Input** `.input` (min 44 px), `.label`, `.field-error` (di bawah kolom, `role="alert"`).
- **Badge** `.badge-*`: teks kapital + garis tepi + latar; Antri netral, Proses info, Selesai ok, Diambil solid, Batal danger; Aman ok, Menipis warn, Habis danger.
- **Tab** `.tabs`/`.tab` untuk bagian master dan laporan. **Flash** `.flash-*` untuk peringatan.
- **Ikon**: `<x-icon>`, SVG garis 1,75 px buatan sendiri.

## Tata letak
Rel hitam di kiri (ikon + label, lencana jumlah stok perhatian, strip CMYK dan akun di dasar);
di bawah 768 px rel menjadi bilah atas. Isi memakai grid; form order dua kolom dengan ringkasan
"Nilai order" di kanan. Gerak hanya 150 ms pada keadaan; `prefers-reduced-motion` dihormati.
