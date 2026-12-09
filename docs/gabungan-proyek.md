# Branch gabungan: satu aplikasi untuk semua proyek

Dulu setiap proyek punya branch dan server sendiri. Di branch `gabungan` semua proyek
memakai satu kode, satu database, dan satu domain. Basis kode diambil dari `intergate`.

## Cara kerja

- Tabel `proyeks` menyimpan identitas proyek: kode (nama branch lama), nama aplikasi,
  perusahaan, alamat, telepon, kop surat, penanda tangan, nomor kontrak BAST, status,
  `tanggal_mulai` (wajib) dan `tanggal_selesai` (boleh kosong).
- Semua setting perusahaan (`app_name`, `company_name`, `kop_surat`, dll.) dibaca dari
  proyek. `Setting::companyName()` dan `Perusahaan::current()` tetap dipakai, jadi file
  cetak (`pdf.blade.php`, `cetak*.blade.php`) tidak berubah.
- Kolom `proyek_id` ada di tabel master dan transaksi. Trait `BelongsToProyek` menyaring
  query ke proyek aktif dan mengisi `proyek_id` untuk data baru. Penyaringan penyedia
  (`BelongsToPenyedia`) tetap berjalan di dalam proyek.
- `App\Support\ProyekAktif` menentukan proyek aktif:
  - akun dengan `users.proyek_id` terisi selalu di proyeknya (tampilan sama seperti branch lama);
  - superadmin tanpa `proyek_id` memilih proyek di navbar (disimpan di sesi). Tanpa pilihan
    berarti mode **Semua Proyek**: hanya Dashboard gabungan, Kelola Proyek, dan User;
  - bila baru ada satu proyek, semua akun langsung masuk ke proyek itu.
- Nomor dokumen (CO, PO, SJC, dll.) unik per proyek (`ProyekAktif::unique()`).
- Tabel `id_lama` disiapkan untuk memetakan id lama ke id baru saat data proyek lain diimpor.

## Proyek baru, akun admin, dan role

- Tambah Proyek (Kelola Proyek, superadmin semua proyek) sekaligus membuat akun admin pertama:
  nama, username, password (email opsional). Akunnya memakai role `admin` bawaan dan terhubung ke
  proyek itu saja.
- Role bawaan (`proyek_id` kosong: `superadmin`, `admin`, `sekolah`, `kurir`) dipakai semua proyek
  dan dipanggil kode lewat namanya. Hanya superadmin semua proyek yang boleh mengubah izinnya;
  namanya tidak bisa diubah atau dihapus.
- Role yang dibuat di dalam proyek (oleh admin proyek atau superadmin yang memilih proyek itu)
  milik proyek itu: hanya terlihat, bisa dipilih untuk akun, dan bisa diubah di proyek itu. Nama
  boleh sama dengan role proyek lain (unique `name + guard_name + proyek_id`), tetapi tidak boleh
  memakai nama role bawaan atau `owner_penyedia_*`.
- Admin proyek tidak bisa memberi role izin yang tidak ia miliki sendiri.
- Role diberikan ke akun sebagai objek (`syncRoles([$role])`), bukan nama, karena nama bisa sama
  di dua proyek. Aturannya di `App\Support\RoleProyek`.

## Tema sidebar per proyek

- 111 tema di `App\Support\TemaSidebar`. Kunci tema yang sudah dipakai proyek jangan diubah atau dihapus.
- Cara memilih (Kelola Proyek > Edit/Tambah, kartu Aplikasi > Tema menu samping): ringkasan tema yang
  dipilih dan tombol Ganti tema. Tombol itu membuka panel dari kanan (`master/proyek/_pilih_tema.blade.php`):
  - menu samping asli di kiri tidak diredupkan dan langsung berubah saat tema disorot atau diklik, jadi itulah
    pratinjaunya. Di layar kecil, yang menu sampingnya tersembunyi, kotak "Dipilih" di atas panel menjadi contohnya;
  - saring per keluarga warna (Merah, Oranye, Kuning, Hijau, Toska, Biru, Ungu, Pink, Cokelat, Abu & netral,
    `KELUARGA_TEMA`), per gaya (Lembut = latar terang polos, Cerah = gradasi, Gelap = latar gelap polos),
    atau cari nama. Di tiap keluarga urutannya lembut, cerah, gelap, dari terang ke gelap;
  - tema yang sudah dipakai proyek lain diberi label kode proyeknya (tetap boleh dipilih);
  - Pakai tema ini / ✕ / Esc menutup panel dan menyimpan pilihan di form; Batal kembali ke pilihan saat panel
    dibuka. Pilihan baru diberi tanda "belum disimpan" sampai form disimpan.
  - Tema baru wajib dimasukkan ke salah satu keluarga di `KELUARGA_TEMA`. Kalau belum, `TemaSidebarTest` gagal.
- Jenis tema:
  - 17 cerah bergradasi dengan teks gelap (Kuning Cerah = warna kartu Antrian Sorting di Dashboard);
  - 27 gradasi warna dengan teks putih (Biru Cerah, Toska Cerah, Hijau Segar, Merah Menyala, Abu Slate dari
    kartu status Dashboard, ujung atasnya sedikit lebih pekat supaya teks menu tetap terbaca);
  - 35 latar gelap dan 32 latar terang polos.
