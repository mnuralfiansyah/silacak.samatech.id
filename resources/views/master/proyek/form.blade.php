@extends('layouts.app')

@section('title', $proyek->exists ? 'Edit Proyek' : 'Tambah Proyek')

@php
    $nilai = fn (string $field) => old($field, $proyek->{$field});
    $tanggal = fn (string $field) => old($field, optional($proyek->{$field})->format('Y-m-d'));
    // Tema menu samping: ringkasan di kartu Aplikasi, pilihannya di panel _pilih_tema.
    $pratinjauTema = \App\Support\TemaSidebar::pratinjau();
    $temaTersimpan = (string) $proyek->tema_sidebar;
    $temaDipilih = (string) old('tema_sidebar', $proyek->tema_sidebar);
    $temaRingkas = $pratinjauTema[$temaDipilih] ?? $pratinjauTema[''];
    $temaDipakai ??= [];
    $gayaMini = fn (array $w) => '--latar:' . $w['latar_css'] . ';--teks:' . $w['teks'] . ';--aksen:' . $w['aksen'];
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
                                <div class="form-group mb-0">
                                    <label for="bukaPilihTema">Tema menu samping</label>
                                    <button type="button" id="bukaPilihTema" class="tema-ringkas @error('tema_sidebar') is-invalid @enderror"
                                        aria-haspopup="dialog" aria-controls="panelTema">
                                        <span class="tema-mini tema-mini-sedang" id="ringkasMini" style="{{ $gayaMini($temaRingkas['warna']) }}"><span></span><span></span><span></span></span>
                                        <span class="tema-ringkas-teks">
                                            <span class="tema-ringkas-nama" id="ringkasNama">{{ $temaRingkas['nama'] }}</span>
                                            <span class="tema-ringkas-ket" id="ringkasKet">{{ $temaRingkas['ket'] }}</span>
                                        </span>
                                        <span class="tema-ringkas-aksi"><i class="fas fa-palette"></i> Ganti tema</span>
                                    </button>
                                    <div class="tema-belum-simpan" id="ringkasBelumSimpan" {{ $temaDipilih === $temaTersimpan ? 'hidden' : '' }}>
                                        <i class="fas fa-info-circle"></i> Tema baru belum disimpan.
                                        <button type="submit" class="btn btn-success btn-xs ml-auto"><i class="fas fa-save"></i> Simpan sekarang</button>
                                    </div>
                                    @error('tema_sidebar')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                    <small class="form-text text-muted">Warna menu samping saat proyek ini dibuka, supaya tidak tertukar dengan proyek lain.</small>
                                </div>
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

                @include('master.proyek._pilih_tema')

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
</script>
@endsection
