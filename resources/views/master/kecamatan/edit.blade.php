@extends('layouts.app')

@section('title', 'Edit Kecamatan')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-map-marked-alt text-warning"></i> Edit Kecamatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('kecamatans.index') }}">Data Kecamatan</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card card-warning card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Form Kecamatan</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('kecamatans.update', $kecamatan->id) }}">
                                @csrf
                                @method('PUT')
                                <div class="form-group">
                                    <label>Kode Kecamatan</label>
                                    <input type="text" name="kode_kecamatan" class="form-control" value="{{ old('kode_kecamatan', $kecamatan->kode_kecamatan) }}" placeholder="Opsional">
                                    @error('kode_kecamatan')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                                <div class="form-group">
                                    <label>Nama Kecamatan <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_kecamatan" class="form-control" value="{{ old('nama_kecamatan', $kecamatan->nama_kecamatan) }}" required>
                                    @error('nama_kecamatan')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                                <div class="mt-3">
                                    <a href="{{ route('kecamatans.index') }}" class="btn btn-secondary">Batal</a>
                                    <button type="submit" class="btn btn-warning"><i class="fas fa-save"></i> Update</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

