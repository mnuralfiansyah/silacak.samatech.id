@extends('layouts.app')

@section('title', 'Edit Kota')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-city text-warning"></i> Edit Kota</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('kotas.index') }}">Data Kota</a></li>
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
                            <h3 class="card-title">Form Kota</h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('kotas.update', $kota->id) }}">
                                @csrf
                                @method('PUT')
                                <div class="form-group">
                                    <label>Kode Kota</label>
                                    <input type="text" name="kode_kota" class="form-control" value="{{ old('kode_kota', $kota->kode_kota) }}" placeholder="Opsional">
                                    @error('kode_kota')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                                <div class="form-group">
                                    <label>Nama Kota <span class="text-danger">*</span></label>
                                    <input type="text" name="nama_kota" class="form-control" value="{{ old('nama_kota', $kota->nama_kota) }}" required>
                                    @error('nama_kota')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                                <div class="mt-3">
                                    <a href="{{ route('kotas.index') }}" class="btn btn-secondary">Batal</a>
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

