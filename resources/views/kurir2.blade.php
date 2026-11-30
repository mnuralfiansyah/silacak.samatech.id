<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <title>Dashboard Kurir - AdminLTE3 (Mobile)</title>

    <!-- Font: (opsional, agar rapi di mobile) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 5 (AdminLTE3) -->
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">

  <!-- AdminLTE 3 + Bootstrap 4 (CDN) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

  <style>
    body {
      font-family: 'Inter', system-ui, -apple-system, Arial, sans-serif;
      background: #f4f6f9;
      min-height: 100vh;
    }

    .font-weight-semibold {
      font-weight: 600;
    }

    .main-header {
      position: sticky;
      top: 0;
      background: rgba(255, 255, 255, 0.98);
      border-bottom: 1px solid #eef1f6;
      backdrop-filter: blur(8px);
      z-index: 1050;
      transition: box-shadow 0.2s ease;
    }

    .main-header .navbar-brand {
      font-weight: 700;
      letter-spacing: 0.01em;
    }

    .main-header .kurir-user-meta small {
      font-size: 0.75rem;
    }

    .content-wrapper {
      background: #f4f6f9;
    }

    .card {
      border-radius: 14px;
      border: none;
      box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
    }

    .card-header {
      background: transparent;
      border-bottom: none;
    }

    .small-box {
      border-radius: 14px;
      box-shadow: none;
    }

    .small-box .inner small {
      font-size: 0.75rem;
      display: block;
      color: rgba(255, 255, 255, 0.75);
    }

    .small-box.bg-primary .inner small {
      color: rgba(255, 255, 255, 0.8);
    }

    .small-box-footer {
      border-bottom-left-radius: 14px;
      border-bottom-right-radius: 14px;
    }

    .kurir-filter-chips {
      display: flex;
      gap: 0.5rem;
      overflow-x: auto;
      padding-bottom: 0.25rem;
      -ms-overflow-style: none;
      scrollbar-width: none;
    }

    .kurir-filter-chips::-webkit-scrollbar {
      display: none;
    }

    .kurir-filter-chips button {
      border-radius: 999px;
      border: 1px solid #d0d6e4;
      background: #fff;
      color: #1f2937;
      font-size: 0.85rem;
      font-weight: 600;
      padding: 0.4rem 0.95rem;
      transition: all 0.2s ease;
      white-space: nowrap;
    }

    .kurir-filter-chips button.active {
      background: #2563eb;
      border-color: #2563eb;
      color: #fff;
      box-shadow: 0 14px 32px rgba(37, 99, 235, 0.25);
    }

    .kurir-filter-chips button .chip-count {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      margin-left: 0.45rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.25);
      padding: 0.1rem 0.5rem;
      font-size: 0.7rem;
      font-weight: 600;
    }

    .list-shipment .list-group-item {
      border-color: #eceff5;
      padding: 0.9rem;
      border-left: none;
      border-right: none;
    }

    .list-shipment .list-group-item:first-child {
      border-top: none;
    }

    .list-shipment .badge {
      font-size: 0.75rem;
    }

    .list-shipment .btn {
      border-radius: 999px;
      font-weight: 600;
    }

    .sticky-bottom-bar {
      position: fixed;
      left: 0;
      right: 0;
      bottom: 0;
      background: rgba(255, 255, 255, 0.96);
      border-top: 1px solid #e3e6ef;
      padding: 0.75rem 1rem calc(env(safe-area-inset-bottom, 0px) + 0.75rem);
      backdrop-filter: blur(8px);
      z-index: 1040;
      box-shadow: 0 -10px 24px rgba(15, 23, 42, 0.08);
      display: flex;
      justify-content: center;
    }

    .sticky-bottom-bar .btn-lg {
      font-weight: 600;
      box-shadow: 0 18px 36px rgba(59, 130, 246, 0.22);
    }

    .user-menu-dropdown {
      min-width: 180px;
    }

    .user-menu-dropdown .dropdown-item {
      font-size: 0.9rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .user-menu-dropdown form {
      margin: 0;
    }

    .bottom-bar-spacer {
      height: 96px;
    }

    .empty-state {
      padding: 2.5rem 1rem;
      color: #94a3b8;
      font-size: 0.95rem;
    }

    body.scanner-no-scroll {
      overflow: hidden;
    }

    .scanner-modal {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(7, 10, 20, 0.92);
      z-index: 2000;
      overflow: hidden;
      -webkit-backdrop-filter: blur(6px);
      backdrop-filter: blur(6px);
    }

    .scanner-modal.active {
      display: flex;
      flex-direction: column;
    }

    .scanner-modal-content {
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .scanner-body {
      position: relative;
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .scanner-toolbar {
      position: sticky;
      top: 0;
      z-index: 3;
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 10px;
      padding: calc(env(safe-area-inset-top, 0px) + 10px) 16px 10px 16px;
      background: rgba(15, 23, 42, 0.55);
    }

    .scanner-toolbar .btn-icon {
      width: 44px;
      height: 44px;
      padding: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      box-shadow: 0 10px 28px rgba(15, 23, 42, 0.35);
    }

    .qr-view {
      position: relative;
      z-index: 1;
      width: 100%;
      margin: 0 auto;
      flex: 1 1 auto;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0 16px;
    }

    .scanner-footer {
      position: sticky;
      bottom: 0;
      z-index: 2;
      text-align: center;
      color: #f8fafc;
      padding: 14px 20px calc(env(safe-area-inset-bottom, 0px) + 16px);
      background: linear-gradient(180deg, rgba(15, 23, 42, 0) 0%, rgba(15, 23, 42, 0.45) 40%, rgba(15, 23, 42, 0.78) 100%);
    }

    .scanner-footer p {
      margin: 0 0 12px 0;
      font-size: 0.92rem;
      letter-spacing: 0.01em;
    }

    .scanner-line {
      width: 80%;
      max-width: 320px;
      height: 3px;
      background: linear-gradient(90deg, transparent, #38bdf8, transparent);
      margin: 0 auto;
      animation: scan-line 2s ease-in-out infinite;
    }

    @keyframes scan-line {
      0%,
      100% {
        opacity: 0.25;
        transform: translateY(-6px);
      }

      50% {
        opacity: 1;
        transform: translateY(6px);
      }
    }

    @media (min-width: 576px) {

      /* Supaya tetap terasa mobile di desktop kecil */
      .container-mobile {
        max-width: 520px;
      }

      .main-header .kurir-user-meta {
        display: block;
      }
    }
  </style>
</head>

<body class="hold-transition layout-top-nav">
  @php
    $authUser = auth()->user();
    $kurirName = "alfin";//optional($authUser)->name ?: optional($authUser)->username ?: 'Kurir';
    $todayString = \Carbon\Carbon::now()
        ->timezone(config('app.timezone', 'Asia/Jakarta'))
        ->locale('id')
        ->isoFormat('D MMMM Y');

    $defaultShipments =  [
    
];




    $shipmentsCollection = collect($shipments ?? $defaultShipments)->map(function ($shipment) {
        return array_merge([
            'code' => null,
            'status_key' => 'pending',
            'status_label' => 'Belum Diantar',
            'status_class' => 'secondary',
            'recipient' => '-',
            'address' => '-',
        ], $shipment);
    });

    $shipments = $shipmentsCollection;
    $totalAssigned = $totalAssigned ?? $shipmentsCollection->whereIn('status_key', ['pending', 'in_progress'])->count();
    $totalCompleted = $totalCompleted ?? $shipmentsCollection->where('status_key', 'completed')->count();
    $inProgressCount = $shipmentsCollection->where('status_key', 'in_progress')->count();
    $pendingCount = $shipmentsCollection->where('status_key', 'pending')->count();
    $completedCount = $totalCompleted;
    $totalShipments = $shipmentsCollection->count();
  @endphp
  <div class="wrapper">

    <!-- Top Navbar (fixed untuk kurir) -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
      <div class="container container-mobile align-items-center">
        <a class="navbar-brand d-flex align-items-center" href="#">
          <i class="fas fa-shipping-fast mr-2 text-primary"></i>
          <span class="font-weight-semibold">Kurir Mobile</span>
        </a>

        <div class="ml-auto d-flex align-items-center">
          <div class="kurir-user-meta text-right mr-3">
           

          </div>
          <ul class="navbar-nav flex-row align-items-center">
            <li class="nav-item mr-2">
              <a href="#" class="nav-link"><i class="fas fa-bell"></i></a>
            </li>
            <li class="nav-item dropdown">
              <a href="#" class="nav-link d-flex align-items-center" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-user-circle fa-lg"></i>
              </a>
              <div class="dropdown-menu dropdown-menu-right user-menu-dropdown">
                <a class="dropdown-item" href="#">
                  <i class="fas fa-id-badge text-primary"></i> Profil
                </a>
                <div class="dropdown-divider"></div>
                <form method="POST" action="#">
                  @csrf
                  <button type="submit" class="dropdown-item text-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                  </button>
                </form>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
      <div class="content pt-4 pb-5">
        <div class="container container-mobile">

          <!-- RINGKASAN KURIR -->
          <div class="card mb-3">
            <div class="card-header pt-3 pb-1">
              <div class="d-flex align-items-start justify-content-between">
                <div>
                  <h2 class="h5 mb-1 font-weight-semibold">Halo, {{ $kurirName }}</h2>
                  <p class="mb-0 text-muted small">Pantau status pengirimanmu di sini.</p>
                </div>
                <span>{{ $todayString }}</span>
              </div>
            </div>

            <div class="card-body">
              <div class="row">
                <div class="col-6 mb-3">
                  <div class="small-box bg-primary mb-0">
                    <div class="inner center text-center ">
                      <h4 class="mb-1 " id="totalAssigned">{{ $totalAssigned }}</h4>
                      <p class="mb-0" style="font-size: 24px">Tugas</p>
                    
                    </div>
                    <div class="icon"></div>
                    <span class="small-box-footer"><br></span>
                    
                  </div>
                </div>

                <div class="col-6 mb-3">
                  <div class="small-box bg-success mb-0">
                    <div class="inner center text-center">
                      <h4 class="mb-1" id="totalCompleted">{{ $totalCompleted }}</h4>
                      <p class="mb-0" style="font-size: 24px">Selesai </p>
                    
                    </div>
                    <div class="icon"></div>
                    <span class="small-box-footer"><br></span>
                    
                  </div>
                </div>
              </div>

              
            </div>
          </div>

          <!-- DAFTAR PENGIRIMAN -->
          <div id="daftar" class="card list-shipment">
            <div class="card-header d-flex align-items-center">
              <h3 class="card-title mb-0"><i class="fas fa-list mr-2"></i>Daftar Tugas</h3>
              <div class="card-tools ml-auto">
                <div class="input-group input-group-sm" style="width: 200px;">
                  <input id="searchBox" type="text" class="form-control" placeholder="Cari nomor / tujuan">
                  <div class="input-group-append">
                    <button class="btn btn-default"><i class="fas fa-search"></i></button>
                  </div>
                </div>

                

                
              </div>

              
            </div>

            <div class="card-body p-0">

              <hr>

              <div class="px-3">
                <div class="mr-2">
                <div class="kurir-filter-chips mt-2">
                <button class="active" data-filter="all" type="button">
                  Semua
                  <span class="chip-count">{{ $totalShipments }}</span>
                </button>

    


                <button data-filter="pending" type="button">
                  Belum Diantar
                  <span class="chip-count chip-count-pending">{{ $pendingCount }}</span>
                </button>
                <button data-filter="completed" type="button">
                  Selesai
                  <span class="chip-count chip-count-completed">{{ $completedCount }}</span>
                </button>
              </div>
              </div>
              <hr>

              
              </div>

             
              
              <ul class="list-group list-group-flush" id="shipmentList">
                @forelse($shipments as $shipment)
                  @php
                    $code = ltrim($shipment['code'] ?? '-', '#');
                    $statusKey = $shipment['status_key'] ?? 'pending';
                    $statusClass = $shipment['status_class'] ?? 'secondary';
                    $statusLabel = $shipment['status_label'] ?? 'Belum Diantar';
                    $recipient = $shipment['recipient'] ?? '-';
                    $address = $shipment['address'] ?? '-';
                    $district = $shipment['district'] ?? '-';
                    $searchIndex = strtolower($code . ' ' . $recipient . ' ' . $address . ' ' . $statusLabel);
                  @endphp
                  <li class="list-group-item d-flex align-items-start"
                    data-status-key="{{ $statusKey }}"
                    data-search-index="{{ $searchIndex }}"
                    data-matches-filter="true"
                    data-matches-search="true">
                    <div class="mr-2 mt-1"><i class="fas fa-shipping-fast text-primary"></i></div>
                    <div class="flex-fill">
                      <div class="d-flex justify-content-between align-items-center">
                        <strong>{{ $recipient }} (#{{$code}})</strong>
                        <span class="badge badge-{{ $statusClass }} status-badge">{{ $statusLabel }}</span>
                      </div>
                      <small> {{ $address }}</small>
                      <div class="mt-2 d-flex flex-wrap">
                        
                 

               

                        <button class="btn btn-outline-secondary btn-sm btn-detail"
                          data-toggle="modal"
                          data-target="#detailModal"
                          data-code="{{ $code }}"
                          data-status="{{ $statusLabel }}"
                          data-status-class="{{ $statusClass }}"
                          data-recipient="{{ $recipient }}"
                          data-address="{{ $address }}">
                          <i class="fas fa-info-circle mr-1"></i>Lihat
                        </button>


                        <span class="ml-auto">{{$district}}</span>
                      </div>
                      
                    </div>
                  </li>
                @empty
                  <li class="list-group-item empty-state text-center">
                    Belum ada tugas pengiriman yang perlu ditangani.
                  </li> @endforelse
              </ul>
            </div>

            <div class="card-footer
        text-center">
    <button class="btn btn-outline-primary btn-block">
        <i class="fas fa-sync mr-1"></i>Muat Lebih Banyak
    </button>
    </div>
    </div>

    <!-- Bottom action -->
    <div class="bottom-bar-spacer" aria-hidden="true"></div>
    <div class="sticky-bottom-bar">
        <div class="container container-mobile px-0">
            <button class="btn btn-primary btn-lg btn-block" id="btnScanShipment" type="button">
                <i class="fas fa-qrcode mr-2"></i>Scan Nomor Pengiriman
            </button>
        </div>
    </div>

    </div>
    </div>
    </div>
    <!-- /Content Wrapper -->

    <!-- Scanner Modal -->
    <div id="scannerModal" class="scanner-modal" aria-hidden="true">
        <div class="scanner-modal-content">
            <div class="scanner-body">
                <div class="scanner-toolbar">
                    <button type="button" class="btn btn-light btn-icon" id="btnCloseScanner" title="Tutup Scanner">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div id="qr-reader-view" class="qr-view"></div>
                <div class="scanner-footer">
                    <p>Arahkan kamera ke barcode / QR nomor pengiriman.</p>
                    <div class="scanner-line"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header py-2">
                    <h5 class="modal-title">Detail Pengiriman</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <dl class="row mb-0">
                        <dt class="col-4">Nomor</dt>
                        <dd class="col-8" id="detailNomor">-</dd>
                        <dt class="col-4">Penerima</dt>
                        <dd class="col-8" id="detailPenerima">-</dd>
                        <dt class="col-4">Alamat</dt>
                        <dd class="col-8" id="detailAlamat">-</dd>
                        <dt class="col-4">Status</dt>
                        <dd class="col-8"><span class="badge badge-warning" id="detailStatus">-</span></dd>
                    </dl>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-success"><i class="fas fa-check mr-1"></i>Tandai Selesai</button>
                    <button class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    </div><!-- /.wrapper -->

    <!-- JS: jQuery, Bootstrap, AdminLTE -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.4/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>

    <script>
        (function($) {
            var $scannerModal = $('#scannerModal');
            var $qrMount = $('#qr-reader-view');
            var $searchInput = $('#searchBox');
            var h5q = null;
            var isScanning = false;
            var chosenCameraId = null;

            function bodyNoScroll() {
                $('body').addClass('scanner-no-scroll');
            }

            function bodyScroll() {
                $('body').removeClass('scanner-no-scroll');
            }

            async function openScanner(cameraId) {
                $scannerModal.addClass('active').attr('aria-hidden', 'false');
                bodyNoScroll();
                isScanning = true;
                chosenCameraId = cameraId;

                try {
                    await startCamera(cameraId);
                } catch (e) {
                    closeScanner();
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Membuka Kamera',
                        text: e && e.message ? e.message : String(e)
                    });
                }
            }

            async function startCamera(cameraId) {
                if (!h5q) {
                    h5q = new Html5Qrcode('qr-reader-view', {
                        verbose: false
                    });
                }

                var onSuccess = function(decodedText) {
                    if (navigator.vibrate) {
                        navigator.vibrate(160);
                    }

                    if ($searchInput.length) {
                        $searchInput.val(decodedText).trigger('input');
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil Scan!',
                        text: 'Nomor: ' + decodedText,
                        timer: 1600,
                        showConfirmButton: false
                    });

                    closeScanner();
                };

                var onFailure = function() {};

                var config = {
                    fps: 12,
                    qrbox: function(vw, vh) {
                        var size = Math.floor(Math.min(vw, vh) * 0.8);
                        return {
                            width: size,
                            height: size
                        };
                    },
                    formatsToSupport: [
                        Html5QrcodeSupportedFormats.QR_CODE,
                        Html5QrcodeSupportedFormats.CODE_128,
                        Html5QrcodeSupportedFormats.CODE_39,
                        Html5QrcodeSupportedFormats.EAN_13,
                        Html5QrcodeSupportedFormats.EAN_8,
                        Html5QrcodeSupportedFormats.UPC_A,
                        Html5QrcodeSupportedFormats.UPC_E
                    ]
                };

                if (h5q && h5q.isScanning) {
                    await h5q.stop().catch(function() {});
                    await h5q.clear().catch(function() {});
                }

                await h5q.start(cameraId, config, onSuccess, onFailure);
            }

            function destroyScannerInstance() {
                if ($qrMount.length) {
                    $qrMount.empty();
                }
                if (h5q) {
                    h5q = null;
                }
            }

            function closeScanner() {
                var finish = function() {
                    $scannerModal.removeClass('active').attr('aria-hidden', 'true');
                    bodyScroll();
                    isScanning = false;
                    chosenCameraId = null;
                    destroyScannerInstance();
                };

                if (h5q && h5q.isScanning) {
                    h5q.stop().then(function() {
                        h5q.clear().then(finish).catch(finish);
                    }).catch(finish);
                } else if (h5q) {
                    h5q.clear().then(finish).catch(finish);
                } else {
                    finish();
                }
            }

            function findRearCamera(devices) {
                var keywords = ['back', 'rear', 'environment', 'belakang'];

                for (var i = 0; i < devices.length; i++) {
                    var label = (devices[i].label || '').toLowerCase();
                    for (var j = 0; j < keywords.length; j++) {
                        if (label.indexOf(keywords[j]) !== -1) {
                            return devices[i];
                        }
                    }
                }

                for (var k = 0; k < devices.length; k++) {
                    var id = (devices[k].id || '').toLowerCase();
                    for (var l = 0; l < keywords.length; l++) {
                        if (id.indexOf(keywords[l]) !== -1) {
                            return devices[k];
                        }
                    }
                }

                return null;
            }

            async function chooseCameraAndOpen() {
                if (isScanning) {
                    return;
                }

                if (typeof Html5Qrcode === 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Scanner Tidak Tersedia',
                        text: 'Library html5-qrcode belum dimuat.'
                    });
                    return;
                }

                if (location.protocol !== 'https:' && location.hostname !== 'localhost') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Gunakan HTTPS',
                        text: 'Akses kamera biasanya hanya diizinkan melalui HTTPS (kecuali localhost).'
                    });
                }

                try {
                    var devices = await Html5Qrcode.getCameras();
                    if (!devices || !devices.length) {
                        throw new Error('Kamera tidak ditemukan.');
                    }

                    if (devices.length === 1) {
                        return openScanner(devices[0].id);
                    }

                    var preferred = findRearCamera(devices);
                    if (preferred) {
                        return openScanner(preferred.id);
                    }

                    var options = {};
                    devices.forEach(function(device, index) {
                        var label = device.label && device.label.trim() !== '' ? device.label : 'Kamera ' +
                            (index + 1);
                        options[device.id] = label;
                    });

                    var result = await Swal.fire({
                        title: 'Pilih Kamera',
                        input: 'select',
                        inputOptions: options,
                        inputPlaceholder: 'Pilih salah satu kamera',
                        showCancelButton: true,
                        confirmButtonText: 'Mulai Scan',
                        cancelButtonText: 'Batal',
                        allowOutsideClick: false
                    });

                    if (result.isConfirmed && result.value) {
                        return openScanner(result.value);
                    }
                } catch (err) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Mengakses Kamera',
                        text: err && err.message ? err.message : String(err)
                    });
                }
            }

            $('#btnScanShipment').on('click', function() {
                chooseCameraAndOpen();
            });

            $('#btnCloseScanner').on('click', function() {
                closeScanner();
            });

            $(document).on('keydown', function(e) {
                if (e.key === 'Escape' && $scannerModal.hasClass('active')) {
                    closeScanner();
                }
            });

            function updateShipmentVisibility() {
                $('#shipmentList > li').each(function() {
                    var $item = $(this);
                    var filterMatch = $item.data('matchesFilter');
                    var searchMatch = $item.data('matchesSearch');
                    if (typeof filterMatch === 'undefined') {
                        filterMatch = true;
                    }
                    if (typeof searchMatch === 'undefined') {
                        searchMatch = true;
                    }
                    $item.toggle(filterMatch && searchMatch);
                });
            }

            function setFilter(filter) {
                $('#shipmentList > li').each(function() {
                    var $item = $(this);
                    var statusKey = $item.data('statusKey');
                    var matches = filter === 'all' || statusKey === filter;
                    $item.data('matchesFilter', matches);
                });

                updateShipmentVisibility();
            }

            function recalculateCounters() {
                var totalAssigned = 0;
                var totalCompleted = 0;
                var inProgress = 0;
                var pending = 0;

                $('#shipmentList > li').each(function() {
                    var statusKey = $(this).data('statusKey');
                    if (statusKey === 'completed') {
                        totalCompleted += 1;
                    } else if (statusKey === 'in_progress') {
                        totalAssigned += 1;
                        inProgress += 1;
                    } else if (statusKey === 'pending') {
                        totalAssigned += 1;
                        pending += 1;
                    }
                });

                $('#totalAssigned').text(totalAssigned);
                $('#totalCompleted').text(totalCompleted);
                $('.chip-count-in-progress').text(inProgress);
                $('.chip-count-pending').text(pending);
                $('.chip-count-completed').text(totalCompleted);
            }

            function showToast(message, variant) {
                variant = variant || 'success';
                $('.toasts-top-right').remove();
                var backgroundClass = variant === 'success' ? 'bg-success' : 'bg-primary';
                var $toastWrapper = $('<div class="toasts-top-right fixed mt-3 mr-3"></div>');
                var $toast = $(
                    '<div class="toast ' + backgroundClass +
                    ' fade show" role="alert" aria-live="assertive" aria-atomic="true" data-delay="2200">' +
                    '<div class="toast-header">' +
                    '<strong class="mr-auto">Notifikasi</strong>' +
                    '<button type="button" class="ml-2 mb-1 close" data-dismiss="toast">&times;</button>' +
                    '</div>' +
                    '<div class="toast-body">' + message + '</div>' +
                    '</div>'
                );
                $toastWrapper.append($toast);
                $('body').append($toastWrapper);
                setTimeout(function() {
                    $toast.toast('hide');
                }, 2000);
                setTimeout(function() {
                    $toastWrapper.remove();
                }, 2600);
            }

            $('.kurir-filter-chips').on('click', 'button', function() {
                var $btn = $(this);
                var filter = $btn.data('filter') || 'all';

                // alert(filter);
                $btn.addClass('active').siblings().removeClass('active');
                setFilter(filter);
            });

            $('#searchBox').on('input', function() {
                var q = $(this).val().trim().toLowerCase();
                $('#shipmentList > li').each(function() {
                    var $item = $(this);
                    var index = ($item.data('searchIndex') || '').toString();
                    var matches = !q || index.indexOf(q) > -1;
                    $item.data('matchesSearch', matches);
                });
                updateShipmentVisibility();
            });

            $('#detailModal').on('show.bs.modal', function(e) {
                var $button = $(e.relatedTarget);
                var code = $button.data('code') || '-';
                var recipient = $button.data('recipient') || '-';
                var address = $button.data('address') || '-';
                var status = $button.data('status') || '-';
                var statusClass = $button.data('statusClass') || 'secondary';

                $('#detailNomor').text('#' + code);
                $('#detailPenerima').text(recipient);
                $('#detailAlamat').text(address);

                var $status = $('#detailStatus');
                $status
                    .removeClass(function(index, className) {
                        return (className.match(/badge-\S+/g) || []).join(' ');
                    })
                    .addClass('badge-' + statusClass)
                    .text(status);
            });

            $(document).on('click', '.btn-start', function() {
                var $button = $(this);
                var code = $button.data('code');
                var $item = $button.closest('.list-group-item');
                var $badge = $item.find('.status-badge');

                $badge
                    .removeClass(function(index, className) {
                        return (className.match(/badge-\S+/g) || []).join(' ');
                    })
                    .addClass('badge-warning')
                    .text('Dalam Perjalanan');

                $item.data('statusKey', 'in_progress').attr('data-status-key', 'in_progress');
                $item.find('.btn-detail')
                    .data('status', 'Dalam Perjalanan')
                    .data('statusClass', 'warning');

                $button
                    .removeClass('btn-primary btn-start')
                    .addClass('btn-success btn-done')
                    .html('<i class="fas fa-check mr-1"></i>Selesai');

                showToast('Pengiriman ' + code + ' dimulai.', 'primary');
                recalculateCounters();

                var currentFilter = $('.kurir-filter-chips button.active').data('filter') || 'all';
                setFilter(currentFilter);
            });

            $(document).on('click', '.btn-done', function() {
                var $button = $(this);
                var code = $button.data('code');
                var $item = $button.closest('.list-group-item');
                var $badge = $item.find('.status-badge');

                $badge
                    .removeClass(function(index, className) {
                        return (className.match(/badge-\S+/g) || []).join(' ');
                    })
                    .addClass('badge-success')
                    .text('Selesai');

                $item.data('statusKey', 'completed').attr('data-status-key', 'completed');
                $item.find('.btn-detail')
                    .data('status', 'Selesai')
                    .data('statusClass', 'success');

                $button.remove();

                showToast('Pengiriman ' + code + ' ditandai selesai.', 'success');
                recalculateCounters();

                var currentFilter = $('.kurir-filter-chips button.active').data('filter') || 'all';
                setFilter(currentFilter);
            });

            // Init
            setFilter('all');
            recalculateCounters();
        })(jQuery);
    </script>
    </body>

</html>