- Tema gradasi: latar memudar dari atas ke bawah di seluruh menu samping. Hover dan submenu aktif berupa
  lapisan tembus pandang yang menjauhi warna teks, jadi kontrasnya naik, bukan turun.
  Kosong = tampilan bawaan (`sidebar-light-olive`); proyek lama tetap bawaan sampai superadmin memilih.
- Sidebar mengikuti proyek yang sedang dibuka; superadmin di mode Semua Proyek melihat tampilan bawaan.
- Kontras teks dijaga tes `TemaSidebarTest`: teks biasa, hover, menu aktif, dan submenu aktif minimal
  4.5:1 (WCAG), untuk tema gradasi di 21 titik sepanjang gradasinya. Tema baru yang tidak lolos membuat tes gagal.

## Kelompok barang di laporan per proyek

- Laporan Sorting (Kategori Barang dan Sekolah) dan Laporan Progres mengelompokkan barang menurut
  kategori barang yang dipesan di proyek itu (`App\Support\KelompokBarang`). Kelompoknya diambil dari
  semua order proyek, jadi tetap sama saat disaring per kota atau nama sekolah.
- Proyek seragam sekolah (ada kategori pakaian: baju, celana, rok, topi, dasi, dll.): format tetap.
  Laporan Sorting memakai Seragam & Atribut, Tas, Sepatu, dan Alat Tulis; Laporan Progres memakai Seragam,
  Aksesoris, Tas, dan Sepatu. Kelompok yang belum dipesan tetap tampil. Kategori lain masuk Seragam &
  Atribut (Sorting) atau Aksesoris (Progres).
- Proyek lain (misalnya kubar, meja dan kursi): hanya kelompok yang dipesan. Kategori tas, sepatu, dan alat
  tulis tetap masuk kelompoknya. Kategori lain menjadi kelompok sendiri dengan nama kategorinya, termasuk
  "Tanpa Kategori" untuk barang tanpa kategori. Supaya rapi, isi kategori semua barang di Master Barang.
- Kunci filter kelompok sendiri: `k_` + nama kategori, misalnya `?barang=paket:k_paket_meja_kursi` atau
  `?warna[k_paket_meja_kursi]=kuning`.

## PIN kurir per proyek

- Kelola Proyek > PIN Kurir: PIN 6 angka khusus proyek (tersimpan terenkripsi, unik antar proyek,
  tidak boleh sama dengan `APP_KURIR_PASSWORD`). Kosong = memakai PIN umum `APP_KURIR_PASSWORD`.
- Saat kurir membuka QR, PIN yang diminta adalah PIN proyek surat jalan itu. Lolos PIN proyek A
  tidak membuka surat jalan proyek B (`KurirPinGate`, penanda per proyek di session).
- PIN yang diketik tanpa surat jalan tujuan menentukan proyeknya sendiri; daftar "Pilih Surat
  Jalan" hanya berisi surat jalan proyek yang PIN-nya sudah dimasukkan.

## QR surat jalan (konfirmasi pengiriman kurir)

- Isi QR: `APP_URL/pengiriman/{id}/edit?p={id proyek}` (`SuratJalanCustomer::urlQrPengiriman()`).
  `{id}` adalah primary key satu tabel untuk semua proyek, jadi QR tidak pernah sama antar proyek,
  walaupun nomor surat jalannya sama (nomor unik per proyek).
- Kurir membuka QR tanpa login. Middleware `kurir.proyek` mengambil proyek dari surat jalan itu
  dan memakainya untuk seluruh request (`ProyekAktif::tetapkanUntukRequest`). Query, surat jalan
  gabungan, dan nama aplikasi di halaman kurir mengikuti proyek surat jalan itu.
- `?p=` harus sama dengan proyek surat jalan `{id}`. Bila tidak, form tidak dibuka. QR lama tanpa
  `?p=` tetap berlaku.
- Akun yang login milik proyek lain ditolak dengan pesan jelas. Superadmin global boleh membuka
  QR proyek mana pun tanpa memilih proyek.
- QR yang dicetak server lama (sebelum digabung) berisi id dari database lamanya. Proyek pertama
  (database yang dijadikan gabungan) id-nya tetap, jadi QR lamanya tetap benar. Proyek yang
  diimpor dengan `proyek:impor` mendapat id baru. Jangan arahkan domain lamanya ke server gabungan
  sebelum ada penerjemah id lama (tabel `id_lama`), karena QR lamanya bisa membuka surat jalan lain.

## Pembaruan server

Urutannya (server dengan lebih dari satu proyek):

