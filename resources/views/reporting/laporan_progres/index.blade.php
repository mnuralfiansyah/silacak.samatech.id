@extends('layouts.app')

@section('report_lightweight_assets', '1')

@section('title', 'Laporan Progres')

@section('content')
@php
    // $daftarKelompok dari controller: kelompok barang proyek ini ditambah Total.
    $daftarWarna = \App\Services\LaporanProgresService::WARNA;
    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    // Tombol warna memilih warna itu, atau melepasnya bila sudah terpilih.
    // Pencarian, kabupaten/kota, dan filter warna kelompok lain tetap dibawa.
    $tautanWarna = function (string $kelompok, ?string $warna) use ($filterWarna, $cari, $kotaId) {
        $filter = $filterWarna;
        if ($warna === null || ($filter[$kelompok] ?? null) === $warna) {
            unset($filter[$kelompok]);
        } else {
            $filter[$kelompok] = $warna;
        }

        return route('laporan_progres.index', array_filter([
            'search' => $cari,
            'kota_id' => $kotaId ?: null,
            'warna' => $filter,
        ]));
    };
    $adaTertukar = $baris->contains(fn (array $row) => collect($row['kelompok'])->contains('tertukar', true));
@endphp
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-tasks text-primary"></i> Laporan Progres</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Laporan Progres</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-filter"></i> Filter</h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('laporan_progres.index') }}" class="mb-3">
                        @foreach ($filterWarna as $kelompok => $warna)
                            <input type="hidden" name="warna[{{ $kelompok }}]" value="{{ $warna }}">
                        @endforeach
                        <div class="d-flex flex-wrap align-items-end" style="gap:.75rem;">
                            <div style="min-width:260px;">
                                <label class="mb-1 small">Cari Sekolah</label>
                                <input type="text" name="search" value="{{ $cari }}" class="form-control form-control-sm" placeholder="Ketik nama sekolah">
                            </div>
                            <div style="min-width:220px;">
                                <label class="mb-1 small">Kabupaten / Kota</label>
                                <select name="kota_id" class="form-control form-control-sm">
                                    <option value="">Semua</option>
                                    @foreach ($kotas as $kota)
                                        <option value="{{ $kota->id }}" @selected($kotaId === (int) $kota->id)>{{ $kota->nama_kota }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Tampilkan</button>
                                <a href="{{ route('laporan_progres.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i> Reset</a>
                            </div>
                        </div>
                    </form>

                    <div class="small text-muted mb-2">Filter warna: klik salah satu warna untuk menyaring. Angka di kanan = jumlah sekolah.</div>
                    <div class="row">
                        @foreach ($daftarKelompok as $kelompok => $judul)
                            @php $terpilih = $filterWarna[$kelompok] ?? null; @endphp
                            <div class="col-6 col-md mb-2">
                                <div class="font-weight-bold mb-1">{{ $judul }}</div>
                                <a href="{{ $tautanWarna($kelompok, null) }}" class="pilih-warna {{ $terpilih === null ? 'aktif' : '' }}">
                                    <span>@if ($terpilih === null)<i class="fas fa-check"></i> @endif Semua</span>
                                    <span class="jumlah">{{ $angka($jumlahWarna[$kelompok]['semua']) }}</span>
                                </a>
                                @foreach ($daftarWarna as $warna => $label)
                                    <a href="{{ $tautanWarna($kelompok, $warna) }}" class="pilih-warna pilih-{{ $warna }} {{ $terpilih === $warna ? 'aktif' : '' }}">
                                        <span>@if ($terpilih === $warna)<i class="fas fa-check"></i> @endif {{ $label }}</span>
                                        <span class="jumlah">{{ $angka($jumlahWarna[$kelompok][$warna]) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Menampilkan {{ $angka($baris->count()) }} dari {{ $angka($jumlahSekolah) }} sekolah</h3>
                </div>
                <div class="card-body">
                    <div class="keterangan-warna mb-1">
                        <span><span class="kotak sel-merah"></span> <b>Merah</b> = belum disortir dan belum ada surat jalan</span>
                        <span><span class="kotak sel-kuning"></span> <b>Kuning</b> = sudah mulai disortir, tapi order, sorting, dan SJ belum sama</span>
                        <span><span class="kotak"></span> <b>Putih</b> = order, sorting, dan SJ sudah sama</span>
                        @if ($adaTertukar)
                            <span><i class="fas fa-exclamation-circle text-danger"></i> = jumlahnya sama, tapi ada ukuran/barang yang tidak sesuai order</span>
                        @endif
                    </div>
                    <div class="small text-muted mb-2">
                        Sorting = qty di Sorting Barang. SJ = qty yang sudah dibuatkan Surat Jalan Customer.
                        Semua dihitung tanpa melihat status verifikasi.
                    </div>

                    <div class="tabel-progres">
                        <table class="table table-bordered table-hover table-sm table-progres mb-0">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="kolom-no">No</th>
                                    <th rowspan="2" class="kolom-sekolah akhir-kelompok">Nama Sekolah</th>
                                    @foreach ($daftarKelompok as $judul)
                                        <th colspan="3" class="akhir-kelompok">{{ $judul }}</th>
                                    @endforeach
                                </tr>
                                <tr>
                                    @foreach ($daftarKelompok as $judul)
                                        <th>Order</th>
                                        <th>Sorting</th>
                                        <th class="akhir-kelompok">SJ</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($baris as $nomor => $row)
                                    <tr>
                                        <td class="angka">{{ $nomor + 1 }}</td>
                                        <td class="kolom-sekolah akhir-kelompok">
                                            {{ $row['sekolah'] }}
                                            @if ($row['kota'])
                                                <div class="small text-muted">{{ $row['kota'] }}</div>
                                            @endif
                                        </td>
                                        @foreach ($daftarKelompok as $kelompok => $judul)
                                            @php
                                                $sel = $row['kelompok'][$kelompok] ?? ['order' => 0, 'sorting' => 0, 'sj' => 0, 'warna' => \App\Services\LaporanProgresService::PUTIH, 'tertukar' => false];
                                                $kelas = 'angka sel-' . $sel['warna'] . ($kelompok === \App\Services\LaporanProgresService::TOTAL ? ' kolom-total' : '');
                                            @endphp
                                            <td class="{{ $kelas }}">{{ $angka($sel['order']) }}</td>
                                            <td class="{{ $kelas }}">{{ $angka($sel['sorting']) }}@if ($sel['tertukar']) <i class="fas fa-exclamation-circle text-danger" title="Jumlahnya sama, tapi ada ukuran/barang yang tidak sesuai order"></i>@endif</td>
                                            <td class="{{ $kelas }} akhir-kelompok">{{ $angka($sel['sj']) }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ 2 + 3 * count($daftarKelompok) }}" class="text-center text-muted py-4">
                                            Tidak ada sekolah yang cocok dengan filter.
                                            <a href="{{ route('laporan_progres.index') }}">Hapus semua filter</a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($baris->isNotEmpty())
                                <tfoot>
                                    <tr>
                                        <td colspan="2" class="text-right akhir-kelompok">Jumlah</td>
                                        @foreach ($daftarKelompok as $kelompok => $judul)
                                            <td class="angka">{{ $angka($baris->sum('kelompok.' . $kelompok . '.order')) }}</td>
                                            <td class="angka">{{ $angka($baris->sum('kelompok.' . $kelompok . '.sorting')) }}</td>
                                            <td class="angka akhir-kelompok">{{ $angka($baris->sum('kelompok.' . $kelompok . '.sj')) }}</td>
                                        @endforeach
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

@push('css')
<style>
    .pilih-warna {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: .2rem .5rem;
        margin-bottom: .25rem;
        border: 1px solid #ced4da;
        border-radius: .25rem;
        background: #fff;
        color: #495057;
        font-size: .875rem;
    }
    .pilih-warna:hover { color: #212529; text-decoration: none; border-color: #6c757d; }
    .pilih-warna .jumlah { font-weight: 600; }
    .pilih-warna.pilih-merah { background: #f5c6cb; color: #721c24; }
    .pilih-warna.pilih-kuning { background: #ffeeba; color: #856404; }
    .pilih-warna.aktif { border-color: #007bff; box-shadow: 0 0 0 .1rem #007bff; font-weight: 600; }

    .keterangan-warna { display: flex; flex-wrap: wrap; gap: .25rem 1.25rem; font-size: .875rem; }
    .keterangan-warna .kotak {
        display: inline-block;
        width: 1rem;
        height: 1rem;
        vertical-align: -.15rem;
        border: 1px solid #adb5bd;
        border-radius: 2px;
        background: #fff;
    }

    /* Tabel bergulir sendiri supaya judul kolom dan baris jumlah selalu terlihat. */
    .tabel-progres { max-height: 70vh; overflow: auto; border: 1px solid #dee2e6; }
    .table-progres { border-collapse: separate; border-spacing: 0; font-size: .875rem; }
    .table-progres.table-bordered { border: 0; }
    .table-progres.table-bordered th,
    .table-progres.table-bordered td { border-width: 0 1px 1px 0; vertical-align: middle; }
    .table-progres thead th { position: sticky; z-index: 2; background: #f4f6f9; text-align: center; white-space: nowrap; }
    .table-progres thead tr:first-child th { top: 0; height: 2rem; }
    .table-progres thead tr:nth-child(2) th { top: 2rem; }
    .table-progres thead tr:nth-child(2) th,
    .table-progres thead th[rowspan] { border-bottom-width: 2px; }
    .table-progres .akhir-kelompok { border-right: 2px solid #adb5bd !important; }
    .table-progres tr > :last-child { border-right-width: 0 !important; }
    .table-progres .kolom-no { width: 40px; }
    .table-progres .kolom-sekolah { min-width: 200px; }
    .table-progres .angka { text-align: center; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .table-progres .kolom-total { font-weight: 600; }
    .table-progres td.sel-merah, .keterangan-warna .sel-merah { background-color: #f5c6cb; }
    .table-progres td.sel-kuning, .keterangan-warna .sel-kuning { background-color: #ffeeba; }
    .table-progres tfoot td { position: sticky; bottom: 0; z-index: 1; background: #e9ecef; font-weight: 700; border-top: 2px solid #adb5bd; }
</style>
@endpush
