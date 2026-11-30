@extends('layouts.app')

@section('title', 'Detail Kota')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-city text-info"></i> Detail Kota</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('kotas.index') }}">Data Kota</a></li>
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
                            <h3 class="card-title">Informasi Kota</h3>
                        </div>
                        <div class="card-body">
                            <dl class="row">
                                <dt class="col-sm-4">Kode Kota</dt>
                                <dd class="col-sm-8">{{ $kota->kode_kota ?? '-' }}</dd>

                                <dt class="col-sm-4">Nama Kota</dt>
                                <dd class="col-sm-8">{{ $kota->nama_kota ?? '-' }}</dd>

                                <dt class="col-sm-4">Dibuat</dt>
                                <dd class="col-sm-8">{{ optional($kota->created_at)->format('d/m/Y H:i') }}</dd>

                                <dt class="col-sm-4">Diubah</dt>
                                <dd class="col-sm-8">{{ optional($kota->updated_at)->format('d/m/Y H:i') }}</dd>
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
                            <a href="{{ route('kotas.index') }}" class="btn btn-secondary btn-block"><i class="fas fa-arrow-left"></i> Kembali</a>
                            @can('edit.kotas')
                            <a href="{{ route('kotas.edit', $kota->id) }}" class="btn btn-warning btn-block"><i class="fas fa-edit"></i> Edit</a>
                            @endcan
                            @can('delete.kotas')
                            <form method="POST" action="{{ route('kotas.destroy', $kota->id) }}" onsubmit="return confirm('Yakin hapus kota ini?');">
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

