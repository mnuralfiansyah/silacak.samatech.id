@extends('layouts.app')

@section('title', 'Tambah Siswa')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-user-plus text-primary"></i> Tambah Siswa</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('siswas.index') }}">Siswa</a></li>
                        <li class="breadcrumb-item active">Tambah</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <form action="{{ route('siswas.store') }}" method="POST" id="formSiswa">
                @csrf

                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <ul class="nav nav-pills" id="stepper">
                            <li class="nav-item"><a class="nav-link active" href="#" data-step="1">1. Identitas</a></li>
                            <li class="nav-item"><a class="nav-link" href="#" data-step="2">2. Keluarga</a></li>
                            <li class="nav-item"><a class="nav-link" href="#" data-step="3">3. Akademik</a></li>
                            <li class="nav-item"><a class="nav-link" href="#" data-step="4">4. Sekolah Asal</a></li>
                            <li class="nav-item"><a class="nav-link" href="#" data-step="5">5. Kondisi Khusus</a></li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <!-- Step 1: Identitas Pribadi -->
                        <div class="step" data-step="1">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>NIS</label>
                                        <input type="text" name="nis" class="form-control" value="{{ old('nis') }}">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label>NISN</label>
                                        <input type="text" name="nisn" class="form-control" value="{{ old('nisn') }}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Nama Lengkap <span class="text-danger">*</span></label>
                                        <input type="text" name="nama_lengkap" class="form-control @error('nama_lengkap') is-invalid @enderror" value="{{ old('nama_lengkap') }}" required>
                                        @error('nama_lengkap')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group"><label>Nama Panggilan</label><input type="text" name="nama_panggilan" class="form-control" value="{{ old('nama_panggilan') }}"></div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group"><label>Jenis Kelamin</label>
                                        <select name="jenis_kelamin" class="form-control">
                                            <option value="">- Pilih -</option>
                                            <option value="L" {{ old('jenis_kelamin')==='L'?'selected':'' }}>Laki-laki</option>
                                            <option value="P" {{ old('jenis_kelamin')==='P'?'selected':'' }}>Perempuan</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group"><label>Agama / Kepercayaan</label><input type="text" name="agama" class="form-control" value="{{ old('agama') }}"></div>
                                </div>
                                <div class="col-md-4"><div class="form-group"><label>Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control" value="{{ old('tempat_lahir') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control" value="{{ old('tanggal_lahir') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Kewarganegaraan</label><input type="text" name="kewarganegaraan" class="form-control" value="{{ old('kewarganegaraan') }}"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Golongan Darah</label><input type="text" name="golongan_darah" class="form-control" value="{{ old('golongan_darah') }}"></div></div>
                                <div class="col-md-9"><div class="form-group"><label>Alamat Jalan</label><input type="text" name="alamat_jalan" class="form-control" value="{{ old('alamat_jalan') }}"></div></div>
                                <div class="col-md-2"><div class="form-group"><label>RT</label><input type="text" name="rt" class="form-control" value="{{ old('rt') }}"></div></div>
                                <div class="col-md-2"><div class="form-group"><label>RW</label><input type="text" name="rw" class="form-control" value="{{ old('rw') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Kelurahan</label><input type="text" name="kelurahan" class="form-control" value="{{ old('kelurahan') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Kecamatan</label><input type="text" name="kecamatan" class="form-control" value="{{ old('kecamatan') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Kota/Kabupaten</label><input type="text" name="kota" class="form-control" value="{{ old('kota') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Provinsi</label><input type="text" name="provinsi" class="form-control" value="{{ old('provinsi') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Kode Pos</label><input type="text" name="kode_pos" class="form-control" value="{{ old('kode_pos') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>No. HP</label><input type="text" name="no_hp_siswa" class="form-control" value="{{ old('no_hp_siswa') }}"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Email Siswa</label><input type="email" name="email_siswa" class="form-control" value="{{ old('email_siswa') }}"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Tinggi (cm)</label><input type="number" name="tinggi_badan" class="form-control" value="{{ old('tinggi_badan') }}"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Berat (kg)</label><input type="number" name="berat_badan" class="form-control" value="{{ old('berat_badan') }}"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>Bahasa Sehari-hari</label><input type="text" name="bahasa_sehari_hari" class="form-control" value="{{ old('bahasa_sehari_hari') }}"></div></div>
                            </div>
                        </div>

                        <!-- Step 2: Data Keluarga -->
                        <div class="step d-none" data-step="2">
                            <h5 class="text-primary">a. Ayah</h5>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Nama Ayah</label><input type="text" name="nama_ayah" class="form-control" value="{{ old('nama_ayah') }}"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>NIK Ayah</label><input type="text" name="nik_ayah" class="form-control" value="{{ old('nik_ayah') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Tempat Lahir</label><input type="text" name="ayah_tempat_lahir" class="form-control" value="{{ old('ayah_tempat_lahir') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Tanggal Lahir</label><input type="date" name="ayah_tanggal_lahir" class="form-control" value="{{ old('ayah_tanggal_lahir') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Pekerjaan</label><input type="text" name="pekerjaan_ayah" class="form-control" value="{{ old('pekerjaan_ayah') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Pendidikan</label><input type="text" name="ayah_pendidikan" class="form-control" value="{{ old('ayah_pendidikan') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Penghasilan/bulan</label><input type="text" name="ayah_penghasilan_per_bulan" class="form-control" value="{{ old('ayah_penghasilan_per_bulan') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>No. HP</label><input type="text" name="ayah_no_hp" class="form-control" value="{{ old('ayah_no_hp') }}"></div></div>
                            </div>
                            <hr>
                            <h5 class="text-primary">b. Ibu</h5>
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Nama Ibu</label><input type="text" name="nama_ibu" class="form-control" value="{{ old('nama_ibu') }}"></div></div>
                                <div class="col-md-6"><div class="form-group"><label>NIK Ibu</label><input type="text" name="nik_ibu" class="form-control" value="{{ old('nik_ibu') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Tempat Lahir</label><input type="text" name="ibu_tempat_lahir" class="form-control" value="{{ old('ibu_tempat_lahir') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Tanggal Lahir</label><input type="date" name="ibu_tanggal_lahir" class="form-control" value="{{ old('ibu_tanggal_lahir') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Pekerjaan</label><input type="text" name="pekerjaan_ibu" class="form-control" value="{{ old('pekerjaan_ibu') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Pendidikan</label><input type="text" name="ibu_pendidikan" class="form-control" value="{{ old('ibu_pendidikan') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Penghasilan/bulan</label><input type="text" name="ibu_penghasilan_per_bulan" class="form-control" value="{{ old('ibu_penghasilan_per_bulan') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>No. HP</label><input type="text" name="ibu_no_hp" class="form-control" value="{{ old('ibu_no_hp') }}"></div></div>
                            </div>
                            <hr>
                            <h5 class="text-primary">c. Wali (opsional)</h5>
                            <div class="row">
                                <div class="col-md-4"><div class="form-group"><label>Nama Wali</label><input type="text" name="nama_wali" class="form-control" value="{{ old('nama_wali') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Hubungan</label><input type="text" name="hubungan_wali" class="form-control" value="{{ old('hubungan_wali') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Pekerjaan</label><input type="text" name="wali_pekerjaan" class="form-control" value="{{ old('wali_pekerjaan') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Pendidikan</label><input type="text" name="wali_pendidikan" class="form-control" value="{{ old('wali_pendidikan') }}"></div></div>
                                <div class="col-md-8"><div class="form-group"><label>Alamat Wali</label><input type="text" name="alamat_wali" class="form-control" value="{{ old('alamat_wali') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>No. HP Wali</label><input type="text" name="no_hp_wali" class="form-control" value="{{ old('no_hp_wali') }}"></div></div>
                            </div>
                        </div>

                        <!-- Step 3: Data Akademik -->
                        <div class="step d-none" data-step="3">
                            <div class="row">
                                <div class="col-md-3"><div class="form-group"><label>Tahun Masuk</label><input type="number" name="tahun_masuk" class="form-control" value="{{ old('tahun_masuk') }}"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Tingkat/Kelas</label><input type="text" name="tingkat_kelas" class="form-control" value="{{ old('tingkat_kelas') }}"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Jurusan</label><input type="text" name="jurusan" class="form-control" value="{{ old('jurusan') }}"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Status Siswa</label><input type="text" name="status_siswa" class="form-control" value="{{ old('status_siswa') }}" placeholder="aktif/pindahan/lulus/keluar"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Nomor Ijazah</label><input type="text" name="nomor_ijazah" class="form-control" value="{{ old('nomor_ijazah') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Tanggal Lulus</label><input type="date" name="tanggal_lulus" class="form-control" value="{{ old('tanggal_lulus') }}"></div></div>
                                <div class="col-md-2"><div class="form-group"><label>Kelas Paralel</label><input type="text" name="kelas_paralel" class="form-control" value="{{ old('kelas_paralel') }}"></div></div>
                                <div class="col-md-2"><div class="form-group"><label>Wali Kelas</label><input type="text" name="wali_kelas" class="form-control" value="{{ old('wali_kelas') }}"></div></div>
                            </div>
                        </div>

                        <!-- Step 4: Data Sekolah Sebelumnya -->
                        <div class="step d-none" data-step="4">
                            <div class="row">
                                <div class="col-md-6"><div class="form-group"><label>Nama Sekolah Asal</label><input type="text" name="sekolah_asal" class="form-control" value="{{ old('sekolah_asal') }}"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>Jenjang Sebelumnya</label><input type="text" name="jenjang_sebelumnya" class="form-control" value="{{ old('jenjang_sebelumnya') }}" placeholder="SD/SMP/SMA/SMK"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>No. Peserta Ujian</label><input type="text" name="nomor_peserta_ujian_sebelumnya" class="form-control" value="{{ old('nomor_peserta_ujian_sebelumnya') }}"></div></div>
                                <div class="col-md-3"><div class="form-group"><label>NPSN Sekolah Asal</label><input type="text" name="npsn_sekolah_asal" class="form-control" value="{{ old('npsn_sekolah_asal') }}"></div></div>
                                <div class="col-md-9"><div class="form-group"><label>Alamat Sekolah Asal</label><input type="text" name="alamat_sekolah_asal" class="form-control" value="{{ old('alamat_sekolah_asal') }}"></div></div>
                            </div>
                        </div>

                        <!-- Step 5: Kondisi Khusus (Opsional) -->
                        <div class="step d-none" data-step="5">
                            <div class="row">
                                <div class="col-md-4"><div class="form-group"><label>Disabilitas</label><input type="text" name="disabilitas" class="form-control" value="{{ old('disabilitas') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Kebutuhan Khusus</label><textarea name="kebutuhan_khusus" rows="3" class="form-control">{{ old('kebutuhan_khusus') }}</textarea></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Prestasi</label><textarea name="prestasi" rows="3" class="form-control">{{ old('prestasi') }}</textarea></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Riwayat Penyakit</label><textarea name="riwayat_penyakit" rows="3" class="form-control">{{ old('riwayat_penyakit') }}</textarea></div></div>
                                <div class="col-md-4"><div class="form-group"><label>No. Kartu Program Pemerintah</label><input type="text" name="nomor_kartu_program_pemerintah" class="form-control" value="{{ old('nomor_kartu_program_pemerintah') }}"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Status Tempat Tinggal</label><input type="text" name="status_tempat_tinggal" class="form-control" value="{{ old('status_tempat_tinggal') }}" placeholder="milik/kontrak/asrama"></div></div>
                                <div class="col-md-4"><div class="form-group"><label>Transportasi ke Sekolah</label><input type="text" name="transportasi" class="form-control" value="{{ old('transportasi') }}" placeholder="jalan kaki/sepeda/motor/bus/antar jemput"></div></div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <button type="button" class="btn btn-secondary" id="btnPrev"><i class="fas fa-arrow-left"></i> Sebelumnya</button>
                        <div>
                            <button type="button" class="btn btn-primary" id="btnNext">Berikutnya <i class="fas fa-arrow-right"></i></button>
                            <button type="submit" class="btn btn-success d-none" id="btnSubmit"><i class="fas fa-save"></i> Simpan</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
</div>
@endsection

@push('js')
<script>
    (function(){
        let current = 1;
        const total = 5;
        const showStep = (n) => {
            document.querySelectorAll('.step').forEach(el => el.classList.add('d-none'));
            const active = document.querySelector(`.step[data-step="${n}"]`);
            if (active) active.classList.remove('d-none');
            document.querySelectorAll('#stepper .nav-link').forEach(a => a.classList.remove('active'));
            const tab = document.querySelector(`#stepper .nav-link[data-step="${n}"]`);
            if (tab) tab.classList.add('active');
            document.getElementById('btnPrev').disabled = (n === 1);
            document.getElementById('btnNext').classList.toggle('d-none', n === total);
            document.getElementById('btnSubmit').classList.toggle('d-none', n !== total);
        };
        document.getElementById('btnPrev').addEventListener('click', function(){ if (current>1) { current--; showStep(current); }});
        document.getElementById('btnNext').addEventListener('click', function(){ if (current<total) { current++; showStep(current); }});
        document.querySelectorAll('#stepper .nav-link').forEach(a => a.addEventListener('click', function(e){ e.preventDefault(); current = parseInt(this.dataset.step); showStep(current); }));
        showStep(current);
    })();
</script>
@endpush

