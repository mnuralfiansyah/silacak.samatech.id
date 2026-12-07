<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pilih Surat Jalan - {{ \App\Models\Setting::appName() }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <style>
        body {
            font-family: 'Inter', system-ui, -apple-system, Arial, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 1.5rem 1rem;
        }
        .lanjut-card {
            width: 100%;
            max-width: 420px;
            border-radius: 18px;
            border: none;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.10);
        }
        .lanjut-card .card-body { padding: 1.75rem 1.25rem; }
        .lanjut-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #e8f7ee;
            color: #16a34a;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.7rem;
            margin: 0 auto 1.1rem;
        }
        .lanjut-title {
            font-weight: 700;
            font-size: 1.25rem;
            color: #111827;
            text-align: center;
            margin-bottom: 0.35rem;
        }
        .lanjut-subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 0.92rem;
            margin-bottom: 1.5rem;
        }
        .sj-item {
            display: block;
            padding: 0.9rem 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            margin-bottom: 0.6rem;
            color: #111827;
            text-decoration: none;
        }
        .sj-item:hover, .sj-item:focus {
            border-color: #2563eb;
            background: #f8fbff;
            color: #111827;
            text-decoration: none;
        }
        .sj-nomor { font-weight: 700; font-size: 0.98rem; }
        .sj-customer { color: #6b7280; font-size: 0.85rem; margin-top: 0.15rem; }
        .sj-tanggal { color: #9ca3af; font-size: 0.78rem; margin-top: 0.2rem; }
        .sj-proyek { color: #1d4ed8; font-size: 0.78rem; font-weight: 600; margin-top: 0.2rem; }
        .sj-chevron { float: right; color: #9ca3af; margin-top: 0.4rem; }
        .lanjut-kosong {
            text-align: center;
            color: #6b7280;
            font-size: 0.92rem;
            padding: 1.5rem 0.5rem;
        }
        .lanjut-footer {
            text-align: center;
            color: #9ca3af;
            font-size: 0.78rem;
            margin-top: 1.2rem;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="card lanjut-card">
        <div class="card-body">
            <div class="lanjut-icon"><i class="fas fa-clipboard-check"></i></div>
            <div class="lanjut-title">Pilih Surat Jalan</div>
            <div class="lanjut-subtitle">
                PIN sudah benar. Tekan surat jalan yang mau diisi.
            </div>

            @forelse ($daftar as $sj)
                <a class="sj-item" href="{{ route('pengiriman.edit', $sj->id) }}">
                    <i class="fas fa-chevron-right sj-chevron"></i>
                    <div class="sj-nomor">{{ $sj->nomor_surat_jalan ?: ('#' . $sj->id) }}</div>
                    <div class="sj-customer">{{ $sj->nama_customer ?: 'Customer tidak tercatat' }}</div>
                    @if (($tampilkanProyek ?? false) && $sj->proyek)
                        <div class="sj-proyek"><i class="fas fa-building mr-1"></i>{{ $sj->proyek->nama_perusahaan ?: $sj->proyek->kode }}</div>
                    @endif
                    @if ($sj->tanggal_indonesia || $sj->tanggal)
                        <div class="sj-tanggal">{{ $sj->tanggal_indonesia ?: $sj->tanggal }}</div>
                    @endif
                </a>
            @empty
                <div class="lanjut-kosong">
                    <i class="fas fa-inbox fa-2x mb-2 d-block" style="color: #d1d5db;"></i>
                    Tidak ada surat jalan yang menunggu diantar.
                </div>
            @endforelse

            <div class="lanjut-footer">
                <i class="fas fa-qrcode mr-1"></i>
                Scan QR pada lembar surat jalan untuk langsung membuka form pengirimannya.
            </div>
        </div>
    </div>

    <script>
        (function () {
            // Sesi halaman ini ikut dijaga supaya tautan di bawah tidak berujung
            // diminta PIN lagi saat ditekan.
            var sesiUrl = @json(route('pengiriman.sesi'));

            function segarkanSesi() {
                if (!window.fetch) { return; }

                fetch(sesiUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store'
                }).catch(function () {});
            }

            setInterval(segarkanSesi, 4 * 60 * 1000);

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) { segarkanSesi(); }
            });
        })();
    </script>
</body>
</html>
