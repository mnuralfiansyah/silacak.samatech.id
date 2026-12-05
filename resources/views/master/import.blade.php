{{--
    Halaman import bersama semua master data.
    $import: App\Imports\Master\ImportMaster, $rute: awalan nama rute (mis. "vendors"), $hasil: hasil import terakhir atau null.
--}}
@extends('layouts.app')

@section('title', 'Import ' . $import->nama())

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-file-upload text-warning"></i> Import {{ $import->nama() }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route($rute . '.index') }}">{{ $import->nama() }}</a></li>
                        <li class="breadcrumb-item active">Import</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">

            @foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $flash => $warna)
                @if (session($flash))
                    <div class="alert alert-{{ $warna }}">{{ session($flash) }}</div>
                @endif
            @endforeach

            @if ($hasil)
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-clipboard-check"></i> Hasil Import</h3>
                        <div class="card-tools">
                            <a href="{{ route($rute . '.index') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-list"></i> Lihat Data {{ $import->nama() }}
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @php
                            $adaAkun = count($hasil['akun_dibuat']) || count($hasil['akun_dilewati']);
                            $kotak = [
                                ['Data baru', count($hasil['dibuat']), 'bg-success', 'fa-plus'],
                                ['Diperbarui', count($hasil['diperbarui']), 'bg-info', 'fa-sync'],
                                ['Tidak berubah', $hasil['tidak_berubah'], 'bg-secondary', 'fa-equals'],
                                ['Baris gagal', count($hasil['gagal']), count($hasil['gagal']) ? 'bg-danger' : 'bg-secondary', 'fa-times'],
                            ];
                            if ($adaAkun) {
                                $kotak[] = ['Akun dibuat', count($hasil['akun_dibuat']), 'bg-primary', 'fa-user-plus'];
                                $kotak[] = ['Akun dilewati', count($hasil['akun_dilewati']), count($hasil['akun_dilewati']) ? 'bg-warning' : 'bg-secondary', 'fa-user-slash'];
                            }
                        @endphp
                        <div class="row">
                            @foreach ($kotak as [$label, $jumlah, $warna, $ikon])
                                <div class="col-lg-2 col-md-4 col-6">
                                    <div class="info-box mb-3">
                                        <span class="info-box-icon {{ $warna }}"><i class="fas {{ $ikon }}"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">{{ $label }}</span>
                                            <span class="info-box-number">{{ $jumlah }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if (count($hasil['gagal']))
                            <h5 class="text-danger mt-2"><i class="fas fa-times-circle"></i> Baris gagal (tidak disimpan)</h5>
                            <p class="text-muted mb-2">Perbaiki baris ini di file, lalu import ulang. Data yang sudah masuk tidak akan dobel.</p>
                            <div class="table-responsive mb-4">
                                <table class="table table-sm table-bordered">
                                    <thead class="thead-light"><tr><th style="width:80px">Baris</th><th>Data</th><th>Alasan</th></tr></thead>
                                    <tbody>
                                        @foreach ($hasil['gagal'] as [$baris, $nama, $pesan])
                                            <tr><td>{{ $baris }}</td><td>{{ $nama }}</td><td>{{ $pesan }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if (count($hasil['peringatan']))
                            <h5 class="text-warning mt-2"><i class="fas fa-exclamation-triangle"></i> Peringatan (data tetap disimpan)</h5>
                            <div class="table-responsive mb-4">
                                <table class="table table-sm table-bordered">
                                    <thead class="thead-light"><tr><th style="width:80px">Baris</th><th>Data</th><th>Keterangan</th></tr></thead>
                                    <tbody>
                                        @foreach ($hasil['peringatan'] as [$baris, $nama, $pesan])
                                            <tr><td>{{ $baris }}</td><td>{{ $nama }}</td><td>{{ $pesan }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if (count($hasil['akun_dilewati']))
                            <h5 class="text-warning mt-2"><i class="fas fa-user-slash"></i> Data baru tanpa akun login</h5>
                            <p class="text-muted mb-2">Data ini sudah tersimpan tetapi belum bisa login. Buatkan akunnya lewat menu User dengan nomor lain.</p>
                            <div class="table-responsive mb-4">
                                <table class="table table-sm table-bordered">
                                    <thead class="thead-light"><tr><th style="width:80px">Baris</th><th>Data</th><th>Nomor</th><th>Alasan</th></tr></thead>
                                    <tbody>
                                        @foreach ($hasil['akun_dilewati'] as [$baris, $nama, $username, $alasan])
                                            <tr><td>{{ $baris }}</td><td>{{ $nama }}</td><td>{{ $username }}</td><td>{{ $alasan }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if (count($hasil['akun_dibuat']))
                            <details class="mb-3">
                                <summary class="h6 text-primary"><i class="fas fa-user-plus"></i> Akun login yang dibuat ({{ count($hasil['akun_dibuat']) }})</summary>
                                <div class="table-responsive mt-2">
                                    <table class="table table-sm table-bordered">
                                        <thead class="thead-light"><tr><th style="width:80px">Baris</th><th>Data</th><th>Username</th><th>Password</th></tr></thead>
                                        <tbody>
                                            @foreach ($hasil['akun_dibuat'] as [$baris, $nama, $username, $password])
                                                <tr><td>{{ $baris }}</td><td>{{ $nama }}</td><td>{{ $username }}</td><td>{{ $password }}</td></tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif

                        @foreach (['dibuat' => 'Data baru', 'diperbarui' => 'Data diperbarui'] as $jenis => $judul)
                            @if (count($hasil[$jenis]))
                                <details class="mb-3">
                                    <summary class="h6">{{ $judul }} ({{ count($hasil[$jenis]) }})</summary>
                                    <ul class="mt-2 mb-0">
                                        @foreach ($hasil[$jenis] as [$baris, $nama])
                                            <li>Baris {{ $baris }}: {{ $nama }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card card-warning card-outline">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Import {{ $import->nama() }} dari Excel</h3>
                    <a href="{{ route($rute . '.template') }}" class="btn btn-success btn-sm ml-auto">
                        <i class="fas fa-file-download"></i> Download Template
                    </a>
                </div>
                <div class="card-body">
                    <ol class="pl-3 mb-3">
                        <li><strong>Download template</strong>, lalu isi di sheet <em>Data {{ $import->nama() }}</em> mulai baris 2. Sheet <em>Petunjuk</em> berisi keterangan tiap kolom.</li>
                        <li>Judul kolom <span class="badge" style="background:#FFE699">kuning</span> wajib diisi, <span class="badge" style="background:#DDEBF7">biru</span> boleh dikosongkan.</li>
                        <li>Unggah file yang sudah diisi di bawah ini.</li>
                    </ol>
                    <ul class="mb-3 text-muted">
                        <li>Kolom dikenali dari judulnya, jadi urutannya bebas dan kolom yang tidak dikenal diabaikan.</li>
                        <li>Data yang sudah ada diperbarui; sel kosong tidak menghapus data yang sudah tersimpan.</li>
                        <li>Baris yang datanya salah dilewati dan dilaporkan; baris lain tetap disimpan.</li>
                        @foreach ($import->catatan() as $catatan)
                            <li>{{ $catatan }}</li>
                        @endforeach
                    </ul>

                    <form action="{{ route($rute . '.import.submit') }}" method="POST" enctype="multipart/form-data" id="formImport">
                        @csrf
                        <div class="form-group">
                            <label>Pilih File Excel (.xlsx/.xls/.csv, maks. 5 MB)</label>
                            <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx,.xls,.csv" required>
                            @error('file')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                        <button type="submit" class="btn btn-warning" id="btnImport"><i class="fas fa-file-upload"></i> Import</button>
                        <a href="{{ route($rute . '.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                    </form>

                    <h6 class="mt-4">Kolom di template</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-light">
                                <tr><th>Judul kolom</th><th>Wajib</th><th>Keterangan</th><th>Contoh</th><th>Judul lain yang juga dikenali</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($import->kolom() as $k)
                                    <tr>
                                        <td><strong>{{ $k['judul'] }}</strong></td>
                                        <td>{!! ! empty($k['wajib']) ? '<span class="badge badge-warning">Wajib</span>' : '<span class="text-muted">-</span>' !!}</td>
                                        <td>{{ $k['keterangan'] ?? '' }}</td>
                                        <td><code>{{ $k['contoh'] ?? '' }}</code></td>
                                        <td class="text-muted">{{ implode(', ', $k['alias'] ?? []) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('js')
<script>
    document.getElementById('formImport').addEventListener('submit', function () {
        const btn = document.getElementById('btnImport');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengimport...';
    });
</script>
@endpush
