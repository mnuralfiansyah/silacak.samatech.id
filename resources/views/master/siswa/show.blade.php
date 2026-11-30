@extends('layouts.app')

@section('title', 'Detail Siswa')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-user text-primary"></i> Detail Siswa</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('siswas.index') }}">Siswa</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card card-primary card-outline">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title">Informasi Siswa</h3>
                            <div>
                                @can('edit.siswas')
                                <a href="{{ route('siswas.edit', $siswa->id) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                                @endcan
                                <a href="{{ route('siswas.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <h5 class="mb-2 text-primary">Identitas Pribadi</h5>
                            <div class="row">
                                <div class="col-md-6"><b>NIS</b><div>{{ $siswa->nis ?? '-' }}</div></div>
                                <div class="col-md-6"><b>NISN</b><div>{{ $siswa->nisn ?? '-' }}</div></div>
                                <div class="col-md-6"><b>Nama Lengkap</b><div>{{ $siswa->nama_lengkap ?? $siswa->nama }}</div></div>
                                <div class="col-md-6"><b>Nama Panggilan</b><div>{{ $siswa->nama_panggilan ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Jenis Kelamin</b><div>{{ $siswa->jenis_kelamin ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Agama</b><div>{{ $siswa->agama ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Gol. Darah</b><div>{{ $siswa->golongan_darah ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Tempat Lahir</b><div>{{ $siswa->tempat_lahir ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Tanggal Lahir</b><div>{{ optional($siswa->tanggal_lahir)->format('d-m-Y') ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Kewarganegaraan</b><div>{{ $siswa->kewarganegaraan ?? '-' }}</div></div>
                                <div class="col-md-12"><b>Alamat</b><div>{{ trim(($siswa->alamat_jalan ? $siswa->alamat_jalan.', ' : '').($siswa->kelurahan ? 'Kel. '.$siswa->kelurahan.', ' : '').($siswa->kecamatan ? 'Kec. '.$siswa->kecamatan.', ' : '').($siswa->kota ? $siswa->kota.', ' : '').($siswa->provinsi ? $siswa->provinsi.' ' : '').($siswa->kode_pos ?? '')) ?: '-' }}</div></div>
                                <div class="col-md-6"><b>No. HP</b><div>{{ $siswa->no_hp_siswa ?? '-' }}</div></div>
                                <div class="col-md-6"><b>Email</b><div>{{ $siswa->email_siswa ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Tinggi</b><div>{{ $siswa->tinggi_badan ? $siswa->tinggi_badan.' cm' : '-' }}</div></div>
                                <div class="col-md-4"><b>Berat</b><div>{{ $siswa->berat_badan ? $siswa->berat_badan.' kg' : '-' }}</div></div>
                                <div class="col-md-4"><b>Bahasa</b><div>{{ $siswa->bahasa_sehari_hari ?? '-' }}</div></div>
                            </div>

                            <hr>
                            <h5 class="mb-2 text-primary">Data Keluarga</h5>
                            <div class="row">
                                <div class="col-md-6"><b>Nama Ayah</b><div>{{ $siswa->nama_ayah ?? '-' }}</div></div>
                                <div class="col-md-6"><b>NIK Ayah</b><div>{{ $siswa->nik_ayah ?? '-' }}</div></div>
                                <div class="col-md-4"><b>TTL Ayah</b><div>{{ ($siswa->ayah_tempat_lahir ? $siswa->ayah_tempat_lahir.', ' : '').(optional($siswa->ayah_tanggal_lahir)->format('d-m-Y') ?? '') }}</div></div>
                                <div class="col-md-4"><b>Pekerjaan Ayah</b><div>{{ $siswa->pekerjaan_ayah ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Pendidikan Ayah</b><div>{{ $siswa->ayah_pendidikan ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Penghasilan/bulan</b><div>{{ $siswa->ayah_penghasilan_per_bulan ?? '-' }}</div></div>
                                <div class="col-md-4"><b>HP Ayah</b><div>{{ $siswa->ayah_no_hp ?? '-' }}</div></div>

                                <div class="col-md-6"><b>Nama Ibu</b><div>{{ $siswa->nama_ibu ?? '-' }}</div></div>
                                <div class="col-md-6"><b>NIK Ibu</b><div>{{ $siswa->nik_ibu ?? '-' }}</div></div>
                                <div class="col-md-4"><b>TTL Ibu</b><div>{{ ($siswa->ibu_tempat_lahir ? $siswa->ibu_tempat_lahir.', ' : '').(optional($siswa->ibu_tanggal_lahir)->format('d-m-Y') ?? '') }}</div></div>
                                <div class="col-md-4"><b>Pekerjaan Ibu</b><div>{{ $siswa->pekerjaan_ibu ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Pendidikan Ibu</b><div>{{ $siswa->ibu_pendidikan ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Penghasilan/bulan</b><div>{{ $siswa->ibu_penghasilan_per_bulan ?? '-' }}</div></div>
                                <div class="col-md-4"><b>HP Ibu</b><div>{{ $siswa->ibu_no_hp ?? '-' }}</div></div>

                                <div class="col-md-4"><b>Nama Wali</b><div>{{ $siswa->nama_wali ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Hubungan Wali</b><div>{{ $siswa->hubungan_wali ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Pekerjaan Wali</b><div>{{ $siswa->wali_pekerjaan ?? '-' }}</div></div>
                            </div>

                            <hr>
                            <h5 class="mb-2 text-primary">Data Akademik</h5>
                            <div class="row">
                                <div class="col-md-3"><b>Tahun Masuk</b><div>{{ $siswa->tahun_masuk ?? '-' }}</div></div>
                                <div class="col-md-3"><b>Tingkat/Kelas</b><div>{{ $siswa->tingkat_kelas ?? '-' }}</div></div>
                                <div class="col-md-3"><b>Jurusan</b><div>{{ $siswa->jurusan ?? '-' }}</div></div>
                                <div class="col-md-3"><b>Status</b><div>{{ $siswa->status_siswa ?? '-' }}</div></div>
                                <div class="col-md-6"><b>Nomor Ijazah</b><div>{{ $siswa->nomor_ijazah ?? '-' }}</div></div>
                                <div class="col-md-6"><b>Tanggal Lulus</b><div>{{ optional($siswa->tanggal_lulus)->format('d-m-Y') ?? '-' }}</div></div>
                                <div class="col-md-3"><b>Kelas Paralel</b><div>{{ $siswa->kelas_paralel ?? '-' }}</div></div>
                                <div class="col-md-5"><b>Wali Kelas</b><div>{{ $siswa->wali_kelas ?? '-' }}</div></div>
                            </div>

                            <hr>
                            <h5 class="mb-2 text-primary">Sekolah Sebelumnya</h5>
                            <div class="row">
                                <div class="col-md-6"><b>Sekolah Asal</b><div>{{ $siswa->sekolah_asal ?? '-' }}</div></div>
                                <div class="col-md-3"><b>Jenjang</b><div>{{ $siswa->jenjang_sebelumnya ?? '-' }}</div></div>
                                <div class="col-md-3"><b>No. Peserta Ujian</b><div>{{ $siswa->nomor_peserta_ujian_sebelumnya ?? '-' }}</div></div>
                                <div class="col-md-4"><b>NPSN</b><div>{{ $siswa->npsn_sekolah_asal ?? '-' }}</div></div>
                                <div class="col-md-8"><b>Alamat Sekolah Asal</b><div>{{ $siswa->alamat_sekolah_asal ?? '-' }}</div></div>
                            </div>

                            <hr>
                            <h5 class="mb-2 text-primary">Kondisi Khusus</h5>
                            <div class="row">
                                <div class="col-md-4"><b>Disabilitas</b><div>{{ $siswa->disabilitas ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Kebutuhan Khusus</b><div>{{ $siswa->kebutuhan_khusus ?? '-' }}</div></div>
                                <div class="col-md-4"><b>Prestasi</b><div>{{ $siswa->prestasi ?? '-' }}</div></div>
                                <div class="col-md-6"><b>Riwayat Penyakit</b><div>{{ $siswa->riwayat_penyakit ?? '-' }}</div></div>
                                <div class="col-md-6"><b>No. Kartu Program Pemerintah</b><div>{{ $siswa->nomor_kartu_program_pemerintah ?? '-' }}</div></div>
                                <div class="col-md-6"><b>Status Tempat Tinggal</b><div>{{ $siswa->status_tempat_tinggal ?? '-' }}</div></div>
                                <div class="col-md-6"><b>Transportasi</b><div>{{ $siswa->transportasi ?? '-' }}</div></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card card-info card-outline">
                        <div class="card-header"><h3 class="card-title">Aksi</h3></div>
                        <div class="card-body">
                            @can('edit.siswas')
                            <a href="{{ route('siswas.edit', $siswa->id) }}" class="btn btn-warning btn-block mb-2"><i class="fas fa-edit"></i> Edit</a>
                            @endcan
                            <a href="{{ route('siswas.index') }}" class="btn btn-secondary btn-block"><i class="fas fa-arrow-left"></i> Kembali</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

