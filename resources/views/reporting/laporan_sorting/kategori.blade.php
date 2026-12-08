@extends('layouts.app')

@section('report_lightweight_assets', '1')

@section('title', 'Sorting per Kategori Barang')

@push('css')
    @include('reporting.laporan_sorting.partials.gaya')
    @php
        // Warna kelompok kategori sendiri (proyek selain seragam), bergiliran; Tanpa Kategori abu-abu.
        // Urutan isi: warna kartu 1 dan 2, lalu latar, garis, dan teks baris kelompok di tabel.
        $paletKelompok = [
            ['#d97706', '#92400e', '#fff6e5', '#f5dba8', '#7a4100'],
            ['#1f9d55', '#146c3a', '#eaf7ef', '#bfe5cc', '#14532d'],
            ['#e0457b', '#a3204f', '#fdeef3', '#f6c6d6', '#831843'],
            ['#5b6ee1', '#3442a8', '#eef0fc', '#cdd3f5', '#2a347f'],
            ['#a1683a', '#6d4122', '#f7efe7', '#e6cfb9', '#5a3418'],
            ['#1fb6cd', '#0f7a8a', '#e8f6f8', '#bfe3e9', '#0b5560'],
        ];
        $warnaTanpaKategori = ['#8a94a6', '#566074', '#f1f3f6', '#d5dae2', '#3b4252'];
        $warnaKelompok = [];
        foreach ($daftarPaket as $kunciKelompok => $kelompokIni) {
            if ($kelompokIni['sendiri']) {
                $warnaKelompok[$kunciKelompok] = $kelompokIni['judul'] === \App\Support\KelompokBarang::TANPA_KATEGORI
                    ? $warnaTanpaKategori
                    : $paletKelompok[count($warnaKelompok) % count($paletKelompok)];
            }
        }
    @endphp
    <style>
        /* Kartu paket memakai kartu status Dashboard, dengan warna per paket. */
        @include('reporting.customer_order_report.partials.status_card_styles')
        .warna-paket-seragam { --warna-1: #3b93ff; --warna-2: #0056b3; }
        .warna-paket-tas { --warna-1: #1fb6cd; --warna-2: #0f7a8a; }
        .warna-paket-sepatu { --warna-1: #8b6cf6; --warna-2: #5130c0; }
        .warna-paket-alat_tulis { --warna-1: #64748b; --warna-2: #334155; }
        @foreach ($warnaKelompok as $kunciKelompok => $w)
        .warna-paket-{{ $kunciKelompok }} { --warna-1: {{ $w[0] }}; --warna-2: {{ $w[1] }}; }
        .tabel-kategori tr.paket-{{ $kunciKelompok }} { --latar: {{ $w[2] }}; --garis: {{ $w[3] }}; --teks: {{ $w[4] }}; }
        @endforeach

        .tabel-kategori { font-size: .9rem; }
        .tabel-kategori thead th { background: #f4f6f9; border-bottom-width: 2px; white-space: nowrap; vertical-align: middle; }
        .tabel-kategori .angka { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .tabel-kategori .sisa-ada { color: #c81e1e; font-weight: 700; }
        .tabel-kategori .kolom-progres { min-width: 220px; }
        .tabel-kategori .kolom-sekolah { white-space: nowrap; }
        .tabel-kategori .kolom-sekolah .chip-sekolah { min-width: 6.6rem; justify-content: center; }
        .tabel-kategori td.nama { padding-left: 2.1rem; }
        .tabel-kategori tr.baris-paket > * { border-top: 2px solid var(--garis); background: var(--latar); font-weight: 700; }
        .tabel-kategori tr.baris-paket .nama-paket { color: var(--teks); }
        .tabel-kategori tr.paket-seragam { --latar: #eef4fb; --garis: #c9d9ee; --teks: #0b3d79; }
        .tabel-kategori tr.paket-tas { --latar: #e8f6f8; --garis: #bfe3e9; --teks: #0b5560; }
        .tabel-kategori tr.paket-sepatu { --latar: #f1edff; --garis: #d8ccfb; --teks: #3d2496; }
        .tabel-kategori tr.paket-alat_tulis { --latar: #eef1f5; --garis: #d5dbe3; --teks: #334155; }
        .tabel-kategori tfoot td { background: #e9ecef; font-weight: 700; border-top: 2px solid #adb5bd; }
        .tabel-kategori .catatan-lebih { color: #c81e1e; font-size: .75rem; font-weight: 600; }
    </style>
@endpush

@section('content')
@php
    $layanan = \App\Services\LaporanSortingService::class;
    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $teksPersen = fn (int $bagian, int $semua) => $layanan::teksPersen($bagian, $semua);
    $lebar = fn (int $bagian, int $semua) => $layanan::lebar($bagian, $semua);
    $urlSekolah = fn (string $barang, ?string $status = null) => route('laporan_sorting.sekolah', array_filter([
        'barang' => $barang,
        'status' => $status,
        'kota_id' => $kotaId ?: null,
    ]));
    $bolehSekolah = \App\Helpers\MenuHelper::can('view.laporan_sorting_sekolah');
    // Jumlah sekolah per status; jadi tautan ke halaman Sekolah bila ada dan boleh dibuka.
    $chips = function (array $sekolah, string $barang) use ($angka, $urlSekolah, $bolehSekolah) {
        $html = '';
        foreach ([\App\Services\LaporanSortingService::LENGKAP, \App\Services\LaporanSortingService::SEBAGIAN, \App\Services\LaporanSortingService::BELUM] as $status) {
            $teks = $angka($sekolah[$status]) . ' ' . $status;
            $html .= $sekolah[$status] > 0 && $bolehSekolah
                ? '<a href="' . e($urlSekolah($barang, $status)) . '" class="chip-sekolah chip-' . $status . '" title="Lihat ' . e($teks) . '">' . e($teks) . '</a> '
                : '<span class="chip-sekolah chip-' . $status . ($sekolah[$status] === 0 ? ' nol' : '') . '">' . e($teks) . '</span> ';
        }

        return $html;
    };
@endphp
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-7">
                    <h1 class="m-0"><i class="fas fa-tags text-primary"></i> Sorting per Kategori Barang</h1>
                </div>
                <div class="col-sm-5">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item">Laporan Sorting</li>
                        <li class="breadcrumb-item active">Kategori Barang</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-body py-3">
                    <form method="GET" action="{{ route('laporan_sorting.kategori') }}" class="filter-baris">
                        <div class="kolom">
                            <label class="mb-1 small" for="filter-kota">Kabupaten / Kota</label>
                            <select name="kota_id" id="filter-kota" class="form-control form-control-sm">
                                <option value="">Semua</option>
                                @foreach ($kotas as $kota)
                                    <option value="{{ $kota->id }}" @selected($kotaId === (int) $kota->id)>{{ $kota->nama_kota }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Tampilkan</button>
                            <a href="{{ route('laporan_sorting.kategori') }}" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i> Reset</a>
                        </div>
                        <div class="ml-auto small text-muted align-self-center" data-ringkasan-total>
                            <i class="fas fa-school"></i> {{ $angka($jumlahSekolah) }} sekolah ·
                            {{ $angka($total['sudah']) }} dari {{ $angka($total['order']) }} pcs sudah disortir
                            (<b>{{ $teksPersen($total['sudah'], $total['order']) }}%</b>)
                        </div>
                    </form>
                </div>
            </div>

            {{-- Kartu paket seperti kartu Dashboard: angka besar = pcs sudah disortir, bawah = sisa dan persen.
                 Jumlah sekolah per status ada di baris paket pada tabel, dan di keterangan saat kursor diarahkan. --}}
            <div class="row kartu-ringkasan">
                @foreach ($daftarPaket as $kunci => $kelompokIni)
                    @php
                        $judul = $kelompokIni['judul'];
                        $r = $paket[$kunci];
                        $dipesan = $r['order'] > 0;
                        $penjelasan = $dipesan
                            ? "{$angka($r['sudah'])} dari {$angka($r['order'])} pcs {$judul} sudah disortir, sisa {$angka($r['sisa'])} pcs. Sekolah: {$r['sekolah']['lengkap']} lengkap, {$r['sekolah']['sebagian']} sebagian, {$r['sekolah']['belum']} belum."
                            : "{$judul} tidak dipesan.";
                        $tag = $bolehSekolah ? 'a' : 'div';
                    @endphp
                    <div class="{{ count($daftarPaket) >= 4 ? 'col-6 col-md-3' : 'col-12 col-sm-6 col-md-4' }}">
                        <{{ $tag }} @if ($bolehSekolah) href="{{ $urlSekolah('paket:' . $kunci) }}" @endif title="{{ $penjelasan }}{{ $bolehSekolah ? ' Klik untuk melihat sekolahnya.' : '' }}" class="kartu-status warna-paket-{{ $kunci }}" data-paket="{{ $kunci }}">
                            <span class="atas">
                                <span class="angka">{{ $dipesan ? $angka($r['sudah']) : '–' }}</span>
                                <span class="ikon"><i class="{{ $kelompokIni['ikon'] }}"></i></span>
                            </span>
                            <span class="judul">{{ $judul }}</span>
                            <span class="jumlah-sekolah">{{ $dipesan ? 'disortir dari ' . $angka($r['order']) . ' pcs' : 'tidak dipesan' }}</span>
                            <span class="bawah">
                                <span class="keterangan">
                                    <span>{{ $dipesan ? 'Sisa ' . $angka($r['sisa']) : '' }}</span>
                                    <span class="persen">{{ $dipesan ? $teksPersen($r['sudah'], $r['order']) . '%' : '–' }}</span>
                                </span>
                                <span class="batang"><span class="isi" style="width: {{ $lebar($r['sudah'], $r['order']) }}%"></span></span>
                            </span>
                        </{{ $tag }}>
                    </div>
                @endforeach
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Progres per Kategori Barang</h3>
                    @if ($bolehSekolah)
                        <div class="card-tools small text-muted pt-1">Klik jumlah sekolah untuk membuka daftar sekolahnya.</div>
                    @endif
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm tabel-kategori mb-0">
                            <thead>
                                <tr>
                                    <th class="pl-3">Kategori Barang</th>
                                    <th class="text-right">Qty Order</th>
                                    <th class="text-right">Sudah Disortir</th>
                                    <th class="text-right">Sisa</th>
                                    <th class="kolom-progres">Progres</th>
                                    <th class="text-center">Sekolah</th>
                                </tr>
                            </thead>
                            @forelse ($daftarPaket as $kunci => $kelompokIni)
                                @php
                                    $judul = $kelompokIni['judul'];
                                    $r = $paket[$kunci];
                                    // Kelompok kategori sendiri berisi satu kategori bernama sama: baris kategorinya tidak diulang.
                                    $isiKategori = $kelompokIni['sendiri'] && count($r['kategori']) === 1 && mb_strtolower((string) array_key_first($r['kategori'])) === mb_strtolower($judul)
                                        ? []
                                        : $r['kategori'];
                                @endphp
                                <tbody>
                                    <tr class="baris-paket paket-{{ $kunci }}" data-baris-paket="{{ $kunci }}">
                                        <th class="pl-3 nama-paket"><i class="{{ $kelompokIni['ikon'] }} mr-1"></i> {{ $judul }}</th>
                                        <td class="angka" data-kolom="order">{{ $angka($r['order']) }}</td>
                                        <td class="angka" data-kolom="sudah">{{ $angka($r['sudah']) }}</td>
                                        <td class="angka {{ $r['sisa'] > 0 ? 'sisa-ada' : 'text-muted' }}" data-kolom="sisa">{{ $angka($r['sisa']) }}</td>
                                        <td class="kolom-progres">
                                            <div class="progres-mini">
                                                <span class="lacak"><span class="isi {{ $r['order'] > 0 && $r['sisa'] === 0 ? 'isi-lengkap' : '' }}" style="width: {{ $lebar($r['sudah'], $r['order']) }}%"></span></span>
                                                <span class="persen-mini" data-kolom="persen">{{ $r['order'] > 0 ? $teksPersen($r['sudah'], $r['order']) . '%' : '–' }}</span>
                                            </div>
                                        </td>
                                        <td class="kolom-sekolah text-center">{!! $chips($r['sekolah'], 'paket:' . $kunci) !!}</td>
                                    </tr>
                                    @foreach ($isiKategori as $nama => $k)
                                        <tr data-kategori="{{ $nama }}">
                                            <td class="nama">{{ $nama }}</td>
                                            <td class="angka" data-kolom="order">{{ $angka($k['order']) }}</td>
                                            <td class="angka" data-kolom="sudah">
                                                {{ $angka($k['sudah']) }}
                                                @if ($k['lebih'] > 0)
                                                    <div class="catatan-lebih">sorting lebih {{ $angka($k['lebih']) }}</div>
                                                @endif
                                            </td>
                                            <td class="angka {{ $k['sisa'] > 0 ? 'sisa-ada' : 'text-muted' }}" data-kolom="sisa">{{ $angka($k['sisa']) }}</td>
                                            <td class="kolom-progres">
                                                @if ($k['order'] > 0)
                                                    <div class="progres-mini">
                                                        <span class="lacak"><span class="isi {{ $k['sisa'] === 0 ? 'isi-lengkap' : '' }}" style="width: {{ $lebar($k['sudah'], $k['order']) }}%"></span></span>
                                                        <span class="persen-mini {{ $k['sudah'] === 0 ? 'text-danger' : '' }}" data-kolom="persen">{{ $teksPersen($k['sudah'], $k['order']) }}%</span>
                                                    </div>
                                                @else
                                                    <span class="small text-muted" data-kolom="persen">– tidak ada di order</span>
                                                @endif
                                            </td>
                                            <td class="kolom-sekolah text-center">{!! $chips($k['sekolah'], 'kategori:' . $nama) !!}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            @empty
                                <tbody>
                                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada barang yang dipesan.</td></tr>
                                </tbody>
                            @endforelse
                            <tfoot>
                                <tr>
                                    <td class="pl-3">Total</td>
                                    <td class="angka" data-kolom="order">{{ $angka($total['order']) }}</td>
                                    <td class="angka" data-kolom="sudah">{{ $angka($total['sudah']) }}</td>
                                    <td class="angka" data-kolom="sisa">{{ $angka($total['sisa']) }}</td>
                                    <td class="kolom-progres">
                                        <div class="progres-mini">
                                            <span class="lacak"><span class="isi" style="width: {{ $lebar($total['sudah'], $total['order']) }}%"></span></span>
                                            <span class="persen-mini" data-kolom="persen">{{ $total['order'] > 0 ? $teksPersen($total['sudah'], $total['order']) . '%' : '–' }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center small text-muted">{{ $angka($jumlahSekolah) }} sekolah</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
