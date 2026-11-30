@extends('layouts.app')

@section('title', 'Detail User')

@section('content')
<div class="content-wrapper">
    <!-- Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-user text-info"></i> Detail User
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('users.index') }}">User</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main -->
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">

                    <div class="card card-primary card-outline">
                        <div class="card-header bg-light">
                            <h3 class="card-title">
                                <i class="fas fa-id-card"></i> Informasi User
                            </h3>
                            <div class="card-tools">
                                @can('edit.users')
                                <a href="{{ route('users.edit', $user->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                @endcan
                                <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="row">
                                <!-- Kolom Kiri -->
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th width="35%">Nama Lengkap</th>
                                            <td>{{ $user->name ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Username</th>
                                            <td>{{ $user->username ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Email</th>
                                            <td>
                                                <a href="mailto:{{ $user->email }}">{{ $user->email }}</a>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Role</th>
                                            <td>
                                                @forelse ($user->roles as $role)
                                                    <span class="badge badge-info">{{ $role->name }}</span>
                                                @empty
                                                    <span class="text-muted">Tidak ada role</span>
                                                @endforelse
                                            </td>
                                        </tr>
                                    </table>
                                </div>

                                <!-- Kolom Kanan -->
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th width="35%">Dibuat Pada</th>
                                            <td>{{ $user->created_at ? $user->created_at->format('d/m/Y H:i') : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Diperbarui Pada</th>
                                            <td>{{ $user->updated_at ? $user->updated_at->format('d/m/Y H:i') : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Email Terverifikasi</th>
                                            <td>
                                                @if ($user->email_verified_at)
                                                    <span class="badge badge-success">Terverifikasi</span>
                                                    <small>({{ $user->email_verified_at->format('d/m/Y H:i') }})</small>
                                                @else
                                                    <span class="badge badge-secondary">Belum</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Status</th>
                                            <td>
                                                @if($user->status ?? true)
                                                    <span class="badge badge-success">Aktif</span>
                                                @else
                                                    <span class="badge badge-danger">Nonaktif</span>
                                                @endif
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer bg-light">
                            <div class="text-right">
                                <a href="{{ route('users.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                                @can('edit.users')
                                <a href="{{ route('users.edit', $user->id) }}" class="btn btn-warning">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                @endcan
                            </div>
                        </div>
                    </div> <!-- /.card -->

                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('css')
<style>
.card-primary.card-outline { border-top: 3px solid #007bff; box-shadow: 0 0 20px rgba(0,0,0,.06); }
.table th { background: #f8f9fa; vertical-align: middle; width: 35%; }
.table td { vertical-align: middle; }
.badge { font-size: 0.9rem; }
</style>
@endpush
