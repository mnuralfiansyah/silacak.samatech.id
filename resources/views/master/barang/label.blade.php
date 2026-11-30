@extends('layouts.app')

@section('title', 'Cetak Label Barang')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-qrcode text-primary"></i> Cetak Label: {{ $barang->nama_barang }}</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('barangs.index') }}">Data Barang</a></li>
                        <li class="breadcrumb-item active">Cetak Label</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-cog"></i> Konfigurasi Label</h3></div>
                <div class="card-body">
                    <form method="GET" action="{{ route('barangs.barcode', $barang->id) }}" target="_blank">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Lebar (mm)</label>
                                    <input type="number" min="10" class="form-control" name="width_mm" value="{{ $defaults['width_mm'] }}" readonly>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Tinggi (mm)</label>
                                    <input type="number" min="10" class="form-control" name="height_mm" value="{{ $defaults['height_mm'] }}" readonly>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Jumlah per Baris</label>
                                    <input type="number" min="1" class="form-control" name="per_row" value="{{ $defaults['per_row'] }}" readonly>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Jumlah Label (opsional)</label>
                                    <input type="number" min="1" class="form-control" name="copies" value="{{ $defaults['copies'] }}">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('barangs.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-print"></i> Cetak</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

