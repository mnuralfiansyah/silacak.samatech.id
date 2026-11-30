{{-- resources/views/master/barang/barcode-autoprint.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Cetak Label – {{ $barang->kode_barang ?? $barang->id }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    html, body { margin:0; height:100%; }
    iframe { width:100%; height:100%; border:0; }
  </style>
</head>
<body>
  <iframe id="pdfFrame" src="{{ $pdfUrl }}#view=Fit&toolbar=0&navpanes=0"></iframe>

  <script>
(function () {
  const frame = document.getElementById('pdfFrame');

  // ===== Tentukan URL balik yang pasti =====
  // Prioritas: ?redirect=... -> referrer -> route default
  const REDIRECT_FALLBACK = "{{ route('barangs.index') }}";
  const qs = new URLSearchParams(location.search);
  const redirectUrl = qs.get('redirect') || document.referrer || REDIRECT_FALLBACK;

  // ---- util: aksi setelah print (berhasil / batal)
  const goBack = (() => {
    let done = false;
    return function () {
      if (done) return;
      done = true;

      if (window.opener && !window.opener.closed) {
        // Jika dibuka via window.open, tutup tab
        window.close();
      } else {
        // Arahkan ke redirectUrl yang pasti ada nilainya
        window.location.replace(redirectUrl);
      }
    };
  })();

  // ====== Heuristik fokus/blur (untuk PDF viewer di iframe) ======
  let printing = false;
  let sawBlur = false;

  window.addEventListener('blur', () => {
    if (printing) sawBlur = true; // dialog print muncul
  });

  window.addEventListener('focus', () => {
    // Jika habis blur dan kita sedang dalam mode print, anggap dialog print sudah ditutup
    if (printing && sawBlur) {
      setTimeout(goBack, 50);
    }
  });

  // ---- afterprint (kalau kebetulan didukung)
  window.addEventListener('afterprint', () => setTimeout(goBack, 150), { once: true });

  // ---- fallback Safari lama
  try {
    const mql = window.matchMedia && window.matchMedia('print');
    if (mql && mql.addListener) {
      mql.addListener((mq) => {
        // panggil saat keluar dari mode print
        if (!mq.matches) setTimeout(goBack, 50);
      });
    }
  } catch (_) {}

  // ---- pasang listener di dalam iframe (kalau same-origin; aman diabaikan jika tidak)
  frame.addEventListener('load', () => {
    try {
      const iw = frame.contentWindow;
      if (iw && 'addEventListener' in iw) {
        iw.addEventListener('afterprint', () => setTimeout(goBack, 150), { once: true });

        const mql = iw.matchMedia && iw.matchMedia('print');
        if (mql && mql.addListener) {
          mql.addListener((mq) => {
            if (!mq.matches) setTimeout(goBack, 50);
          });
        }
      }
    } catch (_) {
      // beda origin, abaikan
    }

    // Cetak setelah viewer siap
    setTimeout(() => {
      try {
        printing = true;
        sawBlur = false;
        const w = frame.contentWindow || frame;
        w.focus();
        if (w.print) w.print(); else window.print();
      } catch (e) {
        printing = true;
        sawBlur = false;
        window.print();
      }
    }, 250);
  });

  // ---- guard timeout: jika semua event gagal, tetap kembali cepat
  setTimeout(() => {
    if (printing) goBack();
  }, 50000); // 5 detik cukup agresif
})();
</script>
</body>
</html>
