@extends('layouts.app')

@section('title', 'Kelola Proyek')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-layer-group text-primary"></i> Kelola Proyek</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Kelola Proyek</li>
                    </ol>
                </div>
            </div>
            @if (session('success'))
                <div class="alert alert-success my-2">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger my-2">{{ session('error') }}</div>
            @endif
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><i class="fas fa-list"></i> Daftar Proyek</h3>
                    <div class="card-tools ml-auto">
                        <a href="{{ route('proyek.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Tambah Proyek
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('proyek.index') }}" class="mb-3">
                        <div class="bg-light rounded p-2 d-flex flex-wrap align-items-end" style="gap:.75rem;">
                            <div>
                                <label class="mb-1 small" for="search">Pencarian</label>
                                <input type="text" id="search" name="search" class="form-control form-control-sm"
                                    value="{{ request('search') }}" placeholder="Kode, nama aplikasi, perusahaan">
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Tampilkan</button>
                                <a href="{{ route('proyek.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i> Reset</a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-sm">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-center" style="width:45px">No</th>
                                    <th>Kode</th>
                                    <th>Nama Aplikasi</th>
                                    <th>Perusahaan</th>
                                    <th>Periode</th>
                                    <th class="text-right">User</th>
                                    <th>Status</th>
                                    <th style="width:150px">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($proyeks as $proyek)
                                    <tr>
                                        <td class="text-center">{{ $loop->iteration }}</td>
                                        <td><code>{{ $proyek->kode }}</code></td>
                                        <td>
                                            @if ($logo = $proyek->logoUrl())
                                                <img src="{{ $logo }}" alt="" class="img-circle border mr-1" style="width:24px;height:24px;object-fit:contain;background:#fff">
                                            @else
                                                <i class="fas fa-circle mr-1" style="font-size:.6rem;vertical-align:middle;color:{{ $proyek->warna ?: '#3d9970' }}"></i>
                                            @endif
                                            {{ $proyek->nama_aplikasi }}
                                            @if ($tema = \App\Support\TemaSidebar::warna($proyek->tema_sidebar))
                                                <span class="badge ml-1" style="background:{{ $tema['latar_css'] }};color:{{ $tema['teks'] }};border:1px solid {{ $tema['aksen'] }}"
                                                    title="Tema sidebar">{{ $tema['nama'] }}</span>
                                            @else
                                                <span class="badge badge-light border ml-1" title="Tema sidebar">Tema bawaan</span>
                                            @endif
                                        </td>
                                        <td>{{ $proyek->nama_perusahaan }}</td>
                                        <td style="white-space:nowrap">
                                            {{ optional($proyek->tanggal_mulai)->format('d/m/Y') }} &ndash;
                                            @if ($proyek->tanggal_selesai)
                                                {{ $proyek->tanggal_selesai->format('d/m/Y') }}
                                            @else
                                                <span class="text-muted">belum ditentukan</span>
                                            @endif
                                        </td>
                                        <td class="text-right">{{ $proyek->users_count }}</td>
                                        <td>
                                            <span class="badge badge-{{ $proyek->status === 'aktif' ? 'success' : 'secondary' }}">
                                                {{ \App\Models\Proyek::STATUS[$proyek->status] ?? $proyek->status }}
                                            </span>
                                        </td>
                                        <td style="white-space:nowrap">
                                            <a href="{{ route('proyek.edit', $proyek) }}" class="btn btn-xs btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="{{ route('proyek.pilih') }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" name="proyek_id" value="{{ $proyek->id }}" class="btn btn-xs btn-outline-primary">
                                                    <i class="fas fa-sign-in-alt"></i> Masuk sebagai
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">Belum ada proyek.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
