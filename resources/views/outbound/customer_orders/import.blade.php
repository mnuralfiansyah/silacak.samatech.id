{{--
    Import Order Sekolah dari Excel: unggah -> pratinjau -> simpan.
    $sesi: file yang sedang dipratinjau (atau null), $hasil: hasil ImportOrderSekolah::periksa() (atau null), $proyek: proyek aktif.
--}}
@extends('layouts.app')

@section('title', 'Import Order Sekolah')

@php
    $maksTampil = 500;
    $bisaSimpan = $hasil && ! $hasil['kesalahan'] && $hasil['order'];
@endphp

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-file-upload text-warning"></i> Import Order Sekolah</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('customer_orders.index') }}">Order Sekolah</a></li>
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

            {{-- ============================================================ Unggah --}}
            <div class="card card-warning card-outline">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">
                        {{ $sesi ? 'Ganti File' : 'Unggah File Order' }}
                        @if ($proyek)
                            <span class="badge badge-info ml-2">Proyek: {{ $proyek->kode }}</span>
                        @endif
                    </h3>
                    <div class="btn-group ml-auto">
                        <button type="button" class="btn btn-success btn-sm dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-file-download"></i> Download Template
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="{{ route('customer_orders.import.template') }}">
                                <i class="fas fa-user-graduate text-info"></i> Per siswa (dengan data siswa &amp; ukuran)
                            </a>
                            <a class="dropdown-item" href="{{ route('customer_orders.import.template', ['format' => 'sekolah']) }}">
                                <i class="fas fa-school text-success"></i> Per sekolah (tanpa data siswa)
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @unless ($sesi)
                        <ol class="pl-3 mb-3">
                            <li><strong>Download template</strong>, pilih salah satu format. Kolomnya dibuat dari barang dan sekolah proyek ini, jadi download ulang bila master barang atau sekolah berubah.
                                <ul class="mb-1">
                                    <li><strong>Per siswa</strong> (sheet <em>Data Siswa</em>): satu baris per siswa (Nama Sekolah, Nama Siswa, L/P, ukuran baju/celana/rok/sepatu, jumlah tas &amp; alat tulis).
                                        Order tiap sekolah dihitung dari siswanya, dan daftar siswa ikut tersimpan.</li>
                                    <li><strong>Per sekolah</strong> (sheet <em>Order Sekolah</em>): satu baris per sekolah (Nama Sekolah, Siswa L, Siswa P, lalu qty Baju 7, Celana 4, ..., Tas, ATK).
                                        Untuk order tanpa daftar siswa.</li>
                                </ul>
                                Formatnya dikenali otomatis saat diunggah. Contoh dan aturan lengkap ada di sheet <em>Petunjuk</em>.</li>
                            <li>Unggah file di bawah ini. Sistem menampilkan <strong>pratinjau</strong> dulu; belum ada data yang tersimpan.</li>
                            <li>Bila pratinjau bebas kesalahan, tekan <strong>Simpan</strong>. Semua order disimpan sekaligus; bila ada yang gagal, <strong>semuanya dibatalkan</strong>.</li>
                        </ol>
                    @endunless

                    <form action="{{ route('customer_orders.import.pratinjau') }}" method="POST" enctype="multipart/form-data" id="formPratinjau">
                        @csrf
                        <div class="form-group mb-2">
                            <label>Pilih File Excel (.xlsx/.xls/.csv, maks. 5 MB)</label>
                            <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx,.xls,.csv" required>
                            @error('file')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                        <button type="submit" class="btn btn-warning" id="btnPratinjau"><i class="fas fa-search"></i> Periksa &amp; Tampilkan Pratinjau</button>
                        <a href="{{ route('customer_orders.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                    </form>
                </div>
            </div>

            {{-- ============================================================ Pratinjau --}}
            @if ($sesi && $hasil)
                @php
                    $j = $hasil['jumlah'];
                    $perSekolah = ($hasil['format'] ?? 'siswa') === 'sekolah';
                @endphp
                <div class="card {{ $bisaSimpan ? 'card-success' : 'card-danger' }} card-outline">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-eye"></i> Pratinjau: <strong>{{ $sesi['nama_file'] }}</strong>
                            <small class="text-muted ml-2">diunggah {{ $sesi['diunggah'] }}</small>
                            <span class="badge {{ $perSekolah ? 'badge-success' : 'badge-info' }} ml-2">Format {{ $perSekolah ? 'per sekolah (tanpa data siswa)' : 'per siswa' }}</span>
                        </h3>
                    </div>
                    <div class="card-body">
                        @php
                            $kotak = [
                                ['Order akan dibuat', $j['order'], 'bg-success', 'fa-file-invoice'],
                                $perSekolah
                                    ? ['Jumlah siswa', collect($hasil['order'])->sum(fn ($o) => $o['jumlah_siswa'] ?? $o['jumlah_pria'] + $o['jumlah_wanita']), 'bg-info', 'fa-user-graduate']
                                    : ['Data siswa', $j['siswa'], 'bg-info', 'fa-user-graduate'],
                                ['Total qty', number_format($j['qty'], 0, ',', '.'), 'bg-primary', 'fa-boxes'],
                                ['Kesalahan', $j['kesalahan'], $j['kesalahan'] ? 'bg-danger' : 'bg-secondary', 'fa-times'],
                                ['Peringatan', $j['peringatan'], $j['peringatan'] ? 'bg-warning' : 'bg-secondary', 'fa-exclamation-triangle'],
                                ['Baris dilewati', $j['dilewati'], 'bg-secondary', 'fa-forward'],
                            ];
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

                        @if ($hasil['kesalahan'])
                            <div class="alert alert-danger">
                                <i class="fas fa-ban"></i> <strong>File belum bisa disimpan.</strong>
                                Ada {{ count($hasil['kesalahan']) }} kesalahan. Import ini semua-atau-tidak-sama-sekali: perbaiki semua kesalahan di file,
                                lalu unggah ulang. Tidak ada data yang tersimpan.
                            </div>
                        @elseif (! $hasil['order'])
                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle"></i> Tidak ada order yang bisa dibuat dari file ini (semua baris kosong atau dilewati).
                            </div>
                        @else
                            <div class="alert alert-success mb-3">
                                <i class="fas fa-check-circle"></i> File siap disimpan: {{ $j['order'] }} order sekolah
                                @if ($j['siswa']) dengan {{ $j['siswa'] }} data siswa @endif.
                                @if ($j['peringatan']) Baca dulu {{ $j['peringatan'] }} peringatan di bawah; peringatan tidak menghalangi penyimpanan. @endif
                            </div>
                        @endif

                        @foreach ([
                            'kesalahan' => ['Kesalahan (wajib diperbaiki)', 'text-danger', 'fa-times-circle', true],
                            'peringatan' => ['Peringatan (tidak menghalangi simpan, tetapi periksa datanya)', 'text-warning', 'fa-exclamation-triangle', count($hasil['peringatan']) <= 30],
                            'dilewati' => ['Baris dilewati (tidak dibuat order)', 'text-secondary', 'fa-forward', false],
                        ] as $jenis => [$judul, $warnaJudul, $ikon, $terbuka])
                            @if (count($hasil[$jenis]))
                                <details class="mb-3" @if ($terbuka) open @endif>
                                    <summary class="h6 {{ $warnaJudul }}"><i class="fas {{ $ikon }}"></i> {{ $judul }} ({{ count($hasil[$jenis]) }})</summary>
                                    <div class="table-responsive mt-2" style="max-height: 420px; overflow-y: auto;">
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead class="thead-light"><tr><th style="width:70px">Baris</th><th style="width:30%">Siswa / Sekolah</th><th>Keterangan</th></tr></thead>
                                            <tbody>
                                                @foreach (array_slice($hasil[$jenis], 0, $maksTampil) as $c)
                                                    <tr><td>{{ $c['baris'] ?? '-' }}</td><td>{{ $c['data'] }}</td><td>{{ $c['pesan'] }}</td></tr>
                                                @endforeach
                                                @if (count($hasil[$jenis]) > $maksTampil)
                                                    <tr><td colspan="3" class="text-muted">... dan {{ count($hasil[$jenis]) - $maksTampil }} lainnya.</td></tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>
                                </details>
                            @endif
                        @endforeach

                        @if ($hasil['order'])
                            <h5 class="mt-4"><i class="fas fa-boxes"></i> Total per barang</h5>
                            <div class="table-responsive mb-4" style="max-height: 420px; overflow-y: auto;">
                                <table class="table table-sm table-bordered table-striped mb-0">
                                    <thead class="thead-light"><tr><th>Kategori</th><th>Kode</th><th>Nama Barang</th><th>Satuan</th><th class="text-right">Total Qty</th></tr></thead>
                                    <tbody>
                                        @foreach ($hasil['barang'] as $b)
                                            <tr><td>{{ $b['kategori'] ?? '-' }}</td><td>{{ $b['kode'] }}</td><td>{{ $b['nama'] }}</td><td>{{ $b['satuan'] }}</td>
                                                <td class="text-right">{{ number_format($b['total'], 0, ',', '.') }}</td></tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot><tr class="font-weight-bold"><td colspan="4" class="text-right">Total</td><td class="text-right">{{ number_format($j['qty'], 0, ',', '.') }}</td></tr></tfoot>
                                </table>
                            </div>

                            <h5><i class="fas fa-school"></i> Order yang akan dibuat ({{ count($hasil['order']) }})</h5>
                            <p class="text-muted mb-2">Klik baris untuk melihat rincian barang dan siswanya. Nomor order dibuat otomatis dan tanggalnya hari ini saat disimpan.</p>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="thead-light">
                                        <tr><th style="width:80px">Baris awal</th><th>Sekolah</th>
                                            <th class="text-right">L</th><th class="text-right">P</th><th class="text-right">Siswa</th><th class="text-right">Jenis Barang</th><th class="text-right">Total Qty</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($hasil['order'] as $i => $o)
                                            <tr class="baris-order" data-target="#rinci-{{ $i }}" style="cursor:pointer">
                                                <td>{{ $o['baris'] }}</td>
                                                <td><i class="fas fa-caret-right text-muted mr-1"></i>{{ $o['nama_sekolah'] }}</td>
                                                <td class="text-right">{{ $o['jumlah_pria'] }}</td>
                                                <td class="text-right">{{ $o['jumlah_wanita'] }}</td>
                                                <td class="text-right">{{ $perSekolah ? '-' : count($o['siswa']) }}</td>
                                                <td class="text-right">{{ count($o['barang']) }}</td>
                                                <td class="text-right">{{ number_format($o['total_qty'], 0, ',', '.') }}</td>
                                            </tr>
                                            <tr id="rinci-{{ $i }}" class="d-none bg-light">
                                                <td></td>
                                                <td colspan="6">
                                                    <div class="row">
                                                        <div class="col-md-4">
                                                            <table class="table table-sm table-bordered bg-white mb-2">
                                                                <thead><tr><th>Barang</th><th class="text-right">Qty</th></tr></thead>
                                                                <tbody>
                                                                    @foreach ($o['barang'] as $barangId => $qty)
                                                                        <tr><td>{{ $hasil['barang'][$barangId]['nama'] ?? '#' . $barangId }}</td><td class="text-right">{{ $qty }}</td></tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                        <div class="col-md-8">
                                                            @if ($perSekolah)
                                                                <p class="text-muted mb-0"><i class="fas fa-info-circle"></i> Format per sekolah: order ini tanpa Data Siswa
                                                                    (L {{ $o['jumlah_pria'] }}, P {{ $o['jumlah_wanita'] }}, jumlah siswa {{ $o['jumlah_siswa'] ?? $o['jumlah_pria'] + $o['jumlah_wanita'] }}).</p>
                                                            @else
                                                            <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                                                                <table class="table table-sm table-bordered bg-white mb-2">
                                                                    <thead><tr><th>Baris</th><th>Nama</th><th>L/P</th>
                                                                        @foreach ($hasil['jenis_ukuran'] as $judulUkuran)<th>{{ $judulUkuran }}</th>@endforeach
                                                                        <th>Barang lain</th></tr></thead>
                                                                    <tbody>
                                                                        @foreach ($o['siswa'] as $s)
                                                                            <tr><td>{{ $s['baris'] }}</td><td>{{ $s['nama'] }}</td><td>{{ $s['jenis_kelamin'] }}</td>
                                                                                @foreach (array_keys($hasil['jenis_ukuran']) as $jenisUkuran)<td>{{ $s['ukuran'][$jenisUkuran] ?? '-' }}</td>@endforeach
                                                                                <td class="small">{{ collect($s['qty'])->map(fn ($n, $id) => ($hasil['barang'][$id]['nama'] ?? '#' . $id) . ($n > 1 ? ' x' . $n : ''))->implode(', ') ?: '-' }}</td></tr>
                                                                        @endforeach
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <div class="card-footer d-flex flex-wrap align-items-center">
                        <form action="{{ route('customer_orders.import.simpan') }}" method="POST" id="formSimpan" class="mr-2 mb-1"
                              data-jumlah="{{ $j['order'] }}" data-peringatan="{{ $j['peringatan'] }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $sesi['token'] }}">
                            <input type="hidden" name="sidik" value="{{ $hasil['sidik'] }}">
                            <button type="submit" class="btn btn-success" id="btnSimpan" @disabled(! $bisaSimpan)>
                                <i class="fas fa-save"></i> Simpan {{ $j['order'] }} Order
                            </button>
                        </form>
                        <form action="{{ route('customer_orders.import.batal') }}" method="POST" class="mb-1">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary"><i class="fas fa-times"></i> Batalkan Pratinjau</button>
                        </form>
                        @unless ($bisaSimpan)
                            <span class="text-danger ml-3 mb-1">Tombol Simpan aktif setelah file bebas kesalahan.</span>
                        @endunless
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection

