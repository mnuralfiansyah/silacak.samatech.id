<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

## Setup Font PDF (Arial Black) di Server Baru

PDF **label koli** (`SuratJalanCustomerController::registerArialBlack()`) memakai font Arial Black.
DomPDF **tidak** membaca font sistem — font dibaca langsung dari `public/fonts/ariblk.ttf`,
jadi `apt install ttf-mscorefonts-installer` / `fc-cache` tidak ada gunanya di sini.

File `public/fonts/ariblk.ttf` sudah di-track git, jadi otomatis ikut saat `git clone` / `git pull`.
Yang perlu disiapkan di server baru hanya **folder cache `storage/fonts` yang bisa ditulis PHP**,
karena DomPDF menulis metrics `.ufm` + `installed-fonts.json` ke sana saat render pertama.

### Ubuntu / Debian (jalankan sebagai root, dari root folder project)

```bash
U=$(ps -eo user,comm | awk '$2 ~ /php-fpm/ && $1 != "root" {print $1; exit}'); U=${U:-www-data}; md5sum public/fonts/ariblk.ttf && mkdir -p storage/fonts && rm -f storage/fonts/arialblack_* storage/fonts/installed-fonts.json && chown -R $U:$U storage/fonts && chmod -R 775 storage/fonts && sudo -u $U test -w storage/fonts && echo "OK user=$U siap - buka PDF label koli sekarang"
```

### CentOS / RHEL (tambahan `chcon` kalau SELinux Enforcing)

```bash
U=$(ps -eo user,comm | awk '$2 ~ /php-fpm/ && $1 != "root" {print $1; exit}'); U=${U:-www}; md5sum public/fonts/ariblk.ttf && mkdir -p storage/fonts && rm -f storage/fonts/arialblack_* storage/fonts/installed-fonts.json && chown -R $U:$U storage/fonts && chmod -R 775 storage/fonts && { [ "$(getenforce 2>/dev/null)" = "Enforcing" ] && chcon -R -t httpd_sys_rw_content_t storage; true; } && sudo -u $U test -w storage/fonts && echo "OK user=$U siap - buka PDF label koli sekarang"
```

### Verifikasi

1. Output perintah di atas harus menampilkan md5 `ec8b4d9c0e68604dfbeda73d0213c82e`
   (ukuran 167592 byte). Kalau beda, file TTF korup saat transfer — upload ulang
   dari `C:\Windows\Fonts\ariblk.ttf` dengan mode **binary**.
2. Baris terakhir harus `OK user=... siap`.
3. Buka PDF label koli sekali dari browser, lalu cek:

   ```bash
   ls -l storage/fonts/ && cat storage/fonts/installed-fonts.json
   ```

   Harus muncul `arialblack_normal_*.ufm`, `arialblack_bold_*.ufm`, dan JSON berisi
   **nama file relatif saja** (bukan path absolut):

   ```json
   {"arialblack":{"normal":"arialblack_normal_fb59a79b...","bold":"arialblack_bold_fb59a79b..."}}
   ```

### Troubleshooting

| Gejala | Penyebab & solusi |
| --- | --- |
| Teks label jadi Helvetica / tidak tebal | `storage/fonts` tidak writable — ulangi perintah di atas, cek `storage/logs/laravel.log` |
| `installed-fonts.json` berisi path absolut (mis. `\WSL.LOCALHOST\...`) | Folder `storage/fonts` ke-copy dari mesin lain. Hapus isinya (`rm -f storage/fonts/arialblack_* storage/fonts/installed-fonts.json`) lalu render ulang |
| `chown: Operation not permitted` | Perintah dijalankan bukan sebagai root. Pakai `sudo` atau `su -` dulu |
| User PHP-FPM bukan `www-data`/`www` | Cek dengan `ps aux \| grep '[p]hp-fpm'`, lalu sesuaikan variabel `U` |
| PDF gagal render sama sekali | Ekstensi PHP kurang. Cek `php -m \| grep -E 'mbstring\|dom\|gd'` |

> Catatan: `/storage/fonts` ada di `.gitignore` dan memang **tidak boleh** di-commit —
> isinya cache yang path-nya spesifik per mesin.
