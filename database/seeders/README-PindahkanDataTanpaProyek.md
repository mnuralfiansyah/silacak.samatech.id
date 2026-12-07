# PindahkanDataTanpaProyekSeeder

Memindahkan data master yang tersimpan **tanpa proyek** (`proyek_id` kosong) ke satu proyek.

## Kenapa data bisa tanpa proyek

Data baru otomatis diberi proyek milik akun yang membuatnya. Akun non-superadmin yang **belum
dihubungkan ke proyek** tidak punya proyek, sehingga:

- ia melihat data **semua** proyek, dan
- data yang ia buat tersimpan tanpa proyek, jadi tidak terlihat oleh akun proyek mana pun.

Sekarang, selama ada lebih dari satu proyek, hanya superadmin yang boleh login tanpa proyek:
- form login menolak akun lain yang tanpa proyek;
- middleware `TolakAkunTanpaProyek` mengeluarkan sesi yang sudah terlanjur masuk;
- menu User menolak membuat akun non-superadmin di mode Semua Proyek.

Seeder ini merapikan data yang terlanjur dibuat sebelumnya.

## Yang dikerjakan

1. Baris tanpa proyek di `barangs`, `gudangs`, `vendors`, `ekspedisis`, `kurirs` dipindah ke proyek
   tujuan, termasuk `barang_varians`, `barang_spesifikasis`, `stok_barangs` milik barang tersebut.
2. Barang yang belum berkategori diberi kategori proyek tujuan yang namanya sama dengan kata pertama
   nama barang (BAJU -> Baju, SEPATU -> Sepatu, TAS -> Tas, ...). Barang alat tulis (kode `ATK...`
   atau nama BUKU/PENSIL/PULPEN/PENGGARIS/RAUTAN/...) masuk kategori **Alat Tulis Sekolah**, yang
   dibuat bila belum ada.
3. Gender barang yang kosong diisi dari nama: CELANA -> pria, ROK -> wanita (dipakai rekap L/P).
4. Akun pengguna kurir yang dipindah, ditambah akun yang disebut di `SEEDER_AKUN`, dihubungkan ke
   proyek tujuan.
5. Tabel lain yang punya baris tanpa proyek (sekolah, order, siswa, dst.) **hanya dilaporkan**, tidak
   dipindah.

Semua dijalankan dalam satu transaksi: bila ada yang janggal (kode barang sudah dipakai di proyek
tujuan, kategori ganda, akun milik proyek lain, dll.) tidak ada perubahan yang disimpan. Setiap
perubahan dicatat di tabel `audits` dengan tag `pindahkan-data-tanpa-proyek-2026-12-07`. Aman
dijalankan ulang: data yang sudah punya proyek tidak disentuh.

## Otomatis lewat migrasi (proyek srg)

Untuk data yang dibuat akun `admin` pada Desember 2026 (48 barang, gudang, vendor, ekspedisi, kurir
milik Samatech Raya Group) cukup jalankan:

```bash
php artisan migrate
```

Migrasi `2026_12_07_000001_pindahkan_data_tanpa_proyek_ke_srg` menjalankan seeder ini ke proyek
`srg` (tanpa `SEEDER_AKUN`, jadi akun `admin` tetap tidak terhubung). Ringkasannya tampil di layar
dan di `storage/logs`. Di database yang tidak punya proyek `srg`, migrasi ini tidak berbuat apa-apa.

## Cara menjalankan manual

Untuk proyek lain atau bila ada data tanpa proyek baru. Selalu pratinjau dulu:

```bash
SEEDER_DRY_RUN=true SEEDER_PROYEK=srg php artisan db:seed --class=PindahkanDataTanpaProyekSeeder
```

Bila daftarnya benar, terapkan:

```bash
SEEDER_PROYEK=srg php artisan db:seed --class=PindahkanDataTanpaProyekSeeder
```

Jangan hubungkan akun umum seperti `admin` (akun bawaan seeder, password default) lewat `SEEDER_AKUN`:
akun seperti itu dipakai bersama dan justru menjadi sumber data tanpa proyek. Biarkan tertolak, lalu
buatkan akun per orang dari dalam proyeknya (pilih proyek di navbar, lalu menu User).

| Variabel         | Wajib                        | Keterangan                                                            |
|------------------|------------------------------|-----------------------------------------------------------------------|
| `SEEDER_PROYEK`  | Ya, bila ada >1 proyek       | Kode proyek tujuan.                                                   |
| `SEEDER_DRY_RUN` | Tidak                        | `true` = hanya tampilkan rencana, tidak menyimpan apa pun.            |
| `SEEDER_AKUN`    | Tidak                        | Username akun tanpa proyek yang ikut dihubungkan, pisahkan dengan koma. Superadmin dan akun milik proyek lain ditolak. |

Di akhir keluaran ada daftar **akun non-superadmin yang masih tanpa proyek**. Akun itu tidak bisa
login sampai dihubungkan ke proyek (lewat `SEEDER_AKUN` atau menu User).
