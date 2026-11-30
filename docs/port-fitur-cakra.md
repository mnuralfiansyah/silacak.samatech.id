# Port fitur Cakra ke Intergate

Sumber: `origin/cakra` commit `969a84d`, diterapkan secara selektif ke `intergate` dari `902c6be`.
Implementasi mengikuti kode branch; situs produksi Cakra tidak dapat diperiksa melalui alat web pada sesi ini.

## Cakupan

| Fitur | Perubahan |
| --- | --- |
| Dashboard | Kartu jumlah siswa, tahapan sorting/distribusi/selesai, persentase, jumlah sekolah, dan BAST. |
| Serah Terima BAST | Tambah/edit/hapus, pilih banyak sekolah dengan filter, maksimal 10 dokumen PDF/JPG/PNG, thumbnail dan modal preview. |
| Laporan Order Sekolah | Klasifikasi status yang sama dengan dashboard, ringkasan kota, jumlah siswa, koli, filter, pagination, dan ekspor. |
| Laporan Progres | Optimasi penghitungan baris barang/varian dan pemuatan aset halaman mengikuti Cakra. |

Perhitungan status mengikuti Cakra: order tetap berada di Sorting jika total sorting belum cocok atau pengiriman belum lengkap. Pemeriksaan selesai klop/belum klop tetap tersedia. Total koli ikut disinkronkan ketika jumlah koli sorting diperbarui.

## Penggabungan dan kompatibilitas

Simulasi penggabungan tidak menemukan konflik teks. Perubahan dari kedua branch digabung dengan basis bersama, bukan menimpa seluruh file menggunakan versi Cakra.

- Baju Seragam, Celana Seragam, Baju Olahraga, dan Celana Olahraga tetap masuk kelompok Seragam dalam laporan progres.
- Upload/validasi/preview bukti terima dan percakapan sekolah tetap tersedia.
- Pengaturan perusahaan Intergate, kebebasan order vendor, serta peta dan foto surat jalan tetap dipertahankan.
- Pembaca laporan dapat membuka detail surat jalan terkait tanpa memperoleh izin mengubah atau mencetaknya.
- Seeder dan migrasi perbaikan data khusus sekolah Cakra tidak ikut diterapkan.
- Filter tanggal BAST yang tidak valid diabaikan; pencarian berbentuk array tidak menyebabkan error.

## Pembaruan server

Setelah seluruh perubahan kode dan aset `public/plugins/pdfjs` terpasang:

```sh
php artisan migrate --force
php artisan optimize:clear
```

Empat migrasi bawaan fitur:

1. `2026_10_08_000001_add_separate_school_report_permissions`
2. `2026_10_10_000001_create_basts_table`
3. `2026_10_10_000002_add_bast_permissions`
4. `2026_10_12_000001_create_bast_dokumens_table`

Migrasi laporan menyalin izin `view.customer_orders` yang sudah dimiliki role maupun pengguna langsung ke dua izin laporan baru. Izin lama tetap ada. Migrasi BAST memberi izin kepada role admin; superadmin mengikuti mekanisme akses yang sudah ada. Role lainnya dapat diberi izin BAST lewat pengaturan role.

Tidak perlu menjalankan seeder secara manual untuk pembaruan ini. Batas upload aktual tetap mengikuti konfigurasi PHP server jika lebih kecil dari batas aplikasi 5 MB/file.

## Verifikasi

- Dua kelompok pengujian lulus di database MySQL sementara yang terpisah dari data aplikasi: 126 tes/854 assertion dan 83 tes/600 assertion. Beberapa tes BAST dan izin dijalankan kembali pada kelompok kedua setelah penambahan pemeriksaan.
- Meliputi BAST, izin role/pengguna lama, pembatasan penyedia, laporan dan ekspor, status/koli, kategori, order vendor, bukti terima, pengaturan perusahaan, serta surat jalan gabungan.
- Sintaks 35 file PHP dan kompilasi seluruh template Blade lulus; `git diff --check` bersih.
- Dashboard, daftar/form BAST, laporan order, dan progres dirender melalui kernel aplikasi dengan respons 200 dalam transaksi yang dibatalkan kembali.
- Pemeriksaan Chrome pada lebar 1440 dan 390 px: tidak ada overflow halaman. PNG/PDF menghasilkan thumbnail, modal PDF menggambar dokumen, dan tidak ada exception JavaScript.
- Database lokal sudah mencatat keempat migrasi; pemeriksaan migrate tidak menemukan migrasi tertinggal.
