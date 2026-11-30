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
