@extends('layouts.app')

@section('report_lightweight_assets', '1')

@section('title', 'Detail Order ' . $data['sekolah'])

@section('content')
@php
    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $t = $data['total'];
    // Persen dibulatkan ke bawah supaya 99,9% tidak tampil sebagai 100%.
    $persen = fn (int $nilai) => $t['order'] > 0 ? min(100, (int) floor($nilai * 100 / $t['order'])) : 0;
    $warnaStatus = match ($data['status']) {
        'selesai' => 'success',
        'proses_kirim' => 'primary',
        'sorting' => 'info',
        default => 'warning',
    };
    $ikonStatus = ($data['rakitan'] ?? false)
        ? \App\Services\StatusOrderRakitanService::IKON[$data['status']]
        : match ($data['status']) {
            'selesai' => 'fa-check-circle',
            'proses_kirim' => 'fa-truck',
            'sorting' => 'fa-box-open',
            default => 'fa-clock',
        };
    // Batang progres bertumpuk tabel kategori: diterima, dalam pengiriman, lalu disortir yang
    // belum dikirim; semua dibatasi qty order per barang. Persen = bagian yang sudah diterima.
    $progres = function (array $a): string {
        if ($a['order'] <= 0) {
            return '<span class="small text-muted">– tidak ada di order</span>';
        }
        $persen = fn (int $qty) => \App\Services\LaporanSortingService::teksPersen($qty, $a['order']) . '%';
        $lebar = fn (int $qty) => round(\App\Services\LaporanSortingService::lebar($qty, $a['order']), 2);
        $kirim = $a['dikirim_sesuai'] - $a['diterima_sesuai'];
        $sortir = $a['disortir_sesuai'] - $a['dikirim_sesuai'];
        $label = e('Diterima ' . $persen($a['diterima_sesuai']) . ', dalam pengiriman ' . $persen($kirim) . ', disortir belum dikirim ' . $persen($sortir));

        return '<div class="progres-tahap" title="' . $label . '">'
            . '<span class="lacak" role="img" aria-label="' . $label . '">'
            . '<span class="seg seg-terima" style="width: ' . $lebar($a['diterima_sesuai']) . '%"></span>'
            . '<span class="seg seg-kirim" style="width: ' . $lebar($kirim) . '%"></span>'
            . '<span class="seg seg-sortir" style="width: ' . $lebar($sortir) . '%"></span>'
            . '</span><span class="persen-mini">' . e($persen($a['diterima_sesuai'])) . '</span></div>';
    };
    $jumlahBarang = count($data['barang']);
    $bisaLihatSorting = \App\Helpers\MenuHelper::can('view.pengeluaran_barangs');
    $tahap = [
        ['judul' => 'Order', 'nilai' => $t['order'], 'warna' => null,
            'ket' => $angka($jumlahBarang) . ' barang'],
        ['judul' => 'Disortir', 'nilai' => $t['disortir'], 'warna' => 'warning',
            'ket' => $persen($t['disortir']) . '% dari order · ' . ($t['belum_disortir'] > 0 ? $angka($t['belum_disortir']) . ' belum disortir' : 'semua sudah disortir')],
        ['judul' => 'Dikirim', 'nilai' => $t['dikirim'], 'warna' => 'primary',
            'ket' => $persen($t['dikirim']) . '% · ' . $angka($data['surat_jalan']['jumlah']) . ' surat jalan'],
        ['judul' => 'Diterima sekolah', 'nilai' => $t['diterima'], 'warna' => 'success',
            'ket' => $persen($t['diterima']) . '% · ' . ($t['kurang'] > 0 ? 'kurang ' . $angka($t['kurang']) : 'lengkap')],
    ];
