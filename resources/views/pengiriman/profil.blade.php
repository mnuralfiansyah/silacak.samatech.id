<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Profil Kurir - {{ \App\Models\Setting::appName() }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    <style>
        body { font-family: 'Inter', system-ui, -apple-system, Arial, sans-serif; background: #f4f6f9; min-height: 100vh; }
        .font-weight-semibold { font-weight: 600; }
        .content-wrapper { background: #f4f6f9; }
        .container-mobile { max-width: 520px; margin: 0 auto; }
        .card { border-radius: 14px; border: none; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06); }
        .list-group-item { display: flex; justify-content: space-between; align-items: center; }
        .list-group-item .label { color: #6b7280; font-weight: 600; }
        .form-control { border-radius: 8px; }
        .btn { border-radius: 8px; font-weight: 600; }
    </style>
</head>

<body class="hold-transition layout-top-nav">
    <div class="wrapper">
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <div class="container container-mobile align-items-center">
                <a class="navbar-brand d-flex align-items-center" href="{{ route('pengiriman.index') }}">
                    <i class="fas fa-shipping-fast mr-2 text-primary"></i>
                    <span class="font-weight-semibold">Kurir Mobile</span>
                </a>
            </div>
        </nav>

        <div class="content-wrapper">
            <div class="content pt-4 pb-5">
                <div class="container container-mobile">
                    <div class="card mb-3">
                        <div class="card-header">
                            <h4 class="mb-0"><i class="fas fa-id-card mr-2 text-primary"></i> Profil Kurir</h4>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <span class="label">Nama Kurir</span>
                                    <span>{{ optional($kurir)->nama_kurir ?? ($user->name ?? '-') }}</span>
                                </li>
                                <li class="list-group-item">
                                    <span class="label">Nama Ekspedisi</span>
                                    <span>{{ optional(optional($kurir)->ekspedisi)->nama_ekspedisi ?? '-' }}</span>
                                </li>
                                <li class="list-group-item">
                                    <span class="label">Nomor WA (Username)</span>
                                    <span>{{ optional($kurir)->no_wa ?? ($user->username ?? '-') }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-key mr-2 text-secondary"></i> Ganti Password</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('profil_kurir.post') }}">
                                @csrf
                                <div class="form-group">
                                    <label>Password Lama</label>
                                    <input type="password" name="old_password" class="form-control" required autocomplete="current-password">
                                </div>
                                <div class="form-group">
                                    <label>Password Baru</label>
                                    <input type="password" name="password" class="form-control" minlength="6" required autocomplete="new-password">
                                </div>
                                <div class="form-group">
                                    <label>Konfirmasi Password Baru</label>
                                    <input type="password" name="password_confirmation" class="form-control" minlength="6" required autocomplete="new-password">
                                </div>
                                <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button>

                                <a class="btn btn-secondary btn-block" href="{{ route('pengiriman.index') }}">Kembali</a>
                            </form>

                             


                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.4/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @if (session('success'))
    <script>
        Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')), timer: 2500, showConfirmButton: false });
    </script>
    @endif
    @if (session('error'))
    <script>
        Swal.fire({ icon: 'error', title: 'Gagal', text: @json(session('error')), showConfirmButton: true });
    </script>
    @endif
</body>
</html>
