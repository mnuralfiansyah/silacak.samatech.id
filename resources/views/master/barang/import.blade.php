@extends('layouts.app')

@section('title', 'Import Barang')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-file-upload text-warning"></i> Import Barang</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('barangs.index') }}">Barang</a></li>
                        <li class="breadcrumb-item active">Import</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-warning card-outline">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Import dari Excel</h3>
                    <a href="{{ route('barangs.template') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-file-download"></i> Download Template
                    </a>
                </div>
                <div class="card-body">
                    <p class="mb-3">
                        Silakan unduh template terlebih dahulu. Isi kolom Barcode, Nama Barang, Satuan, dan Deskripsi tanpa mengubah nama kolom, kemudian unggah kembali file tersebut.
                    </p>
                    <p class="text-muted">Isi Satuan sesuai nama yang terdaftar di master Satuan Barang. Tambahkan satuan baru ke master sebelum mengimpor barang.</p>

                    @if(session('error'))
                        <div class="alert alert-danger" style="white-space: pre-line;">{{ session('error') }}</div>
                    @endif

                    <form action="{{ route('barangs.import.submit') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label>Pilih File Excel (.xlsx/.xls/.csv)</label>
                            <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".xlsx,.xls,.csv" required>
                            @error('file')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
                        </div>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-file-upload"></i> Import
                        </button>
                        <a href="{{ route('barangs.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
