# Pemisahan kategori Batik

Jalankan hanya seeder ini dari direktori proyek (terminal Linux/WSL):

```bash
# Pratinjau: tidak melakukan INSERT/UPDATE/DELETE, termasuk audit.
SEEDER_DRY_RUN=true SEEDER_PROYEK=intergate php artisan db:seed --class=PisahkanKategoriBatikSeeder

# Terapkan setelah memeriksa hasil pratinjau.
SEEDER_PROYEK=intergate php artisan db:seed --class=PisahkanKategoriBatikSeeder
```

## Satu proyek per jalan

Aplikasi ini satu kode untuk banyak proyek. Memisah Batik mengubah rincian BAST proyek
yang bersangkutan, jadi seeder hanya bekerja di satu proyek per jalan:

- `SEEDER_PROYEK` berisi kode proyek (lihat menu Kelola Proyek). Bila baru ada satu
  proyek, boleh dikosongkan. Bila ada lebih dari satu, seeder berhenti dan menampilkan
  daftar kode proyek sebelum mengubah apa pun.
- Hanya barang dan kategori dengan `proyek_id` proyek itu yang dibaca dan diubah.
  Barang, kategori, dan subkategori proyek lain tidak tersentuh.
- Kategori dan subkategori baru diberi `proyek_id` proyek itu.
- Kategori Batik dengan nama sama di proyek lain bukan duplikat.
- Ulangi dengan kode proyek lain bila proyek itu juga ingin dipisah.

Seeder sengaja tidak didaftarkan ke `DatabaseSeeder` atau migration otomatis.
Jangan menjalankan seeder kategori lama untuk proses ini: aturan lama dapat
menggabungkan Batik Pria/Wanita kembali menjadi Batik.

## Aturan pemilihan

- Hanya barang aktif bernama `BATIK ...` atau `BAJU BATIK ...`, termasuk awalan
  versi dan jenis kelamin, misalnya `V2 - PRIA-BAJU BATIK MTS - UK. M`.
- Penanda nama `PRIA`/`PUTRA`/`LAKI-LAKI`/`MALE` menjadi **Batik Pria**;
  `WANITA`/`PUTRI`/`PEREMPUAN`/`FEMALE` menjadi **Batik Wanita**.
- Jika nama tidak menyebut jenis kelamin, gunakan kolom `gender` yang dikenali.
  Kolom ini juga mengenali L/LK/M untuk pria dan P/PR/F untuk wanita.
- Tanpa jenis kelamin yang dikenali, nama unisex, atau nama yang menyebut kedua
  jenis kelamin, gunakan **Batik**. Ukuran M/L, kode barang, dan jenjang sekolah
  tidak digunakan untuk menebak jenis kelamin.
- Jika jenis kelamin tunggal pada nama bertentangan dengan kolom `gender`,
  hentikan seluruh proses dan tampilkan ID barang yang perlu diperiksa.
- `ROMPI BATIK`, `ROK BATIK`, `TAS BATIK`, barang lain, dan barang terhapus dilewati.
  Kolom `gender` sendiri tidak diubah.

## Keamanan data dan pengulangan

- ID barang, kode, barcode, nama, harga, stok, varian, dan tabel transaksi tetap.
  Perubahan barang dibatasi pada kategori/subkategori dan metadata pembaruan.
- Kategori/subkategori lama tidak dihapus atau dipindahkan. FK kategori dan
  subkategori memakai `CASCADE`, sehingga penghapusan fisik harus dihindari.
- Subkategori bersama disalin/digunakan ulang pada kategori tujuan dengan nama
  dan deskripsi sama; barang lain tetap memakai subkategori asal.
- Kategori disediakan per `penyedia_id` barang di dalam proyek terpilih, termasuk kategori global.
  Nama kategori dicocokkan tanpa membedakan kapitalisasi dan spasi berlebih.
  Kategori yang sudah ada digunakan ulang; yang terarsip dipulihkan dengan ID sama.
  Jika terdapat beberapa kandidat dengan nama sama dalam satu penyedia, proses
  dihentikan, termasuk jika salah satunya terarsip. Tidak ada penggabungan otomatis.
- Seluruh perubahan serta audit disimpan dalam satu transaksi. Kegagalan
  membatalkan semua perubahan. Audit memakai tag `pisahkan-kategori-batik-2026-12-04`.
- Pengulangan dengan data yang sama tidak menambah kategori, subkategori, atau
  audit, dan tidak mengubah waktu pembaruan barang.
- MySQL/MariaDB memakai advisory lock untuk mencegah dua proses seeder ini
  berjalan bersamaan. Lock ini tidak menggantikan constraint unik untuk
  pembuatan kategori dari jalur aplikasi lain. SQLite didukung untuk pengujian.

## Dampak laporan

Transaksi lama tetap mengacu pada ID barang yang sama. Tampilan/cetakan yang
membaca master kategori terkini akan menampilkan pembagian kategori baru.
`LaporanProgresService` mengenali kedua kategori baru sebagai Seragam, sehingga
angka order, sorting, dan surat jalan pada kelompok Seragam tetap konsisten.

Pratinjau baca-saja di database intergate pada 4 Desember 2026: 18 Batik Pria,
18 Batik Wanita, 36 Batik; 36 barang akan diubah, 2 kategori akan dibuat, tanpa
perubahan subkategori. Angka dapat berubah mengikuti data saat perintah dijalankan.
