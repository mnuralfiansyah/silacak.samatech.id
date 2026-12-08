@extends('layouts.app')

@section('report_lightweight_assets', '1')

@section('title', 'Sorting per Sekolah')

@push('css')
    @include('reporting.laporan_sorting.partials.gaya')
    <style>
        .tab-status { display: flex; flex-wrap: wrap; gap: .4rem; }
        .tab-status a { display: inline-flex; align-items: center; gap: .45rem; padding: .35rem .8rem; border: 1px solid #ced4da; border-radius: 999px; background: #fff; color: #495057; font-size: .875rem; font-weight: 600; }
        .tab-status a:hover { text-decoration: none; border-color: #6c757d; color: #212529; }
        .tab-status a .jumlah { padding: 0 .45rem; border-radius: 999px; background: #e9ecef; font-variant-numeric: tabular-nums; }
        .tab-status a.aktif { border-color: #007bff; background: #007bff; color: #fff; }
        .tab-status a.aktif .jumlah { background: rgba(255, 255, 255, .25); }
        .tab-status a .titik { width: .55rem; height: .55rem; border-radius: 50%; }
        .tab-status a .titik-tidak { background: #adb5bd; }
        .tab-status a.nol { opacity: .55; }

        .tabel-sekolah-bungkus { max-height: 70vh; overflow: auto; border: 1px solid #dee2e6; }
        .tabel-sekolah { border-collapse: separate; border-spacing: 0; font-size: .875rem; }
        .tabel-sekolah.table-bordered { border: 0; }
        .tabel-sekolah.table-bordered th, .tabel-sekolah.table-bordered td { border-width: 0 1px 1px 0; vertical-align: middle; }
        .tabel-sekolah thead th { position: sticky; top: 0; z-index: 2; background: #f4f6f9; text-align: center; white-space: nowrap; border-bottom-width: 2px; }
        .tabel-sekolah thead th.kolom-pilih { background: #dbeafe; color: #0a4596; box-shadow: inset 0 3px 0 #007bff; }
        .tabel-sekolah td.kolom-pilih { box-shadow: inset 2px 0 0 #007bff, inset -2px 0 0 #007bff; }
        .tabel-sekolah .kolom-no { width: 40px; }
        .tabel-sekolah .kolom-sekolah { min-width: 210px; }
        .tabel-sekolah .angka { font-variant-numeric: tabular-nums; white-space: nowrap; text-align: center; }
        .tabel-sekolah .sel { min-width: 120px; text-align: center; }
        .tabel-sekolah .sel-angka { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .tabel-sekolah .sel-batang { height: 5px; margin: .25rem auto .2rem; max-width: 105px; overflow: hidden; border-radius: 3px; background: rgba(0, 0, 0, .1); }
        .tabel-sekolah .sel-batang span { display: block; height: 100%; background: rgba(0, 0, 0, .45); }
        .tabel-sekolah .sel-lengkap .sel-batang span { background: #1c7430; }
        .tabel-sekolah .sel-sebagian .sel-batang span { background: #b07800; }
        .tabel-sekolah .sel-ket { font-size: .75rem; font-weight: 600; }
        .tabel-sekolah .sel-lengkap .sel-ket { color: #155724; }
        .tabel-sekolah .sel-sebagian .sel-ket { color: #856404; }
        .tabel-sekolah .sel-belum .sel-ket { color: #721c24; }
        .tabel-sekolah .sel-tidak .sel-ket { color: #6c757d; font-weight: 400; }
        .tabel-sekolah .catatan-lebih { color: #c81e1e; font-size: .72rem; font-weight: 600; }
        .tabel-sekolah .kolom-total { min-width: 130px; font-weight: 600; }
        .tabel-sekolah tfoot td { position: sticky; bottom: 0; z-index: 1; background: #e9ecef; font-weight: 700; border-top: 2px solid #adb5bd; }
    </style>
@endpush

@section('content')
@php
    $layanan = \App\Services\LaporanSortingService::class;
    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $teksPersen = fn (int $bagian, int $semua) => $layanan::teksPersen($bagian, $semua);
    // Kelompok proyek ini: paket BAST di proyek seragam, atau kategori proyek itu sendiri.
    $paketList = array_map(fn (array $p) => $p['judul'], $daftarPaket);
    $kategoriPilih = str_starts_with($barang, 'kategori:') ? substr($barang, 9) : null;
    $paketPilih = str_starts_with($barang, 'paket:') ? substr($barang, 6) : null;
    $labelBarang = $kategoriPilih ?? ($paketPilih !== null ? ($paketList[$paketPilih] ?? $paketPilih) : 'semua barang');
    $urlStatus = fn (string $s) => route('laporan_sorting.sekolah', array_filter([
        'search' => $cari,
        'kota_id' => $kotaId ?: null,
        'barang' => $barang,
        'status' => $s,
    ]));
    // Isi satu sel: sudah disortir / order, batang, lalu sisa atau "Lengkap".
    $sel = function (array $a) use ($angka, $layanan) {
        if ($a['order'] === 0) {
            $lebih = $a['lebih'] > 0 ? '<div class="catatan-lebih">disortir ' . $angka($a['lebih']) . ', tidak ada di order</div>' : '';

            return '<div class="sel-angka text-muted">–</div><div class="sel-ket">Tidak memesan</div>' . $lebih;
        }
        $ket = $a['sisa'] === 0 ? '<i class="fas fa-check"></i> Lengkap' : 'Sisa ' . $angka($a['sisa']);
        $lebih = $a['lebih'] > 0 ? '<div class="catatan-lebih">sorting lebih ' . $angka($a['lebih']) . '</div>' : '';

        return '<div class="sel-angka"><b>' . $angka($a['sudah']) . '</b> / ' . $angka($a['order']) . '</div>'
            . '<div class="sel-batang"><span style="width: ' . $layanan::lebar($a['sudah'], $a['order']) . '%"></span></div>'
            . '<div class="sel-ket">' . $ket . '</div>' . $lebih;
    };
    $kosongKategori = ['order' => 0, 'sorting' => 0, 'sudah' => 0, 'sisa' => 0, 'lebih' => 0, 'status' => $layanan::TIDAK];
    $jumlahKolom = 4 + count($paketList) + ($kategoriPilih !== null ? 1 : 0);
@endphp
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-7">
                    <h1 class="m-0"><i class="fas fa-school text-primary"></i> Sorting per Sekolah</h1>
                </div>
                <div class="col-sm-5">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item">Laporan Sorting</li>
                        <li class="breadcrumb-item active">Sekolah</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-body">
                    <form method="GET" action="{{ route('laporan_sorting.sekolah') }}" class="filter-baris mb-3">
                        <div class="kolom-lebar">
                            <label class="mb-1 small" for="filter-cari">Cari Sekolah</label>
                            <input type="text" name="search" id="filter-cari" value="{{ $cari }}" class="form-control form-control-sm" placeholder="Ketik nama sekolah">
                        </div>
                        <div class="kolom">
                            <label class="mb-1 small" for="filter-kota">Kabupaten / Kota</label>
                            <select name="kota_id" id="filter-kota" class="form-control form-control-sm">
                                <option value="">Semua</option>
                                @foreach ($kotas as $kota)
                                    <option value="{{ $kota->id }}" @selected($kotaId === (int) $kota->id)>{{ $kota->nama_kota }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="kolom-lebar">
                            <label class="mb-1 small" for="filter-barang">Barang</label>
                            <select name="barang" id="filter-barang" class="form-control form-control-sm">
                                <option value="">Semua barang</option>
                                <optgroup label="{{ $paketBast ? 'Paket' : 'Kelompok' }}">
                                    @foreach ($paketList as $kunci => $judul)
                                        <option value="paket:{{ $kunci }}" @selected($barang === 'paket:' . $kunci)>{{ $judul }}</option>
                                    @endforeach
                                </optgroup>
                                @foreach ($pilihanKategori as $kunci => $daftar)
                                    {{-- Kelompok kategori sendiri yang isinya hanya kategori itu sudah ada di atas. --}}
                                    @continue(($daftarPaket[$kunci]['sendiri'] ?? false) && count($daftar) === 1 && mb_strtolower($daftar[0]) === mb_strtolower($paketList[$kunci] ?? ""))
                                    <optgroup label="Kategori · {{ $paketList[$kunci] ?? $kunci }}">
                                        @foreach ($daftar as $nama)
                                            <option value="kategori:{{ $nama }}" @selected($barang === 'kategori:' . $nama)>{{ $nama }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                        @if ($status !== '')
                            <input type="hidden" name="status" value="{{ $status }}">
                        @endif
                        <div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Tampilkan</button>
                            <a href="{{ route('laporan_sorting.sekolah') }}" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i> Reset</a>
                        </div>
                    </form>

                    <div class="small text-muted mb-2">Status sorting <b class="text-dark">{{ $labelBarang }}</b> di setiap sekolah:</div>
                    <div class="tab-status" data-tab-status>
                        <a href="{{ $urlStatus('') }}" class="{{ $status === '' ? 'aktif' : '' }}" data-status="">Semua <span class="jumlah">{{ $angka($jumlahSekolah) }}</span></a>
                        @foreach ($layanan::STATUS as $s => $label)
                            @continue($s === $layanan::TIDAK && $jumlahStatus[$s] === 0 && $status !== $s)
                            <a href="{{ $urlStatus($s) }}" class="{{ $status === $s ? 'aktif' : '' }} {{ $jumlahStatus[$s] === 0 ? 'nol' : '' }}" data-status="{{ $s }}">
                                <span class="titik titik-{{ $s }}"></span>{{ $label }} <span class="jumlah">{{ $angka($jumlahStatus[$s]) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Menampilkan {{ $angka($baris->count()) }} dari {{ $angka($jumlahSekolah) }} sekolah</h3>
                </div>
                <div class="card-body">
                    <div class="keterangan-status mb-2">
                        <span><span class="kotak sel-lengkap"></span> <b>Lengkap</b> = semua barang dan ukuran sudah disortir</span>
                        <span><span class="kotak sel-sebagian"></span> <b>Sebagian</b> = sudah mulai, masih ada sisa</span>
                        <span><span class="kotak sel-belum"></span> <b>Belum</b> = belum ada yang disortir</span>
                        <span class="text-muted">Angka: <b>sudah disortir / order</b> (pcs)</span>
                    </div>
                    <div class="tabel-sekolah-bungkus">
                        <table class="table table-bordered table-sm tabel-sekolah mb-0">
                            <thead>
                                <tr>
                                    <th class="kolom-no">No</th>
                                    <th class="kolom-sekolah">Nama Sekolah</th>
                                    <th>Siswa</th>
                                    @if ($kategoriPilih !== null)
                                        <th class="kolom-pilih"><i class="fas fa-filter mr-1"></i>{{ $kategoriPilih }}</th>
                                    @endif
                                    @foreach ($paketList as $kunci => $judul)
                                        <th class="{{ $paketPilih === $kunci ? 'kolom-pilih' : '' }}"><i class="{{ $daftarPaket[$kunci]['ikon'] }} mr-1"></i>{{ $judul }}</th>
                                    @endforeach
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($baris as $nomor => $row)
                                    <tr data-sekolah="{{ $row['sekolah'] }}">
                                        <td class="angka">{{ $nomor + 1 }}</td>
                                        <td class="kolom-sekolah">
                                            {{ $row['sekolah'] }}
                                            @if ($row['kota'])<div class="small text-muted">{{ $row['kota'] }}</div>@endif
                                        </td>
                                        <td class="angka">{{ $angka($row['siswa']) }}</td>
                                        @if ($kategoriPilih !== null)
                                            @php $k = $row['kategori'][$kategoriPilih] ?? $kosongKategori; @endphp
                                            <td class="sel sel-{{ $k['status'] }} kolom-pilih" data-kolom="kategori">{!! $sel($k) !!}</td>
                                        @endif
                                        @foreach ($paketList as $kunci => $judul)
                                            @php $p = $row['paket'][$kunci] ?? $kosongKategori; @endphp
                                            <td class="sel sel-{{ $p['status'] }} {{ $paketPilih === $kunci ? 'kolom-pilih' : '' }}" data-kolom="{{ $kunci }}">{!! $sel($p) !!}</td>
                                        @endforeach
                                        <td class="kolom-total text-center" data-kolom="total">
                                            @if ($row['total']['order'] > 0)
                                                {{ $teksPersen($row['total']['sudah'], $row['total']['order']) }}%
                                                <div class="small {{ $row['total']['sisa'] > 0 ? 'text-danger' : 'text-success' }}">{{ $row['total']['sisa'] > 0 ? 'sisa ' . $angka($row['total']['sisa']) . ' pcs' : 'lengkap' }}</div>
                                            @else
                                                <span class="text-muted">–</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $jumlahKolom }}" class="text-center text-muted py-4">
                                            Tidak ada sekolah yang cocok dengan filter.
                                            <a href="{{ route('laporan_sorting.sekolah') }}">Hapus semua filter</a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($baris->isNotEmpty())
                                @php
                                    $jumlahPaket = fn (string $kunci, string $kolom) => (int) $baris->sum(fn ($row) => $row['paket'][$kunci][$kolom] ?? 0);
                                    $jumlahKategori = fn (string $kolom) => (int) $baris->sum(fn ($row) => $row['kategori'][$kategoriPilih][$kolom] ?? 0);
                                    $totalSudah = (int) $baris->sum('total.sudah');
                                    $totalOrder = (int) $baris->sum('total.order');
                                @endphp
                                <tfoot>
                                    <tr>
                                        <td colspan="2" class="text-right">Jumlah</td>
                                        <td class="angka">{{ $angka($baris->sum('siswa')) }}</td>
                                        @if ($kategoriPilih !== null)
                                            <td class="angka" data-kolom="kategori">{{ $angka($jumlahKategori('sudah')) }} / {{ $angka($jumlahKategori('order')) }}<div class="small">sisa {{ $angka($jumlahKategori('sisa')) }}</div></td>
                                        @endif
                                        @foreach ($paketList as $kunci => $judul)
                                            <td class="angka" data-kolom="{{ $kunci }}">{{ $angka($jumlahPaket($kunci, 'sudah')) }} / {{ $angka($jumlahPaket($kunci, 'order')) }}<div class="small">sisa {{ $angka($jumlahPaket($kunci, 'sisa')) }}</div></td>
                                        @endforeach
                                        <td class="angka" data-kolom="total">{{ $totalOrder > 0 ? $teksPersen($totalSudah, $totalOrder) . '%' : '–' }}<div class="small">sisa {{ $angka($baris->sum('total.sisa')) }}</div></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
