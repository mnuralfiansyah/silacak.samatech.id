@extends('layouts.app')

@section('title', $proyek->exists ? 'Edit Proyek' : 'Tambah Proyek')

@php
    $nilai = fn (string $field) => old($field, $proyek->{$field});
    $tanggal = fn (string $field) => old($field, optional($proyek->{$field})->format('Y-m-d'));
@endphp

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-layer-group text-primary"></i>
                        {{ $proyek->exists ? 'Edit Proyek: ' . $proyek->namaTampil() : 'Tambah Proyek' }}
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('proyek.index') }}">Kelola Proyek</a></li>
                        <li class="breadcrumb-item active">{{ $proyek->exists ? 'Edit' : 'Tambah' }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="{{ $proyek->exists ? route('proyek.update', $proyek) : route('proyek.store') }}" method="POST"
                enctype="multipart/form-data">
                @csrf
                @if ($proyek->exists)
                    @method('PUT')
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 pl-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row">
                    <div class="col-lg-6">
                        <div class="card card-primary card-outline">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-layer-group"></i> Proyek</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="kode">Kode proyek <span class="text-danger">*</span></label>
                                    <input type="text" id="kode" name="kode" class="form-control @error('kode') is-invalid @enderror"
                                        value="{{ $nilai('kode') }}" placeholder="cakra" required>
                                    <small class="form-text text-muted">Huruf kecil tanpa spasi, biasanya nama branch lama. Tidak dipakai di URL.</small>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="tanggal_mulai">Tanggal mulai <span class="text-danger">*</span></label>
                                        <input type="date" id="tanggal_mulai" name="tanggal_mulai"
                                            class="form-control @error('tanggal_mulai') is-invalid @enderror" value="{{ $tanggal('tanggal_mulai') }}" required>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="tanggal_selesai">Tanggal selesai</label>
                                        <input type="date" id="tanggal_selesai" name="tanggal_selesai"
                                            class="form-control @error('tanggal_selesai') is-invalid @enderror" value="{{ $tanggal('tanggal_selesai') }}">
                                        <small class="form-text text-muted">Boleh dikosongkan dulu.</small>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="status">Status <span class="text-danger">*</span></label>
                                        <select id="status" name="status" class="form-control">
                                            @foreach (\App\Models\Proyek::STATUS as $value => $label)
                                                <option value="{{ $value }}" @selected($nilai('status') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="warna">Warna penanda</label>
                                        <input type="color" id="warna" name="warna" class="form-control" value="{{ $nilai('warna') ?: '#3d9970' }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card card-info card-outline">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-desktop"></i> Aplikasi</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="nama_aplikasi">Nama aplikasi <span class="text-danger">*</span></label>
                                    <input type="text" id="nama_aplikasi" name="nama_aplikasi" class="form-control @error('nama_aplikasi') is-invalid @enderror"
                                        value="{{ $nilai('nama_aplikasi') }}" required>
                                    <small class="form-text text-muted">Tampil di judul tab dan menu samping saat proyek ini dibuka.</small>
                                </div>
                                <div class="form-group">
                                    <label for="tagline">Keterangan aplikasi</label>
                                    <input type="text" id="tagline" name="tagline" class="form-control" value="{{ $nilai('tagline') }}">
                                </div>
                                @include('master.proyek._unggah_gambar', [
                                    'nama' => 'logo',
                                    'label' => 'Logo',
                                    'petunjuk' => 'JPG atau PNG, maks. 1 MB, sebaiknya persegi. Tampil di menu samping dan surat jalan. Kosongkan bila tidak ingin mengganti.',
                                    'url' => $proyek->logoUrl(),
                                    'path' => $proyek->logo_path,
                                    'maksMb' => 1,
                                    'bentuk' => 'logo',
                                ])
                            </div>
                        </div>

                        @unless ($proyek->exists)
                            <div class="card card-danger card-outline">
                                <div class="card-header"><h3 class="card-title"><i class="fas fa-user-shield"></i> Akun Admin Proyek</h3></div>
                                <div class="card-body">
                                    <p class="text-muted small mb-3">
                                        Akun pertama untuk proyek ini, dengan role <strong>admin</strong>. Akun ini hanya bisa membuka data proyek ini.
                                        Role yang nanti dibuat admin hanya berlaku di proyek ini.
                                    </p>
                                    <div class="form-group">
                                        <label for="admin_name">Nama <span class="text-danger">*</span></label>
                                        <input type="text" id="admin_name" name="admin_name" class="form-control @error('admin_name') is-invalid @enderror"
                                            value="{{ old('admin_name') }}" placeholder="Admin Cakra" required>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group col-md-6">
                                            <label for="admin_username">Username <span class="text-danger">*</span></label>
                                            <input type="text" id="admin_username" name="admin_username" class="form-control @error('admin_username') is-invalid @enderror"
                                                value="{{ old('admin_username') }}" placeholder="admin_cakra" autocomplete="off" required>
                                            <small class="form-text text-muted">Untuk login. Tanpa spasi.</small>
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label for="admin_email">Email</label>
                                            <input type="email" id="admin_email" name="admin_email" class="form-control @error('admin_email') is-invalid @enderror"
                                                value="{{ old('admin_email') }}" autocomplete="off">
                                            <small class="form-text text-muted">Boleh dikosongkan.</small>
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group col-md-6 mb-0">
                                            <label for="admin_password">Password <span class="text-danger">*</span></label>
                                            <input type="password" id="admin_password" name="admin_password" class="form-control @error('admin_password') is-invalid @enderror"
                                                minlength="8" autocomplete="new-password" required>
                                            <small class="form-text text-muted">Minimal 8 karakter.</small>
                                        </div>
                                        <div class="form-group col-md-6 mb-0">
                                            <label for="admin_password_confirmation">Ulangi password <span class="text-danger">*</span></label>
                                            <input type="password" id="admin_password_confirmation" name="admin_password_confirmation" class="form-control"
                                                minlength="8" autocomplete="new-password" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endunless

                        <div class="card card-secondary card-outline">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-key"></i> PIN Kurir</h3></div>
                            <div class="card-body">
                                <p class="text-muted small mb-3">
                                    Diminta saat kurir membuka QR surat jalan proyek ini (tanpa login). Dengan PIN sendiri, kurir proyek lain
                                    tidak bisa mengisi pengiriman proyek ini. Kosong = memakai PIN kurir umum.
                                </p>
                                <div class="form-group mb-0">
                                    <label for="pin_kurir">PIN kurir proyek (6 angka)</label>
                                    <input type="text" id="pin_kurir" name="pin_kurir" inputmode="numeric" maxlength="6" pattern="\d{6}"
                                        class="form-control @error('pin_kurir') is-invalid @enderror" value="{{ old('pin_kurir') }}" autocomplete="off"
                                        placeholder="{{ $proyek->punyaPinKurir() ? 'Kosongkan bila tidak diganti' : 'Contoh: 482915' }}">
                                    @if ($proyek->punyaPinKurir())
                                        <small class="form-text text-muted">PIN saat ini: <code>{{ $proyek->pin_kurir }}</code>. Isi untuk mengganti.</small>
                                        <div class="custom-control custom-checkbox mt-2">
                                            <input type="checkbox" class="custom-control-input" id="hapus_pin_kurir" name="hapus_pin_kurir" value="1" @checked(old('hapus_pin_kurir'))>
                                            <label class="custom-control-label" for="hapus_pin_kurir">Hapus PIN proyek (kembali ke PIN kurir umum)</label>
                                        </div>
                                    @else
                                        <small class="form-text text-muted">Saat ini memakai PIN kurir umum.</small>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card card-success card-outline">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-building"></i> Perusahaan (kop dokumen cetak)</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="nama_perusahaan">Nama perusahaan <span class="text-danger">*</span></label>
                                    <input type="text" id="nama_perusahaan" name="nama_perusahaan"
                                        class="form-control @error('nama_perusahaan') is-invalid @enderror" value="{{ $nilai('nama_perusahaan') }}" required>
                                </div>
                                <div class="form-group">
                                    <label for="alamat">Alamat</label>
                                    <textarea id="alamat" name="alamat" rows="2" class="form-control">{{ $nilai('alamat') }}</textarea>
                                </div>
                                <div class="form-group">
                                    <label for="telepon">Telepon</label>
                                    <input type="text" id="telepon" name="telepon" class="form-control" value="{{ $nilai('telepon') }}">
                                </div>
                                @include('master.proyek._unggah_gambar', [
                                    'nama' => 'kop_surat',
                                    'label' => 'Kop surat',
                                    'petunjuk' => 'JPG atau PNG, maks. 2 MB. Tampil di kepala dokumen cetak. Kosongkan bila tidak ingin mengganti.',
                                    'url' => $proyek->kopUrl(),
                                    'path' => $proyek->kop_surat_path,
                                    'maksMb' => 2,
                                    'bentuk' => 'kop',
                                ])
                            </div>
                        </div>

                        <div class="card card-warning card-outline">
                            <div class="card-header"><h3 class="card-title"><i class="fas fa-file-signature"></i> Berita Acara (BAST)</h3></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="penandatangan_nama">Nama penanda tangan</label>
                                    <input type="text" id="penandatangan_nama" name="penandatangan_nama" class="form-control" value="{{ $nilai('penandatangan_nama') }}">
                                </div>
                                <div class="form-group">
                                    <label for="penandatangan_jabatan">Jabatan penanda tangan</label>
                                    <input type="text" id="penandatangan_jabatan" name="penandatangan_jabatan" class="form-control" value="{{ $nilai('penandatangan_jabatan') }}">
                                </div>
                                <div class="form-group mb-0">
                                    <label for="nomor_kontrak">Nomor kontrak</label>
                                    <input type="text" id="nomor_kontrak" name="nomor_kontrak" class="form-control" value="{{ $nilai('nomor_kontrak') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @php($temaDipilih = old('tema_sidebar', $proyek->tema_sidebar))
                <div class="card card-dark card-outline">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-palette"></i> Tema Sidebar</h3></div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">
                            Warna menu samping saat proyek ini dibuka, supaya tidak tertukar dengan proyek lain. Semua tema sudah diuji
                            kontrasnya (minimal 4.5:1, standar WCAG), jadi teks menu selalu terbaca. <strong>Bawaan</strong> = tampilan seperti sekarang.
                        </p>
                        @error('tema_sidebar')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                        @php($pratinjauTema = \App\Support\TemaSidebar::pratinjau())
                        <div class="row">
                            <div class="col-lg-7 mb-3">
                                @foreach (\App\Support\TemaSidebar::kelompok($pratinjauTema) as $judulKelompok => $daftarTema)
                                    <div class="judul-kelompok-tema">{{ $judulKelompok }}@if (count($daftarTema) > 1) <span class="text-muted font-weight-normal">({{ count($daftarTema) }} tema)</span>@endif</div>
                                    <div class="pilihan-tema">
                                        @foreach ($daftarTema as $kunciTema => $t)
                                            <label class="tema-opsi" data-tema="{{ $kunciTema }}" title="{{ $t['nama'] }}">
                                                <input type="radio" name="tema_sidebar" value="{{ $kunciTema }}" @checked((string) $temaDipilih === (string) $kunciTema)>
                                                <span class="tema-contoh" style="background:{{ $t['warna']['latar'] }};{{ $t['gelap'] ? '' : 'border:1px solid #dee2e6' }}">
                                                    <span class="tema-baris" style="color:{{ $t['warna']['teks'] }}">Menu</span>
                                                    <span class="tema-baris" style="background:{{ $t['warna']['aksen'] }};color:{{ $t['warna']['aksen_teks'] }}">Aktif</span>
                                                    <span class="tema-baris" style="background:{{ $t['warna']['sub'] }};color:{{ $t['warna']['teks'] }}">Submenu</span>
                                                </span>
                                                <span class="tema-nama">{{ $t['nama'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endforeach
                                <small class="form-text text-muted mt-2">Arahkan kursor ke tema untuk melihat pratinjaunya, klik untuk memilih, lalu tekan Simpan.</small>
                            </div>
                            <div class="col-lg-5">
                                <div class="pratinjau-tempel">
                                    <div class="d-flex align-items-center mb-2">
                                        <strong>Pratinjau</strong>
                                        <div class="custom-control custom-switch ml-auto">
                                            <input type="checkbox" class="custom-control-input" id="pratinjauDiMenu" checked>
                                            <label class="custom-control-label small" for="pratinjauDiMenu">Coba juga di menu samping halaman ini</label>
                                        </div>
                                    </div>
                                    <div class="pratinjau-wadah" id="pratinjauSidebar">
                                        <div class="pv-sidebar">
                                            <div class="pv-brand">
                                                <img src="{{ $proyek->logoUrl() ?: \URL::to('/') . '/logo_samaraya.png' }}" alt="">
                                                <span id="pratinjauNamaAplikasi">{{ $proyek->nama_aplikasi ?: 'Nama Aplikasi' }}</span>
                                            </div>
                                            <div class="pv-menu">
                                                <div class="pv-item"><i class="fas fa-tachometer-alt"></i> Dashboard</div>
                                                <div class="pv-item pv-aktif"><i class="fas fa-school"></i> Order Sekolah</div>
                                                <div class="pv-item pv-disorot"><i class="fas fa-truck"></i> Surat Jalan <span class="pv-ket">disorot</span></div>
                                                <div class="pv-item"><i class="fas fa-database"></i> Master Data <i class="fas fa-angle-down pv-kanan"></i></div>
                                                <div class="pv-sub pv-sub-aktif"><i class="far fa-circle"></i> Barang</div>
                                                <div class="pv-sub"><i class="far fa-circle"></i> Sekolah</div>
                                                <div class="pv-sub"><i class="far fa-circle"></i> Kategori Barang</div>
                                                <div class="pv-item"><i class="fas fa-chart-bar"></i> Laporan</div>
                                            </div>
                                        </div>
                                        <div class="pv-halaman">
                                            <div class="pv-navbar"><i class="fas fa-bars"></i><span class="pv-garis" style="width:40%"></span></div>
                                            <div class="pv-isi">
                                                <span class="pv-garis" style="width:55%;height:10px"></span>
                                                <div class="pv-kartu"><span class="pv-garis"></span><span class="pv-garis" style="width:80%"></span><span class="pv-garis" style="width:65%"></span></div>
                                                <div class="pv-kartu"><span class="pv-garis" style="width:70%"></span><span class="pv-garis"></span></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="small mt-2" id="pratinjauInfo"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <script type="application/json" id="dataTemaSidebar">@json($pratinjauTema)</script>
                <style>
                    .pratinjau-tempel { position: sticky; top: 70px; }
                    .pratinjau-wadah { display: flex; height: 300px; border-radius: 8px; overflow: hidden; border: 1px solid #ced4da; box-shadow: 0 2px 8px rgba(0,0,0,.12); font-size: .82rem; }
                    .pv-sidebar { width: 52%; background: var(--latar); color: var(--teks); transition: background .15s, color .15s; }
                    .pv-brand { display: flex; align-items: center; gap: 7px; padding: 9px 10px; border-bottom: 1px solid var(--hover); color: var(--teks); font-weight: 300; font-size: .9rem; white-space: nowrap; overflow: hidden; }
                    .pv-brand img { width: 24px; height: 24px; border-radius: 50%; object-fit: contain; background: #fff; }
                    .pv-menu { padding: 6px; }
                    .pv-item, .pv-sub { display: flex; align-items: center; gap: 7px; padding: 5px 8px; margin-bottom: 2px; border-radius: 4px; color: var(--teks); white-space: nowrap; }
                    .pv-item i, .pv-sub i { width: 14px; text-align: center; }
                    .pv-sub { padding-left: 18px; }
                    .pv-aktif { background: var(--aksen); color: var(--aksen-teks); }
                    .pv-disorot { background: var(--hover); }
                    .pv-sub-aktif { background: var(--sub); }
                    .pv-kanan { margin-left: auto; }
                    .pv-ket { margin-left: auto; font-size: .65rem; opacity: .8; font-style: italic; }
                    .pv-halaman { flex: 1; background: #f4f6f9; display: flex; flex-direction: column; }
                    .pv-navbar { background: #fff; border-bottom: 1px solid #dee2e6; padding: 9px 10px; display: flex; align-items: center; gap: 8px; color: #6c757d; }
                    .pv-isi { padding: 10px; }
                    .pv-kartu { background: #fff; border-radius: 4px; padding: 8px; margin-top: 8px; box-shadow: 0 1px 2px rgba(0,0,0,.08); }
                    .pv-garis { display: block; height: 7px; width: 100%; background: #dee2e6; border-radius: 4px; margin-bottom: 5px; }
                    .pv-navbar .pv-garis { margin: 0; }
                    .pilihan-tema { display: grid; grid-template-columns: repeat(auto-fill, minmax(108px, 1fr)); gap: .75rem; }
                    .judul-kelompok-tema { font-weight: 600; font-size: .9rem; margin: 1rem 0 .5rem; padding-bottom: .25rem; border-bottom: 1px solid #e9ecef; }
                    .judul-kelompok-tema:first-child { margin-top: 0; }
                    .tema-opsi { cursor: pointer; margin: 0; position: relative; }
                    .tema-opsi input { position: absolute; opacity: 0; pointer-events: none; }
                    .tema-contoh { display: block; border-radius: 6px; padding: 7px; box-shadow: 0 1px 3px rgba(0,0,0,.2); }
                    .tema-baris { display: block; font-size: .75rem; line-height: 1.2; padding: 3px 7px; border-radius: 3px; margin-bottom: 4px; }
                    .tema-baris:last-child { margin-bottom: 0; }
                    .tema-nama { display: block; text-align: center; font-size: .8rem; margin-top: 5px; }
                    .tema-opsi input:checked + .tema-contoh { outline: 3px solid #007bff; outline-offset: 2px; }
                    .tema-opsi input:checked ~ .tema-nama { font-weight: 700; color: #007bff; }
                    .tema-opsi input:focus-visible + .tema-contoh { outline: 3px dashed #007bff; outline-offset: 2px; }
                </style>

                <div class="mb-4">
                    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
                    <a href="{{ route('proyek.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
    // Pratinjau gambar sebelum disimpan, dan cek jenis serta ukuran file di browser.
    document.querySelectorAll('.unggah-gambar').forEach(function (kotak) {
        var input = kotak.querySelector('input[type=file]');
        var img = kotak.querySelector('.pratinjau-gambar');
        var kosong = kotak.querySelector('.pratinjau-kosong');
        var tersimpan = kotak.querySelector('.keterangan-tersimpan');
        var baru = kotak.querySelector('.keterangan-baru');
        var namaFile = kotak.querySelector('.nama-file');
        var pesan = kotak.querySelector('.pesan-gambar');
        var maksByte = parseFloat(kotak.dataset.maksMb) * 1024 * 1024;
        var awal = { src: img.getAttribute('src'), ada: img.style.display !== 'none', tersimpan: tersimpan.style.display !== 'none' };
        var urlObjek = null;

        function kembalikan() {
            if (urlObjek) { URL.revokeObjectURL(urlObjek); urlObjek = null; }
            input.value = '';
            img.src = awal.src || '';
            img.style.display = awal.ada ? '' : 'none';
            kosong.style.display = awal.ada ? 'none' : '';
            tersimpan.style.display = awal.tersimpan ? '' : 'none';
            baru.style.display = 'none';
        }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            pesan.textContent = '';
            input.classList.remove('is-invalid');

            if (!file) { kembalikan(); return; }

            var salah = ['image/png', 'image/jpeg'].indexOf(file.type) === -1
                ? 'File harus berformat JPG atau PNG.'
                : (file.size > maksByte ? 'Ukuran file ' + (file.size / 1024 / 1024).toFixed(1) + ' MB, maksimal ' + kotak.dataset.maksMb + ' MB.' : '');

            if (salah) {
                kembalikan();
                pesan.textContent = salah;
                input.classList.add('is-invalid');
                return;
            }

            if (urlObjek) { URL.revokeObjectURL(urlObjek); }
            urlObjek = URL.createObjectURL(file);
            img.src = urlObjek;
            img.style.display = '';
            kosong.style.display = 'none';
            tersimpan.style.display = 'none';
            namaFile.textContent = file.name + ' (' + Math.max(1, Math.round(file.size / 1024)) + ' KB)';
            baru.style.display = '';
        });

        kotak.querySelector('.batal-pilih').addEventListener('click', kembalikan);
    });

    // Pratinjau tema sidebar: panel contoh selalu mengikuti tema yang disorot/dipilih; menu samping
    // halaman ini ikut berubah sementara (belum disimpan) setelah pengguna menyentuh pilihan tema.
    (function () {
        var data = document.getElementById('dataTemaSidebar');
        var panel = document.getElementById('pratinjauSidebar');
        if (!data || !panel) { return; }
        var TEMA = JSON.parse(data.textContent);
        var info = document.getElementById('pratinjauInfo');
        var saklar = document.getElementById('pratinjauDiMenu');
        var aside = document.querySelector('aside.main-sidebar');
        var kelasAsli = aside ? aside.className : '';
        var gaya = document.createElement('style');
        document.head.appendChild(gaya);
        var sudahDisentuh = false;

        function dipilih() {
            var r = document.querySelector('input[name="tema_sidebar"]:checked');
            return r ? r.value : '';
        }

        function tampilkan(kunci) {
            var t = TEMA[kunci] || TEMA[''];
            var w = t.warna;
            panel.style.setProperty('--latar', w.latar);
            panel.style.setProperty('--teks', w.teks);
            panel.style.setProperty('--aksen', w.aksen);
            panel.style.setProperty('--aksen-teks', w.aksen_teks);
            panel.style.setProperty('--hover', w.hover);
            panel.style.setProperty('--sub', w.sub);

            var k = t.kontras;
            var teks = document.createElement('span');
            teks.textContent = t.nama + ' · kontras teks ' + k.teks + ':1, menu aktif ' + k.aktif + ':1, submenu ' + k.sub + ':1 ';
            var lencana = document.createElement('span');
            lencana.className = 'badge ' + (t.lolos ? 'badge-success' : 'badge-warning');
            lencana.textContent = t.lolos ? 'Terbaca baik' : 'Kontras di bawah standar (4.5:1)';
            info.replaceChildren(teks, lencana);

            if (!aside || !sudahDisentuh) { return; }
            if (saklar.checked) {
                aside.className = kelasAsli.replace(/\b(sidebar-(light|dark)-[\w-]+|tema-sidebar[\w-]*)\b/g, '').replace(/\s+/g, ' ').trim() + ' ' + t.kelas;
                gaya.textContent = t.css;
            } else {
                aside.className = kelasAsli;
                gaya.textContent = '';
            }
        }

        document.querySelectorAll('.tema-opsi').forEach(function (opsi) {
            opsi.addEventListener('mouseenter', function () { sudahDisentuh = true; tampilkan(opsi.dataset.tema); });
            opsi.addEventListener('mouseleave', function () { tampilkan(dipilih()); });
            opsi.querySelector('input').addEventListener('change', function () { sudahDisentuh = true; tampilkan(dipilih()); });
        });
        saklar.addEventListener('change', function () { sudahDisentuh = true; tampilkan(dipilih()); });
        tampilkan(dipilih());
    })();
</script>
@endsection
