@extends('layouts.app')

@section('report_lightweight_assets', '1')

@section('title', 'Laporan Order Sekolah')

@section('content')
@php
    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    // Kartu menyaring tabel ke statusnya; pencarian, kota, dan tanggal tetap dibawa.
    $tautanStatus = fn (?string $status) => route('reports.customer_order', array_filter([
        'search' => $filter['search'],
        'kota_id' => $filter['kota_id'],
        'tanggal_from' => $filter['tanggal_from'],
        'tanggal_to' => $filter['tanggal_to'],
        // Jumlah baris bawaan (10) tidak perlu ikut di URL.
        'per_page' => $filter['per_page'] === \App\Http\Controllers\Reporting\CustomerOrderReportController::PER_PAGE[0] ? null : $filter['per_page'],
        'status' => $status,
    ]));
    // Proyek rakitan (kubar): label tahap rakitan dan tanpa pilihan Selesai - Qty Klop.
    $rakitan = \App\Support\ProyekAktif::rakitan();
    $labelStatusLaporan = \App\Services\CustomerOrderReportStatusService::label($rakitan);
    $kelompokKota = [
        ['status' => 'menunggu_sorting', 'judul' => $labelStatusLaporan['menunggu_sorting'], 'warna' => 'warning'],
        ['status' => 'sorting', 'judul' => $labelStatusLaporan['sorting'], 'warna' => 'info'],
        ['status' => 'proses_kirim', 'judul' => $labelStatusLaporan['proses_kirim'], 'warna' => 'primary'],
        ['status' => 'selesai', 'judul' => 'Selesai', 'warna' => 'success'],
    ];
