<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="robots" content="noindex, nofollow">
    <title>Masukkan PIN - {{ \App\Models\Setting::appName() }}</title>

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
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
        }
        .pin-card {
            width: 100%;
            max-width: 420px;
            border-radius: 18px;
            border: none;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.10);
        }
        .pin-card .card-body { padding: 2rem 1.5rem; }
        .pin-icon {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #eff5ff;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.7rem;
            margin: 0 auto 1.1rem;
        }
        .pin-title {
            font-weight: 700;
            font-size: 1.25rem;
            color: #111827;
            text-align: center;
            margin-bottom: 0.35rem;
        }
        .pin-subtitle {
            text-align: center;
            color: #6b7280;
            font-size: 0.92rem;
            margin-bottom: 1.6rem;
        }
        .pin-boxes {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.5rem;
            margin-bottom: 1.25rem;
        }
        .pin-boxes input {
            width: 100%;
            height: 56px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #111827;
            border: 1px solid #d0d6e4;
            border-radius: 12px;
            background: #fff;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .pin-boxes input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }
        .pin-boxes.is-invalid input { border-color: #dc3545; }
        .btn-pin {
            width: 100%;
            padding: 0.85rem 1rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.02rem;
        }
        .pin-alert {
            border-radius: 10px;
            font-size: 0.9rem;
            padding: 0.7rem 0.9rem;
        }
        .pin-footer {
            text-align: center;
            color: #9ca3af;
            font-size: 0.78rem;
            margin-top: 1.4rem;
        }
        @keyframes pin-shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }
        .pin-shake { animation: pin-shake 0.28s ease; }
    </style>
</head>
<body>
    <div class="card pin-card">
        <div class="card-body">
            <div class="pin-icon"><i class="fas fa-lock"></i></div>
            <div class="pin-title">Masukkan PIN Kurir</div>
            <div class="pin-subtitle">
                Halaman pengiriman ini terkunci. Masukkan {{ $pinLength }} digit PIN untuk melanjutkan.
            </div>

            @if (! $pinConfigured)
                <div class="alert alert-warning pin-alert">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    PIN kurir belum diatur pada server (<code>APP_KURIR_PASSWORD</code>). Hubungi admin.
                </div>
            @endif

            @error('pin')
                <div class="alert alert-danger pin-alert">
                    <i class="fas fa-times-circle mr-1"></i> {{ $message }}
                </div>
            @enderror

            @if (! empty($notice))
                <div class="alert alert-info pin-alert">
                    <i class="fas fa-info-circle mr-1"></i> {{ $notice }}
                </div>
            @endif

            <form method="POST" action="{{ route('pengiriman.pin.verify') }}" id="pinForm" autocomplete="off">
                @csrf
                <input type="hidden" name="pin" id="pinValue">
                {{-- Tujuan ikut di form supaya tidak hilang walau session sempat mati. --}}
                <input type="hidden" name="next" id="pinNext" value="{{ $next ?? '' }}">

                <div class="pin-boxes @error('pin') is-invalid @enderror" id="pinBoxes">
                    @for ($i = 0; $i < $pinLength; $i++)
                        <input type="tel" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                               class="pin-digit" data-index="{{ $i }}"
                               aria-label="Digit PIN ke-{{ $i + 1 }}">
                    @endfor
                </div>

                <button type="submit" class="btn btn-primary btn-pin" id="pinSubmit" disabled>
                    <i class="fas fa-unlock-alt mr-1"></i> Buka Halaman
                </button>
            </form>

            <div class="pin-footer">
                PIN diberikan oleh admin gudang. Jangan dibagikan ke pihak lain.
            </div>
        </div>
    </div>

    <script>
        (function () {
            var boxes = Array.prototype.slice.call(document.querySelectorAll('.pin-digit'));
            var form = document.getElementById('pinForm');
            var hidden = document.getElementById('pinValue');
            var submit = document.getElementById('pinSubmit');
            var wrapper = document.getElementById('pinBoxes');
            var tokenInput = form.querySelector('input[name="_token"]');
            var nextInput = document.getElementById('pinNext');
            var sesiUrl = '{{ route('pengiriman.sesi') }}';
            var pinUrl = '{{ route('pengiriman.pin') }}';
            var length = boxes.length;
            var sedangKirim = false;

            // Token CSRF di halaman ini bisa basi kalau kurir membiarkannya
            // terbuka lama. Token selalu diambil ulang sesaat sebelum dikirim,
            // dan diperbarui berkala supaya session-nya juga tetap hidup.
            function segarkanSesi() {
                if (!window.fetch) { return Promise.resolve(null); }

                return fetch(sesiUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store'
                }).then(function (res) {
                    return res.json();
                }).then(function (data) {
                    if (data && data.token && tokenInput) { tokenInput.value = data.token; }
                    return data;
                }).catch(function () { return null; });
            }

            function kirim() {
                if (sedangKirim) { return; }
                sedangKirim = true;
                submit.disabled = true;

                // Gagal ambil token pun tetap dikirim: server sudah menangani
                // token kedaluwarsa dengan mengembalikan halaman PIN ini lagi.
                segarkanSesi().then(function () { form.submit(); });
            }

            // Sesi sudah lolos PIN dari tab/tempat lain: tidak perlu ketik lagi.
            function cekSudahLolos(data) {
                if (data && data.pin_ok) {
                    window.location.replace(nextInput && nextInput.value ? nextInput.value : pinUrl);
                }
            }

            setInterval(function () { segarkanSesi(); }, 4 * 60 * 1000);

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) { segarkanSesi().then(cekSudahLolos); }
            });

            // Halaman yang dibuka lagi dari cache tombol back membawa token lama.
            window.addEventListener('pageshow', function (e) {
                if (e.persisted) { sedangKirim = false; sync(); segarkanSesi(); }
            });

            function value() {
                return boxes.map(function (b) { return b.value; }).join('');
            }

            function sync() {
                var pin = value();
                hidden.value = pin;
                submit.disabled = pin.length !== length;
                return pin;
            }

            boxes.forEach(function (box, index) {
                box.addEventListener('input', function () {
                    // Sisakan angka saja; sebagian keyboard HP mengirim karakter lain.
                    box.value = box.value.replace(/[^0-9]/g, '').slice(0, 1);

                    if (box.value && index < length - 1) {
                        boxes[index + 1].focus();
                    }

                    if (sync().length === length) {
                        kirim();
                    }
                });

                box.addEventListener('keydown', function (e) {
                    if (e.key === 'Backspace' && !box.value && index > 0) {
                        boxes[index - 1].focus();
                        boxes[index - 1].value = '';
                        sync();
                        e.preventDefault();
                    }
                    if (e.key === 'ArrowLeft' && index > 0) { boxes[index - 1].focus(); }
                    if (e.key === 'ArrowRight' && index < length - 1) { boxes[index + 1].focus(); }
                });

                box.addEventListener('focus', function () { box.select(); });

                box.addEventListener('paste', function (e) {
                    e.preventDefault();
                    var text = (e.clipboardData || window.clipboardData).getData('text') || '';
                    var digits = text.replace(/[^0-9]/g, '').slice(0, length).split('');
                    digits.forEach(function (digit, offset) {
                        if (boxes[offset]) { boxes[offset].value = digit; }
                    });
                    boxes[Math.min(digits.length, length - 1)].focus();
                    if (sync().length === length) { kirim(); }
                });
            });

            form.addEventListener('submit', function (e) {
                if (!sedangKirim) {
                    e.preventDefault();
                    kirim();
                }
            });

            if (wrapper.classList.contains('is-invalid')) {
                wrapper.classList.add('pin-shake');
            }

            if (boxes.length) { boxes[0].focus(); }
        })();
    </script>
</body>
</html>