```sh
# 1. Backup database dulu (contoh MySQL)
mysqldump -u USER -p NAMA_DATABASE > backup_sebelum_update_$(date +%Y%m%d_%H%M).sql

# 2. Ambil kode baru, lalu cek kondisi data (HANYA MEMBACA, tidak mengubah apa pun)
php artisan proyek:cek-update

# 3. Bila ada data tanpa proyek: lihat rincian yang akan dipindah ke srg (juga tidak mengubah apa pun)
SEEDER_DRY_RUN=true SEEDER_PROYEK=srg php artisan db:seed --class=PindahkanDataTanpaProyekSeeder

# 4. Jalankan migrasi dan bersihkan cache
php artisan migrate --force
php artisan optimize:clear
php artisan permission:cache-reset
php artisan queue:restart   # bila memakai queue worker
```

`proyek:cek-update` menandai dengan `[!]` hal yang perlu ditangani sebelum migrasi: akun
non-superadmin tanpa proyek (tidak bisa login), data tanpa proyek (dipindah ke srg oleh migrasi
`2026_12_07_000001`), role buatan tanpa proyek (ditautkan ke proyek pemakainya oleh migrasi
`2026_12_07_000002`), dan surat jalan yang proyeknya beda dengan ordernya.

Migrasi `2026_11_17_000001_create_proyeks_table` menjadikan database yang sedang berjalan
sebagai proyek pertama. Kode proyek diambil dari `PROYEK_KODE` di `.env`, atau dari nama
aplikasi bila kosong. Akun superadmin menjadi superadmin semua proyek; akun lain menjadi
milik proyek pertama.

## Impor proyek dari database lama

Data tiap proyek (satu branch = satu database) dipindah dengan perintah `proyek:impor`.
Contoh untuk intergate, dengan database lama bernama `intergate` di server MySQL yang sama:

```sh
# 0. Database gabungan baru (sekali saja). PROYEK_KODE membuat proyek pertama bernama intergate.
PROYEK_KODE=intergate php artisan migrate --force

# 1. Simulasi: semua langkah dijalankan lalu dibatalkan. Baca laporannya.
php artisan proyek:impor intergate --uji

# 2. Impor sungguhan, lalu unduh foto dari https://intergate.samatech.id/storage/...
php artisan proyek:impor intergate

# Ulangi unduhan foto yang gagal (aman diulang; file yang sudah ada dilewati).
php artisan proyek:impor intergate --hanya-file
```

Opsi lain: `--sumber-database=`, `--sumber-host=`, `--sumber-username=`, `--sumber-password=`,
`--url-file=`, `--tanpa-file`, `--force` (tanpa konfirmasi).

Yang dilakukan:

- Sebelum menulis apa pun, perintah memeriksa:
  - migrasi database lama sama dengan branch gabungan;
  - semua kolomnya ada di database gabungan;
  - proyek belum pernah diimpor dan belum berisi data;
  - tidak ada email atau username yang bentrok.
- Semua penulisan berada dalam satu transaksi. Bila gagal di tengah, tidak ada yang tersimpan.
- Semua baris mendapat id baru, dan pasangan id lama dengan id baru dicatat di `id_lama`. Yang diterjemahkan:
  - semua foreign key;
  - rujukan tanpa constraint (`basts.penyedia_id`, `siswas.id_sekolah`);
  - kolom morph (`media`, `audits`, `stok_barangs.ref_*`, `model_has_roles`);
  - rujukan ke baris di tabel yang sama (`parent_id`, `gabung_ke_id`).
- Username akun proyek diberi awalan kode, misalnya `admin` menjadi `intergate_admin`.
  Akun sekolah (punya `customer_id` atau role `sekolah`) tidak diubah, karena sedang dipakai. Password tetap.
- Superadmin dari database lama menjadi superadmin proyek itu saja, bukan superadmin semua proyek.
- Setting perusahaan (nama aplikasi, perusahaan, penandatangan, nomor kontrak, kop) menjadi identitas proyek.
  Tanggal mulai diambil dari order pertama. Keduanya bisa diubah di Kelola Proyek.
- Role:
  - Wilayah, permission, task, dan role bawaan (`superadmin`, `sekolah`, `kurir`) dipakai bersama.
  - Role lain milik proyek. Bila namanya sudah dipakai proyek lain, role dibuat dengan awalan kode proyek.
- Tidak ikut diimpor: sesi, cache, antrean, notifikasi belum dibaca, dan `report_stok_pos` (dihitung ulang).
- File:
  - Foto dan dokumen di disk `public` diunduh dari `{url}/storage/{path}`.
  - File di disk private (lampiran catatan verifikasi sekolah, bukti terima) tidak bisa diunduh lewat URL.
    Salin folder `storage/app/private` dari server lama.

Superadmin semua proyek adalah akun dengan `proyek_id` kosong dan role `superadmin`.

## Tes

Tes perlu MySQL (beberapa migrasi lama tidak jalan di SQLite):

```sh
DB_CONNECTION=mysql DB_DATABASE=silacak_testing php artisan test
```

`tests/Feature/GabunganProyekTest.php` menguji pemisahan data, mode Semua Proyek,
setting per proyek, menu, Kelola Proyek, dan nomor dokumen per proyek.
`tests/Feature/ImporProyekTest.php` membuat database sumber contoh dan menguji impor,
mode uji, penerjemahan id, awalan username, unduhan foto, dan penolakan impor ganda.
