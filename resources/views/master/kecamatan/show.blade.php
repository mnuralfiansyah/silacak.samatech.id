@extends('layouts.app')

@section('title', 'Detail Kecamatan')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-map-marked-alt text-info"></i> Detail Kecamatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('kecamatans.index') }}">Data Kecamatan</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card card-info card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Informasi Kecamatan</h3>
                        </div>
                        <div class="card-body">
                            <dl class="row">
                                <dt class="col-sm-4">Kode Kecamatan</dt>
                                <dd class="col-sm-8">{{ $kecamatan->kode_kecamatan ?? '-' }}</dd>

                                <dt class="col-sm-4">Nama Kecamatan</dt>
                                <dd class="col-sm-8">{{ $kecamatan->nama_kecamatan ?? '-' }}</dd>

                                <dt class="col-sm-4">Dibuat</dt>
                                <dd class="col-sm-8">{{ optional($kecamatan->created_at)->format('d/m/Y H:i') }}</dd>

                                <dt class="col-sm-4">Diubah</dt>
                                <dd class="col-sm-8">{{ optional($kecamatan->updated_at)->format('d/m/Y H:i') }}</dd>
                            </dl>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card card-secondary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Aksi</h3>
                        </div>
                        <div class="card-body">
                            <a href="{{ route('kecamatans.index') }}" class="btn btn-secondary btn-block"><i class="fas fa-arrow-left"></i> Kembali</a>
                            @can('edit.kecamatans')
                            <a href="{{ route('kecamatans.edit', $kecamatan->id) }}" class="btn btn-warning btn-block"><i class="fas fa-edit"></i> Edit</a>
                            @endcan
                            @can('delete.kecamatans')
                            <form method="POST" action="{{ route('kecamatans.destroy', $kecamatan->id) }}" onsubmit="return confirm('Yakin hapus kecamatan ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-block"><i class="fas fa-trash"></i> Hapus</button>
                            </form>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

