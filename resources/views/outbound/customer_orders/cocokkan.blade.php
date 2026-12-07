{{--
    Cek data order sekolah di sistem terhadap file Excel manual (format Import Order Sekolah).
    $hasil: hasil CocokkanOrderSekolah::bandingkan() atau null, $namaFile, $proyek.
--}}
@extends('layouts.app')

@section('title', 'Cocokkan Data Order Sekolah')

@php
    $maksTampil = 500;
@endphp

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-balance-scale text-info"></i> Cocokkan Data Order Sekolah</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('customer_orders.index') }}">Order Sekolah</a></li>
                        <li class="breadcrumb-item active">Cocokkan Data</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-info card-outline">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0">
                        Cek data sistem terhadap data manual
                        @if ($proyek)<span class="badge badge-info ml-2">Proyek: {{ $proyek->kode }}</span>@endif
                    </h3>
                    <a href="{{ route('customer_orders.rekap_barang') }}" class="btn btn-success btn-sm ml-auto">
                        <i class="fas fa-file-excel"></i> Download Rekap Barang per Sekolah
                    </a>
                </div>
                <div class="card-body">
                    <ol class="pl-3 mb-3">
                        <li><strong>Cocokkan Excel:</strong> unggah file Excel manual dengan format Import Order Sekolah, per siswa atau per sekolah
                            (file Rekap Barang juga bisa). Sistem membandingkan tiap sekolah: jumlah siswa L/P dan qty tiap barang, ditambah daftar siswa beserta
                            ukurannya bila filenya per siswa. Tidak ada data yang diubah.</li>
                        <li><strong>Rekap Barang per Sekolah:</strong> Excel satu baris per order dengan qty tiap barang (kolom Baju 3, Celana 4, ... seperti sheet Ringkasan),
                            untuk dibandingkan dengan rekap manual atau rekap dinas.</li>
                    </ol>
                    <form action="{{ route('customer_orders.cocokkan.proses') }}" method="POST" enctype="multipart/form-data" id="formCocokkan">
                        @csrf
                        <div class="form-group mb-2">
                            <label>File Excel manual (.xlsx/.xls/.csv, maks. 5 MB)</label>
                            <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx,.xls,.csv" required>
                            @error('file')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                        <button type="submit" class="btn btn-info" id="btnCocokkan"><i class="fas fa-search"></i> Cocokkan</button>
                        <a href="{{ route('customer_orders.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                    </form>
                </div>
            </div>

            @if ($hasil)
                @php
                    $j = $hasil['jumlah'];
                    $beda = collect($hasil['sekolah'])->whereIn('status', ['beda', 'tanpa_order'])->sortBy(fn ($s) => [$s['status'] === 'tanpa_order' ? 0 : 1, $s['baris']])->values();
                    $cocok = collect($hasil['sekolah'])->where('status', 'cocok')->values();
                    $semuaCocok = $j['sekolah'] > 0 && $j['beda'] === 0 && $j['tanpa_order'] === 0 && $j['baris_tidak_terbaca'] === 0;
                @endphp
                <div class="card {{ $semuaCocok ? 'card-success' : 'card-warning' }} card-outline">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-clipboard-check"></i> Hasil: <strong>{{ $namaFile }}</strong>
                            <span class="badge badge-secondary ml-2">{{ ($hasil['baca']['format'] ?? 'siswa') === 'sekolah' ? 'Per sekolah: L/P dan qty barang' : 'Per siswa: L/P, qty barang, dan ukuran siswa' }}</span></h3>
                    </div>
                    <div class="card-body">
                        @php
                            $kotak = [
                                ['Sekolah di file', $j['sekolah'], 'bg-info', 'fa-school'],
                                ['Cocok', $j['cocok'], 'bg-success', 'fa-check'],
                                ['Berbeda', $j['beda'], $j['beda'] ? 'bg-danger' : 'bg-secondary', 'fa-not-equal'],
                                ['Belum ada order', $j['tanpa_order'], $j['tanpa_order'] ? 'bg-warning' : 'bg-secondary', 'fa-question'],
                                ['Hanya di sistem', $j['hanya_di_sistem'], 'bg-secondary', 'fa-database'],
                                ['Baris file tak terbaca', $j['baris_tidak_terbaca'], $j['baris_tidak_terbaca'] ? 'bg-danger' : 'bg-secondary', 'fa-times'],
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

                        @if ($semuaCocok)
                            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <strong>Semua cocok.</strong>
                                Jumlah siswa L/P, qty tiap barang, dan ukuran tiap siswa di {{ $j['sekolah'] }} sekolah sama dengan file.</div>
                        @elseif ($j['sekolah'] === 0)
                            <div class="alert alert-warning">Tidak ada sekolah yang bisa dibaca dari file ini.</div>
                        @else
                            <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i>
                                Ada perbedaan di {{ $j['beda'] + $j['tanpa_order'] }} sekolah. Rinciannya di bawah; klik nama sekolah untuk membuka ordernya.</div>
                        @endif

                        @if ($hasil['baca']['kesalahan'])
                            <details class="mb-3" open>
                                <summary class="h6 text-danger"><i class="fas fa-times-circle"></i> Baris file yang tidak bisa dibaca, tidak ikut dicocokkan ({{ count($hasil['baca']['kesalahan']) }})</summary>
                                <div class="table-responsive mt-2" style="max-height: 300px; overflow-y: auto;">
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead class="thead-light"><tr><th style="width:70px">Baris</th><th style="width:30%">Siswa / Sekolah</th><th>Keterangan</th></tr></thead>
                                        <tbody>
                                            @foreach (array_slice($hasil['baca']['kesalahan'], 0, $maksTampil) as $k)
                                                <tr><td>{{ $k['baris'] ?? '-' }}</td><td>{{ $k['data'] }}</td><td>{{ $k['pesan'] }}</td></tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        @endif

                        @if ($beda->isNotEmpty())
                            <h5 class="mt-3"><i class="fas fa-not-equal text-danger"></i> Sekolah yang berbeda ({{ $beda->count() }})</h5>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="thead-light">
                                        <tr><th style="width:70px">Baris</th><th style="width:25%">Sekolah</th><th style="width:140px">Order</th><th>Perbedaan (file vs sistem)</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($beda as $s)
                                            <tr>
                                                <td>{{ $s['baris'] }}</td>
                                                <td>
                                                    @if ($s['order_id'])
                                                        <a href="{{ route('customer_orders.show', $s['order_id']) }}" target="_blank">{{ $s['nama'] }}</a>
                                                    @else
                                                        {{ $s['nama'] }}
                                                    @endif
                                                </td>
                                                <td>{{ $s['nomor'] ? implode(', ', $s['nomor']) : '-' }}</td>
                                                <td>
                                                    @if ($s['status'] === 'tanpa_order')
                                                        <span class="text-warning font-weight-bold">Sekolah ini belum punya order di sistem.</span>
                                                    @else
                                                        @if ($s['lp'])
                                                            <div><strong>Jumlah siswa L/P/total:</strong> file {{ implode('/', $s['lp']['file']) }},
                                                                sistem {{ implode('/', $s['lp']['sistem']) }}</div>
                                                        @endif
                                                        @if ($s['barang'])
                                                            <table class="table table-sm table-bordered bg-white mt-1 mb-1" style="max-width: 520px">
                                                                <thead><tr><th>Barang</th><th class="text-right">File</th><th class="text-right">Sistem</th><th class="text-right">Selisih</th></tr></thead>
                                                                <tbody>
                                                                    @foreach ($s['barang'] as $b)
                                                                        <tr><td>{{ $b['nama'] }}</td><td class="text-right">{{ $b['file'] }}</td><td class="text-right">{{ $b['sistem'] }}</td>
                                                                            <td class="text-right {{ $b['sistem'] > $b['file'] ? 'text-primary' : 'text-danger' }}">{{ sprintf('%+d', $b['sistem'] - $b['file']) }}</td></tr>
                                                                    @endforeach
                                                                </tbody>
                                                            </table>
                                                        @endif
                                                        @if ($s['siswa'])
                                                            <ul class="mb-0 pl-3 small">
                                                                @foreach (array_slice($s['siswa'], 0, 100) as $x)
                                                                    <li><strong>{{ $x['nama'] }}</strong>: {{ $x['pesan'] }}</li>
                                                                @endforeach
                                                                @if (count($s['siswa']) > 100)<li class="text-muted">... dan {{ count($s['siswa']) - 100 }} lainnya</li>@endif
                                                            </ul>
                                                        @endif
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if ($cocok->isNotEmpty())
                            <details class="mb-3">
                                <summary class="h6 text-success"><i class="fas fa-check"></i> Sekolah yang cocok ({{ $cocok->count() }})</summary>
                                <div class="mt-2 small">{{ $cocok->pluck('nama')->implode(', ') }}</div>
                            </details>
                        @endif

                        @if ($hasil['hanya_di_sistem'])
                            <details class="mb-0">
                                <summary class="h6 text-secondary"><i class="fas fa-database"></i> Order di sistem yang sekolahnya tidak ada di file ({{ count($hasil['hanya_di_sistem']) }})</summary>
                                <p class="text-muted small mt-2 mb-1">Wajar bila file hanya berisi sebagian sekolah.</p>
                                <div class="small">
                                    @foreach ($hasil['hanya_di_sistem'] as $o)
                                        <a href="{{ route('customer_orders.show', $o['order_id']) }}" target="_blank">{{ $o['nomor'] }}</a> {{ $o['nama'] }}@if (! $loop->last); @endif
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection

@push('js')
<script>
    document.getElementById('formCocokkan').addEventListener('submit', function () {
        var btn = document.getElementById('btnCocokkan');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mencocokkan...';
    });
</script>
@endpush