@push('js')
<script>
    document.getElementById('formPratinjau').addEventListener('submit', function () {
        const btn = document.getElementById('btnPratinjau');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memeriksa file...';
    });

    document.querySelectorAll('.baris-order').forEach(function (baris) {
        baris.addEventListener('click', function () {
            const rinci = document.querySelector(baris.dataset.target);
            rinci.classList.toggle('d-none');
            const ikon = baris.querySelector('.fa-caret-right, .fa-caret-down');
            if (ikon) {
                ikon.classList.toggle('fa-caret-right');
                ikon.classList.toggle('fa-caret-down');
            }
        });
    });

    const formSimpan = document.getElementById('formSimpan');
    if (formSimpan) {
        formSimpan.addEventListener('submit', function (e) {
            const jumlah = formSimpan.dataset.jumlah;
            const peringatan = parseInt(formSimpan.dataset.peringatan || '0', 10);
            let pesan = 'Simpan ' + jumlah + ' order sekolah sekarang?';
            if (peringatan > 0) {
                pesan += '\n\nMasih ada ' + peringatan + ' peringatan. Pastikan sudah dibaca.';
            }
            if (!confirm(pesan)) {
                e.preventDefault();
                return;
            }
            const btn = document.getElementById('btnSimpan');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
        });
    }
</script>
@endpush