@endphp
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-clipboard-list text-primary"></i> Detail Order Sekolah</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ $kembali }}">Laporan Order Sekolah</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-body kepala-detail">
                    <div class="identitas-detail">
                        <h2 class="nama-sekolah">
                            {{ $data['sekolah'] }}
                            <span class="badge badge-{{ $warnaStatus }} align-middle"><i class="fas {{ $ikonStatus }}" aria-hidden="true"></i> {{ $data['status_label'] }}</span>
                        </h2>
                        <ul class="info-order">
                            @if ($data['kota'] || $data['kecamatan'])
                                <li>{{ collect([$data['kota'], $data['kecamatan'] ? 'Kec. ' . $data['kecamatan'] : null])->filter()->implode(' · ') }}</li>
                            @endif
                            <li>No. order <strong>{{ $data['nomor'] }}</strong></li>
                            @if ($data['tanggal'])
                                <li>Tanggal order {{ $data['tanggal'] }}</li>
                            @endif
                            <li>{{ $angka($data['jumlah_siswa']) }} siswa</li>
                        </ul>
                    </div>
                    <div class="aksi-detail">
                        <a href="{{ $kembali }}" class="btn btn-default"><i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali</a>
                        <a href="{{ route('reports.customer_order.kategori_excel', $data['id']) }}" class="btn btn-success"><i class="fas fa-file-excel" aria-hidden="true"></i> Export Excel Kategori Barang</a>
                        <a href="{{ route('reports.customer_order.kategori_pdf', $data['id']) }}" class="btn btn-danger"><i class="fas fa-file-pdf" aria-hidden="true"></i> Export PDF Kategori Barang</a>
                        <a href="{{ route('reports.customer_order.excel', $data['id']) }}" class="btn btn-success"><i class="fas fa-file-excel" aria-hidden="true"></i> Export Excel Barang</a>
                        <a href="{{ route('reports.customer_order.pdf', $data['id']) }}" class="btn btn-danger"><i class="fas fa-file-pdf" aria-hidden="true"></i> Export PDF Barang</a>
                    </div>
                </div>
            </div>

            <div class="tahap-order">
                @foreach ($tahap as $i => $kartu)
                    <div class="card tahap">
                        <div class="card-body">
                            <div class="tahap-judul">{{ $i + 1 }} · {{ $kartu['judul'] }}</div>
                            <div class="tahap-angka">{{ $angka($kartu['nilai']) }}</div>
                            <div class="tahap-ket">{{ $kartu['ket'] }}</div>
                            <div class="progress progress-xs mt-2" aria-hidden="true">
                                <div class="progress-bar {{ $kartu['warna'] ? 'bg-' . $kartu['warna'] : 'bg-secondary' }}" style="width: {{ $kartu['warna'] ? $persen($kartu['nilai']) : 100 }}%"></div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-layer-group"></i> Rincian per kategori barang</h3>
                    <div class="card-tools legenda-progres" aria-hidden="true">
                        <span><i class="kotak seg-terima"></i> Diterima</span>
                        <span><i class="kotak seg-kirim"></i> Dalam pengiriman</span>
                        <span><i class="kotak seg-sortir"></i> Disortir, belum dikirim</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 tabel-kategori-detail">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="pl-3">Kategori Barang</th>
                                    <th scope="col" class="text-right">Qty Order</th>
                                    <th scope="col" class="text-right">Disortir</th>
                                    <th scope="col" class="text-right">Dikirim</th>
                                    <th scope="col" class="text-right">Belum Diterima</th>
                                    <th scope="col" class="kolom-progres">Progres diterima</th>
                                </tr>
                            </thead>
                            @forelse ($kategori['kelompok'] as $k)
                                <tbody>
                                    <tr class="baris-kelompok kelompok-{{ $k['kunci'] }}">
                                        <th scope="row" class="pl-3 nama-kelompok"><i class="{{ $k['ikon'] }} mr-1" aria-hidden="true"></i> {{ $k['judul'] }}</th>
                                        <td class="angka">{{ $angka($k['order']) }}</td>
                                        <td class="angka">{{ $angka($k['disortir']) }}</td>
                                        <td class="angka">{{ $angka($k['dikirim']) }}</td>
                                        <td class="angka {{ $k['belum_diterima'] > 0 ? 'sisa-ada' : 'text-muted' }}">{{ $angka($k['belum_diterima']) }}</td>
                                        <td class="kolom-progres">{!! $progres($k) !!}</td>
                                    </tr>
                                    @foreach ($k['kategori'] as $kat)
                                        <tr>
                                            <td class="nama-kategori">{{ $kat['nama'] }}</td>
                                            <td class="angka">{{ $angka($kat['order']) }}</td>
                                            <td class="angka">{{ $angka($kat['disortir']) }}</td>
                                            <td class="angka">{{ $angka($kat['dikirim']) }}</td>
                                            <td class="angka {{ $kat['belum_diterima'] > 0 ? 'sisa-ada' : 'text-muted' }}">{{ $angka($kat['belum_diterima']) }}</td>
                                            <td class="kolom-progres">{!! $progres($kat) !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            @empty
                                <tbody>
                                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada barang di order ini.</td></tr>
                                </tbody>
                            @endforelse
                            @if ($kategori['kelompok'] !== [])
                                @php $tk = $kategori['total']; @endphp
                                <tfoot>
                                    <tr>
                                        <th scope="row" class="pl-3">Total</th>
                                        <td class="angka">{{ $angka($tk['order']) }}</td>
                                        <td class="angka">{{ $angka($tk['disortir']) }}</td>
                                        <td class="angka">{{ $angka($tk['dikirim']) }}</td>
                                        <td class="angka">{{ $angka($tk['belum_diterima']) }}</td>
                                        <td class="kolom-progres">{!! $progres($tk) !!}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-boxes"></i> Rincian per barang</h3>
                    <div class="card-tools catatan-bertingkat">Angka bertingkat: Disortir sudah termasuk yang Dikirim, Dikirim sudah termasuk yang Diterima.</div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 tabel-rincian">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" style="width: 56px">No</th>
                                    <th scope="col">Barang</th>
                                    <th scope="col">Kategori</th>
                                    <th scope="col" class="text-right">Order</th>
                                    <th scope="col" class="text-right">Disortir</th>
                                    <th scope="col" class="text-right">Dikirim</th>
                                    <th scope="col" class="text-right">Diterima</th>
                                    <th scope="col" class="text-right">Kurang</th>
                                    <th scope="col">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data['barang'] as $b)
                                    @php
                                        $jenis = array_column($b['keterangan'], 'jenis');
                                        $tanda = match (true) {
                                            $jenis === [] => '',
                                            in_array('lebih', $jenis, true) => 'baris-lebih',
                                            $jenis === ['kirim'] => 'baris-kirim',
                                            default => 'baris-kurang',
                                        };
                                    @endphp
                                    <tr class="{{ $tanda }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <th scope="row" class="font-weight-normal">{{ $b['nama'] }}</th>
                                        <td>{{ $b['kategori'] ?? '-' }}</td>
                                        <td class="text-right">{{ $angka($b['order']) }}</td>
                                        <td class="text-right">{{ $angka($b['disortir']) }}</td>
                                        <td class="text-right">{{ $angka($b['dikirim']) }}</td>
                                        <td class="text-right">{{ $angka($b['diterima']) }}</td>
                                        <td class="text-right {{ $b['kurang'] > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">{{ $b['kurang'] > 0 ? $angka($b['kurang']) : '–' }}</td>
                                        <td>
                                            @forelse ($b['keterangan'] as $ket)
                                                <span class="ket ket-{{ $ket['jenis'] }}">{{ $ket['teks'] }}</span>
                                            @empty
                                                <span class="ket ket-lengkap">Lengkap</span>
                                            @endforelse
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">Belum ada barang di order ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($jumlahBarang > 0)
                                <tfoot>
                                    <tr>
                                        <td></td>
                                        <th scope="row">Total {{ $angka($jumlahBarang) }} barang</th>
                                        <td></td>
                                        <th class="text-right">{{ $angka($t['order']) }}</th>
                                        <th class="text-right">{{ $angka($t['disortir']) }}</th>
                                        <th class="text-right">{{ $angka($t['dikirim']) }}</th>
                                        <th class="text-right">{{ $angka($t['diterima']) }}</th>
                                        <th class="text-right {{ $t['kurang'] > 0 ? 'text-danger' : '' }}">{{ $angka($t['kurang']) }}</th>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-history"></i> Riwayat sorting &amp; pengiriman</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 tabel-riwayat">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col">Tahap</th>
                                    <th scope="col">Nomor</th>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col" class="text-right">Qty</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($riwayat as $r)
                                    @php
                                        $tautan = $r['tahap'] === 'surat_jalan'
                                            ? route('surat_jalan_customers.show', $r['id'])
                                            : ($bisaLihatSorting ? route('pengeluaran_barangs.show', $r['id']) : null);
                                    @endphp
                                    <tr>
                                        <td>{{ $r['tahap'] === 'surat_jalan' ? 'Surat jalan' : 'Sorting' }}</td>
                                        <th scope="row" class="font-weight-normal">
                                            @if ($tautan)
                                                <a href="{{ $tautan }}">{{ $r['nomor'] ?: '-' }}</a>
                                            @else
                                                {{ $r['nomor'] ?: '-' }}
                                            @endif
                                        </th>
                                        <td>{{ $r['tanggal'] ?? '-' }}</td>
                                        <td class="text-right">{{ $r['qty'] === null ? '-' : $angka($r['qty']) }}</td>
                                        <td><span class="badge badge-{{ $r['warna'] }}">{{ $r['status'] }}</span></td>
                                        <td class="text-muted">{{ $r['keterangan'] ?: '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">Belum ada sorting maupun surat jalan untuk order ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('css')
<style>
    .kepala-detail { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: .75rem 1rem; }
    .nama-sekolah { margin: 0; font-size: 1.6rem; font-weight: 600; }
    .nama-sekolah .badge { font-size: .8rem; font-weight: 600; }
    .info-order { display: flex; flex-wrap: wrap; gap: .25rem 1.25rem; margin: .4rem 0 0; padding: 0; list-style: none; color: #495057; }
    .aksi-detail { display: flex; flex-wrap: wrap; gap: .5rem; }
    .aksi-detail .btn { min-height: 40px; display: inline-flex; align-items: center; gap: .4rem; }

    .tahap-order { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 0 1rem; }
    .tahap .card-body { padding: .9rem 1rem; }
    .tahap-judul { font-size: .8rem; font-weight: 600; color: #5a6268; text-transform: uppercase; }
    .tahap-angka { font-size: 1.9rem; font-weight: 700; line-height: 1.2; }
    .tahap-ket { font-size: .85rem; color: #5a6268; }

    .catatan-bertingkat { font-size: .85rem; color: #5a6268; padding-top: .3rem; }
    /* Baris rapat supaya 40 barang tetap mudah dipindai; th baris dan td berjarak sama. */
    .tabel-rincian th, .tabel-rincian td, .tabel-riwayat th, .tabel-riwayat td { padding: .45rem .75rem; vertical-align: middle; white-space: nowrap; }
    .tabel-rincian tfoot th, .tabel-rincian tfoot td { background: #f8f9fa; border-top: 2px solid #dee2e6; }
    .tabel-rincian .baris-kirim { background: #f5f9ff; }
    .tabel-rincian .baris-kurang { background: #fffaf0; }
    .tabel-rincian .baris-lebih { background: #fff5f5; }

    /* Tabel kategori: warna kelompok sama dengan Laporan Sorting > Kategori Barang. */
    .tabel-kategori-detail th, .tabel-kategori-detail td { padding: .45rem .75rem; vertical-align: middle; white-space: nowrap; }
    .tabel-kategori-detail .angka { text-align: right; font-variant-numeric: tabular-nums; }
    .tabel-kategori-detail .sisa-ada { color: #c81e1e; font-weight: 700; }
    .tabel-kategori-detail .nama-kategori { padding-left: 2.1rem; }
    .tabel-kategori-detail .kolom-progres { min-width: 230px; }
    .tabel-kategori-detail tr.baris-kelompok { --latar: #eef1f5; --garis: #d5dbe3; --teks: #334155; }
    .tabel-kategori-detail tr.baris-kelompok.kelompok-seragam { --latar: #eef4fb; --garis: #c9d9ee; --teks: #0b3d79; }
    .tabel-kategori-detail tr.baris-kelompok.kelompok-tas { --latar: #e8f6f8; --garis: #bfe3e9; --teks: #0b5560; }
    .tabel-kategori-detail tr.baris-kelompok.kelompok-sepatu { --latar: #f1edff; --garis: #d8ccfb; --teks: #3d2496; }
    .tabel-kategori-detail tr.baris-kelompok > * { border-top: 2px solid var(--garis); background: var(--latar); font-weight: 700; }
    .tabel-kategori-detail .nama-kelompok { color: var(--teks); }
    .tabel-kategori-detail tfoot th, .tabel-kategori-detail tfoot td { background: #e9ecef; font-weight: 700; border-top: 2px solid #adb5bd; }

    .progres-tahap { display: flex; align-items: center; gap: .5rem; }
    .progres-tahap .lacak { display: flex; flex: 1 1 auto; min-width: 100px; height: 9px; overflow: hidden; border-radius: 5px; background: #e9eef3; }
    .progres-tahap .seg { display: block; height: 100%; }
    .progres-tahap .persen-mini { flex: 0 0 3.6rem; text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }
    .seg-terima { background: #28a745; }
    .seg-kirim { background: #007bff; }
    .seg-sortir { background: #adb5bd; }
    .legenda-progres { display: flex; flex-wrap: wrap; gap: .25rem 1rem; font-size: .85rem; color: #5a6268; padding-top: .3rem; }
    .legenda-progres .kotak { display: inline-block; width: .8rem; height: .8rem; border-radius: 2px; vertical-align: -.05rem; }

    .ket { display: inline-block; margin: 1px 2px 1px 0; padding: 2px 8px; border-radius: 10px; font-size: .78rem; font-weight: 600; }
    .ket-lengkap { background: #d1e7dd; color: #0f5132; }
    .ket-kirim { background: #cfe2ff; color: #084298; }
    .ket-sortir { background: #e2e3e5; color: #41464b; }
    .ket-belum { background: #fff3cd; color: #664d03; }
    .ket-lebih { background: #f8d7da; color: #842029; }

    @media (max-width: 575.98px) {
        .nama-sekolah { font-size: 1.3rem; }
        .aksi-detail { width: 100%; }
        .aksi-detail .btn { flex: 1 1 auto; justify-content: center; }
        .catatan-bertingkat, .legenda-progres { float: none; margin: .4rem 0 0; }
        .catatan-bertingkat { display: block; }
    }
</style>
@endpush