@endphp
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-chart-bar text-primary"></i> Laporan Order Sekolah</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Laporan Order Sekolah</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            @php
                // Jumlah filter yang sedang dipakai: di judul (desktop) dan di samping tombol Cari Data (HP).
                $filterAktif = collect([
                    $filter['search'] !== '',
                    $filter['kota_id'] > 0,
                    $filter['tanggal_from'] !== '',
                    $filter['tanggal_to'] !== '',
                    $filter['status'] !== '',
                ])->filter()->count();
            @endphp
            <div class="card card-primary card-outline" id="kartuFilter">
                <div class="card-header">
                    {{-- Desktop: judul di kiri, kotak cari di kanan. HP: ringkasan filter di kiri, tombol Cari Data di kanan. --}}
                    <h3 class="card-title d-none d-md-block">
                        <i class="fas fa-filter"></i> Cari Data
                        @if ($filterAktif > 0)
                            <span class="badge badge-primary ml-1">{{ $filterAktif }} aktif</span>
                        @endif
                    </h3>
                    <span class="ringkasan-filter d-md-none">
                        @if ($filterAktif > 0)
                            <span class="badge badge-primary">{{ $filterAktif }}</span> filter aktif
                        @else
                            <span class="text-muted">Semua sekolah</span>
                        @endif
                    </span>
                    <div class="card-tools">
                        <div class="kolom-cari d-none d-md-block" role="search">
                            <label for="cariDataDesktop" class="sr-only">Cari nomor order atau nama sekolah</label>
                            <i class="fas fa-search ikon-cari" aria-hidden="true"></i>
                            <input type="text" id="cariDataDesktop" name="search" form="formCariData" value="{{ $filter['search'] }}" class="form-control" placeholder="Cari no. order / sekolah…" autocomplete="off" enterkeyhint="search">
                            <kbd class="petunjuk-enter" aria-hidden="true">Enter</kbd>
                        </div>
                        <button type="button" class="btn btn-outline-primary tombol-cari-data d-md-none" aria-expanded="false" aria-controls="isiCariData">
                            <i class="fas fa-filter mr-1" aria-hidden="true"></i> Cari Data <i class="fas fa-chevron-down panah ml-1" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body" id="isiCariData">
                    <form method="GET" action="{{ route('reports.customer_order') }}" id="formCariData">
                        <div class="row">
                            <div class="col-12 d-md-none">
                                <div class="form-group">
                                    <label for="cariDataHp">Cari (Nomor / Sekolah)</label>
                                    <div class="kolom-cari">
                                        <i class="fas fa-search ikon-cari" aria-hidden="true"></i>
                                        <input type="text" id="cariDataHp" name="search" value="{{ $filter['search'] }}" class="form-control" placeholder="No. order / sekolah" autocomplete="off" enterkeyhint="search">
                                        <button type="button" class="hapus-cari" aria-label="Hapus pencarian" {{ $filter['search'] === '' ? 'hidden' : '' }}>
                                            <i class="fas fa-times" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md">
                                <div class="form-group">
                                    <label>Kabupaten / Kota</label>
                                    <select name="kota_id" class="form-control">
                                        <option value="">Semua</option>
                                        @foreach ($kotas as $kota)
                                            <option value="{{ $kota->id }}" @selected($filter['kota_id'] === (int) $kota->id)>{{ $kota->nama_kota }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            {{-- Di HP Status bersebelahan dengan Kota; di desktop tetap sesudah Tanggal Sampai. --}}
                            <div class="col-6 col-md order-md-1">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="">Semua Status</option>
                                        @foreach (\App\Services\RingkasanOrderSekolahService::STATUS as $nilai => $label)
                                            @continue($nilai === 'selesai_belum_klop' || ($rakitan && $nilai === 'selesai_klop'))
                                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $labelStatusLaporan[$nilai] ?? $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-6 col-md">
                                <div class="form-group">
                                    <label>Tanggal Dari</label>
                                    <input type="date" name="tanggal_from" value="{{ $filter['tanggal_from'] }}" class="form-control">
                                </div>
                            </div>
                            <div class="col-6 col-md">
                                <div class="form-group">
                                    <label>Tanggal Sampai</label>
                                    <input type="date" name="tanggal_to" value="{{ $filter['tanggal_to'] }}" class="form-control">
                                </div>
                            </div>
                            <div class="col-6 col-md-auto order-md-2">
                                <div class="form-group">
                                    <label>Tampilkan</label>
                                    <select name="per_page" class="form-control" onchange="this.form.submit()">
                                        @foreach (\App\Http\Controllers\Reporting\CustomerOrderReportController::PER_PAGE as $pilihan)
                                            <option value="{{ $pilihan }}" @selected($filter['per_page'] === $pilihan)>{{ $pilihan === 'all' ? 'Semua' : $pilihan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-6 col-md-auto order-md-2 d-flex align-items-end">
                                <div class="btn-group mb-3 w-100">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Cari </button>
                                    <a href="{{ route('reports.customer_order') }}" class="btn btn-default flex-grow-0" title="Reset semua filter" aria-label="Reset semua filter"><i class="fas fa-redo"></i></a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            @include('reporting.customer_order_report.partials.status_cards')

            @if ($filter['status'] === 'selesai_belum_klop')
                <div class="callout callout-danger">
                    <i class="fas fa-filter text-danger"></i>
                    Menampilkan sekolah yang sudah <strong>Selesai</strong> tapi qty surat jalan yang diterima
                    <strong>belum sama</strong> dengan qty order, beserta barang yang tidak sesuai.
                    <a href="{{ $tautanStatus(null) }}" class="ml-2">Tampilkan semua</a>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Ringkasan</h3>
                    <div class="card-tools tombol-export">
                        <a href="{{ route('reports.customer_order.export', request()->except(['page', 'per_page'])) }}" class="btn btn-success btn-sm">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        @php $parameterDownload = request()->except(['page', 'per_page']); @endphp
                        <div class="btn-group">
                            <button type="button" class="btn btn-dark btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-download" aria-hidden="true"></i> Download semua
                            </button>
                            <div class="dropdown-menu dropdown-menu-right menu-download">
                                <a class="dropdown-item" href="{{ route('reports.customer_order.download_excel', $parameterDownload) }}">
                                    <span class="ikon-file bg-excel" aria-hidden="true">XLS</span>
                                    <span><strong>Excel: 1 sekolah = 1 sheet</strong><small>Sheet pertama Ringkasan, lalu {{ $angka($orders->total()) }} sheet sekolah</small></span>
                                </a>
                                <a class="dropdown-item" href="{{ route('reports.customer_order.download_pdf', $parameterDownload) }}">
                                    <span class="ikon-file bg-pdf" aria-hidden="true">PDF</span>
                                    <span><strong>PDF: 1 sekolah = 1 halaman</strong><small>A4 siap cetak, dengan bookmark per sekolah</small></span>
                                </a>
                                <div class="dropdown-divider"></div>
                                <p class="catatan-download">Isi mengikuti filter yang sedang dipakai: pencarian, kab/kota, tanggal, dan status. Saat ini: {{ $angka($orders->total()) }} sekolah.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 65px">No.</th>
                                    <th style="width: 120px">Tanggal</th>
                                    <th>Kabupaten/Kota</th>
                                    <th>Sekolah</th>
                                    <th class="text-right" style="width: 125px">Jumlah Siswa</th>
                                    <th class="text-right" style="width: 120px">Qty Order</th>
                                    <th class="text-right" style="width: 120px">Qty Dikirim</th>
                                    <th class="text-right" style="width: 140px">Qty Diterima Sekolah</th>
                                    <th class="text-right" style="width: 150px">Qty Belum Dikirim</th>
                                    <th style="width: 140px" class="text-center">Status</th>
                                    <th style="width: 200px" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($orders as $o)
                                    @include('reporting.customer_order_report.partials.row', [
                                        'order' => $o,
                                        'rowNumber' => ($orders->firstItem() ?? 1) + $loop->index,
                                        'koli' => $koliPerOrder[$o->id] ?? ['dikirim' => 0, 'diterima' => 0],
                                        'reportStatus' => $statusPerOrder[$o->id],
                                        'statusLabel' => $labelStatusLaporan[$statusPerOrder[$o->id]],
                                        'rakitan' => $rakitan,
                                        'periksa' => $periksaQty[$o->id] ?? null,
                                        'rincian' => $rincianBarang[$o->id] ?? null,
                                    ])
                                @empty
                                    <tr>
                                        <td colspan="11" class="text-center text-muted">Tidak ada data</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer clearfix">
                    @if ($orders->total() > 0)
                        <div class="float-left text-muted small pt-2">
                            Menampilkan {{ $angka($orders->firstItem()) }}–{{ $angka($orders->lastItem()) }} dari {{ $angka($orders->total()) }} order
                        </div>
                    @endif
                    <div class="float-right">{{ $orders->links() }}</div>
                </div>
            </div>

            @if ($filter['kota_id'] === 0)
                <div class="card card-outline card-info" data-ringkasan-kota>
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-map-marker-alt"></i> Rangkuman Kabupaten/Kota per Status</h3>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3">Mengikuti pencarian dan tanggal, untuk semua status.@unless ($rakitan) Selesai mencakup sekolah dengan qty klop maupun belum klop.@endunless</p>
                        <div class="row">
                            @foreach ($kelompokKota as $kelompok)
                                <div class="col-md-6 col-xl-3 mb-3 mb-xl-0">
                                    <div class="card card-outline card-{{ $kelompok['warna'] }} h-100 mb-0">
                                        <div class="card-header">
                                            <h4 class="card-title font-weight-bold">{{ $kelompok['judul'] }}</h4>
                                        </div>
                                        <div class="card-body py-2">
                                            @forelse ($ringkasanKota[$kelompok['status']] ?? [] as $kotaStatus)
                                                <div class="d-flex justify-content-between align-items-start py-2 border-bottom">
                                                    <span class="mr-2">{{ $kotaStatus['nama_kota'] }}</span>
                                                    <span class="badge badge-light border text-nowrap">{{ $angka($kotaStatus['jumlah']) }} sekolah</span>
                                                </div>
                                            @empty
                                                <span class="text-muted small">Belum ada sekolah</span>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
@push('css')
<style>
    @include('reporting.customer_order_report.partials.status_card_styles')
    @if ($rakitan)
        @include('reporting.customer_order_report.partials.status_card_rakitan_styles')
    @endif

    /* Tombol export di judul kartu Ringkasan; menu Download semua. */
    .tombol-export { display: flex; flex-wrap: wrap; gap: .4rem; justify-content: flex-end; }
    .menu-download { width: 330px; max-width: calc(100vw - 2rem); padding: .35rem; }
    .menu-download .dropdown-item { display: flex; gap: .75rem; align-items: flex-start; padding: .6rem; border-radius: 4px; white-space: normal; }
    .menu-download .dropdown-item strong { display: block; }
    .menu-download .dropdown-item small { display: block; color: #5a6268; }
    .menu-download .ikon-file { flex: none; width: 34px; height: 34px; border-radius: 6px; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: .75rem; }
    .menu-download .bg-excel { background: #1d6f42; }
    .menu-download .bg-pdf { background: #c0392b; }
    .menu-download .catatan-download { margin: 0; padding: .3rem .6rem .2rem; font-size: .8rem; color: #5a6268; }
    .aksi-laporan { display: flex; flex-wrap: wrap; gap: .3rem; justify-content: center; }
    .aksi-laporan .btn { white-space: nowrap; }

    /* Nomor halaman turun baris di layar sempit, bukan melebarkan halaman. */
    .card-footer .pagination { flex-wrap: wrap; row-gap: .25rem; }

    /* Kartu Cari Data: judul/ringkasan di kiri, kotak cari (desktop) atau tombol (HP) di kanan. */
    #kartuFilter .card-header { display: flex; align-items: center; gap: .75rem; }
    #kartuFilter .card-header::after { content: none; }
    #kartuFilter .card-header > .card-tools { float: none; margin: 0 0 0 auto; }
    .kolom-cari { position: relative; }
    .kolom-cari .ikon-cari { position: absolute; top: 50%; left: .8rem; transform: translateY(-50%); color: #6c757d; pointer-events: none; }
    .kolom-cari .form-control { padding-left: 2.3rem; }
    #cariDataDesktop { padding-right: 4.5rem; }
    .kolom-cari .petunjuk-enter {
        position: absolute;
        top: 50%;
        right: .5rem;
        transform: translateY(-50%);
        padding: 0 .4rem;
        font-family: inherit;
        font-size: .75rem;
        line-height: 1.5;
        color: #6c757d;
        background: #f4f6f9;
        border: 1px solid #dee2e6;
        border-bottom-width: 2px;
        box-shadow: none;
        pointer-events: none;
    }
    #cariDataHp { padding-right: 2.75rem; }
    .kolom-cari .hapus-cari { position: absolute; top: 50%; right: 2px; transform: translateY(-50%); width: 40px; height: 40px; padding: 0; border: 0; background: transparent; color: #6c757d; }
    @media (min-width: 768px) {
        #kartuFilter .card-header { padding-top: .5rem; padding-bottom: .5rem; }
        #kartuFilter .card-header > .card-tools { flex: 0 1 380px; min-width: 240px; }
    }
    @media (max-width: 767.98px) {
        #kartuFilter .card-header { padding: .5rem .75rem .5rem 1rem; }
        /* Isian tertutup dulu supaya kartu status dan tabel langsung terlihat. */
        #kartuFilter:not(.terbuka) .card-header { border-bottom: 0; }
        #kartuFilter:not(.terbuka) .card-body { display: none; }
        #kartuFilter .tombol-cari-data { min-height: 44px; font-weight: 600; white-space: nowrap; }
        #kartuFilter.terbuka .tombol-cari-data { color: #fff; background-color: #007bff; }
        #kartuFilter.terbuka .tombol-cari-data .panah { transform: rotate(180deg); }
        /* Isian dan tombol setinggi 44px supaya mudah diketuk. */
        #kartuFilter .card-body .form-control { height: 44px; }
        #kartuFilter .card-body .btn { min-height: 44px; }
    }
</style>
@endpush
@push('js')
<script>
    (function () {
        var kartu = document.getElementById('kartuFilter');
        if (!kartu) return;

        // Di HP isian Cari Data tertutup; tombol Cari Data membuka dan menutupnya.
        var tombol = kartu.querySelector('.tombol-cari-data');
        tombol.addEventListener('click', function () {
            var terbuka = kartu.classList.toggle('terbuka');
            tombol.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
        });

        // Kotak cari ada dua: di judul kartu (desktop) dan di dalam isian (HP). Isinya disamakan,
        // dan yang sedang tersembunyi dimatikan supaya parameter search tidak terkirim dua kali.
        var cariDesktop = document.getElementById('cariDataDesktop');
        var cariHp = document.getElementById('cariDataHp');
        var hapus = kartu.querySelector('.hapus-cari');
        var layarHp = window.matchMedia('(max-width: 767.98px)');
        function aturKotakCari() {
            cariDesktop.disabled = layarHp.matches;
            cariHp.disabled = !layarHp.matches;
        }
        function samakan(sumber, tujuan) {
            tujuan.value = sumber.value;
            hapus.hidden = sumber.value === '';
        }
        cariDesktop.addEventListener('input', function () { samakan(cariDesktop, cariHp); });
        cariHp.addEventListener('input', function () { samakan(cariHp, cariDesktop); });
        hapus.addEventListener('click', function () {
            cariHp.value = '';
            samakan(cariHp, cariDesktop);
            cariHp.focus();
        });
        if (layarHp.addEventListener) {
            layarHp.addEventListener('change', aturKotakCari);
        } else {
            layarHp.addListener(aturKotakCari);
        }
        aturKotakCari();
    })();
</script>
@endpush
