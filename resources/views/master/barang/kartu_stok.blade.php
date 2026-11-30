@extends('layouts.app')

@section('title', 'Kartu Stok - ' . $barang->nama_barang)

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-7">
                    <h1 class="m-0">
                        <i class="fas fa-clipboard-list text-primary"></i> Kartu Stok
                        <small class="d-block text-muted">{{ $barang->nama_barang }}</small>
                    </h1>
                </div>
                <div class="col-sm-5">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('barangs.index') }}">Barang</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('barangs.show', $barang->id) }}">{{ $barang->nama_barang }}</a></li>
                        <li class="breadcrumb-item active">Kartu Stok</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-12">
                    <div class="card card-outline card-primary">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                            <h3 class="card-title mb-2 mb-md-0">
                                <i class="fas fa-filter"></i> Filter
                            </h3>
                            <div>
                                <a href="{{ route('barangs.show', $barang->id) }}" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="{{ route('barangs.kartu_stok', $barang->id) }}" class="mb-3">
                                <div class="form-row">
                                    <div class="form-group col-md-3">
                                        <label for="gudang_id">Gudang</label>
                                        <select name="gudang_id" id="gudang_id" class="form-control select2">
                                            <option value="">Semua Gudang</option>
                                            @foreach($gudangs as $gudang)
                                                <option value="{{ $gudang->id }}" {{ ($filters['gudang_id'] ?? '') == $gudang->id ? 'selected' : '' }}>
                                                    {{ $gudang->nama_gudang ?? ('Gudang #' . $gudang->id) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="varian_id">Varian</label>
                                        <select name="varian_id" id="varian_id" class="form-control select2">
                                            <option value="">Semua Varian</option>
                                            @foreach($varians as $varian)
                                                <option value="{{ $varian->id }}" {{ ($filters['varian_id'] ?? '') == $varian->id ? 'selected' : '' }}>
                                                    {{ $varian->nama_varian }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="start_date">Tanggal Mulai</label>
                                        <input type="date" id="start_date" name="start_date" class="form-control" value="{{ $filters['start_date'] ?? '' }}">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="end_date">Tanggal Selesai</label>
                                        <input type="date" id="end_date" name="end_date" class="form-control" value="{{ $filters['end_date'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="d-flex align-items-center">
                                    <button type="submit" class="btn btn-primary mr-2">
                                        <i class="fas fa-search"></i> Terapkan
                                    </button>
                                    <a href="{{ route('barangs.kartu_stok', $barang->id) }}" class="btn btn-outline-secondary">
                                        <i class="fas fa-sync-alt"></i> Reset
                                    </a>
                                </div>
                            </form>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="info-box bg-light">
                                        <span class="info-box-icon text-success"><i class="fas fa-arrow-down"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Total Masuk</span>
                                            <span class="info-box-number text-success">{{ number_format($summary['total_in'] ?? 0) }} {{ $barang->satuan ?? '' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="info-box bg-light">
                                        <span class="info-box-icon text-danger"><i class="fas fa-arrow-up"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Total Keluar</span>
                                            <span class="info-box-number text-danger">{{ number_format($summary['total_out'] ?? 0) }} {{ $barang->satuan ?? '' }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="info-box bg-light">
                                        <span class="info-box-icon text-primary"><i class="fas fa-balance-scale"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Saldo Akhir</span>
                                            <span class="info-box-number">{{ number_format($summary['balance'] ?? 0) }} {{ $barang->satuan ?? '' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="min-width: 160px;">Tanggal</th>
                                            <th>Gudang</th>
                                            <th>Varian</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Saldo</th>
                                            <th>Satuan</th>
                                            <th>Referensi</th>
                                            <th>Keterangan</th>
                                            <th>Dibuat Oleh</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($stokEntries as $entry)
                                            <tr>
                                                <td>{{ optional($entry->created_at)->format('d M Y H:i') }}</td>
                                                <td>{{ optional($entry->gudang)->nama_gudang ?? '-' }}</td>
                                                <td>{{ optional($entry->varianBarang)->nama_varian ?? '-' }}</td>
                                                <td class="text-right {{ $entry->qty >= 0 ? 'text-success' : 'text-danger' }}">
                                                    {{ number_format($entry->qty) }}
                                                </td>
                                                <td class="text-right font-weight-bold">{{ number_format($entry->saldo) }}</td>
                                                <td>{{ $entry->satuan ?? $barang->satuan ?? '-' }}</td>
                                                <td>
                                                    @if($entry->ref_label)
                                                        <span class="d-block font-weight-bold">{{ $entry->ref_label }}</span>
                                                    @endif
                                                    @if($entry->ref_id)
                                                        <small class="text-muted">ID: {{ $entry->ref_id }}</small>
                                                    @endif
                                                    @unless($entry->ref_label || $entry->ref_id)
                                                        <span class="text-muted">-</span>
                                                    @endunless
                                                </td>
                                                <td>{{ $entry->keterangan ?? '-' }}</td>
                                                <td>{{ optional($entry->creator)->name ?? '-' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center text-muted">Belum ada data pergerakan stok untuk barang ini.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
