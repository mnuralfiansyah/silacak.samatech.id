{{--
    Jaring pengaman terakhir untuk token CSRF kedaluwarsa.

    Normalnya kasus ini sudah dicegat App\Support\ExpiredCsrfResponder lewat
    bootstrap/app.php dan pengguna langsung dialihkan, jadi halaman ini hampir
    tidak pernah muncul. Kalau toh muncul (misalnya error terjadi sebelum
    session siap), tampilannya tetap ramah dan langsung mengarahkan sendiri
    ke halaman PIN, bukan layar "419 Page Expired" bawaan Laravel.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="robots" content="noindex, nofollow">
    <meta http-equiv="refresh" content="3;url={{ route('pengiriman.pin') }}">
    <title>Sesi Berakhir</title>
    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, Arial, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
        }
        .kartu {
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.10);
            padding: 2rem 1.5rem;
            text-align: center;
        }
        .judul { font-weight: 700; font-size: 1.2rem; color: #111827; margin-bottom: 0.5rem; }
        .pesan { color: #6b7280; font-size: 0.95rem; line-height: 1.6; margin-bottom: 1.4rem; }
        .tombol {
            display: inline-block;
            width: 100%;
            padding: 0.85rem 1rem;
            border-radius: 10px;
            background: #2563eb;
            color: #fff;
            font-weight: 600;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="kartu">
        <div class="judul">Sesi Halaman Berakhir</div>
        <div class="pesan">
            Halaman ini terbuka terlalu lama sehingga sesinya kedaluwarsa.
            Anda sedang dialihkan ke halaman PIN untuk melanjutkan.
        </div>
        <a class="tombol" href="{{ route('pengiriman.pin') }}">Lanjutkan</a>
    </div>
</body>
</html>
