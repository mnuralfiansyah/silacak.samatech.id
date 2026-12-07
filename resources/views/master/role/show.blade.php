@extends('layouts.app')

@section('title', 'Detail Role')

@section('content')
@php
    /**
     * Kita akan kelompokkan permission role by task & action.
     * Mendukung dua pola penamaan permission:
     * - "action.task" (disarankan)
     * - "task.action"
     *
     * Variabel yang diharapkan dari controller:
     * - $role : Spatie\Permission\Models\Role (with('permissions'))
     * - $tasks: koleksi Task (->permissions relasi), opsional jika permission-mu berbasis Task
     * - $users: koleksi user yang memiliki role ini (opsional)
     */
    $known = ['view','create','edit','update','delete','destroy','export','import','approve','print','download','upload','archive','restore'];

    // Ambil semua permission name milik role (array)
    $rolePerms = $role->permissions->pluck('name')->toArray();

    // Kumpulkan semua actions yang muncul, untuk heading tabel (dinamis)
    $actions = collect();
    $taskRows = []; // task => ['actions' => [act => true/false], 'perms' => []]

    // Jika kamu pass $tasks (tiap task punya permissions), gunakan itu untuk urutan/kelompok rapi.
    if (isset($tasks)) {
        foreach ($tasks as $t) {
            // siapkan map awal
            $taskRows[$t->name] = [
                'label'   => str_replace('_', ' ', $t->name),
                'actions' => [],
                'perms'   => [], // permission names milik task
            ];

            foreach ($t->permissions as $p) {
                $nm = $p->name;
                $parts = explode('.', $nm);
                $act = $nm;
                if (count($parts) === 2) {
                    [$a,$b] = $parts;
                    if (in_array(strtolower($a), $known)) $act = strtolower($a);
                    elseif (in_array(strtolower($b), $known)) $act = strtolower($b);
                    elseif ($a === $t->name) $act = strtolower($b);
                    elseif ($b === $t->name) $act = strtolower($a);
                    else $act = strtolower($a);
                } else {
                    $act = strtolower($nm);
                }

                $taskRows[$t->name]['perms'][$act] = $nm; // simpan mapping act -> permission full name
                $taskRows[$t->name]['actions'][$act] = in_array($nm, $rolePerms); // role punya gak?
                $actions->push($act);
            }
        }
    } else {
        // fallback: tidak ada $tasks, kita coba estimasi task dari nama permission yang dimiliki role
        foreach ($rolePerms as $nm) {
            $parts = explode('.', $nm);
            $task = 'general';
            $act  = $nm;
            if (count($parts) === 2) {
                [$a,$b] = $parts;
                if (in_array(strtolower($a), $known)) { $act = strtolower($a); $task = $b; }
                else if (in_array(strtolower($b), $known)) { $act = strtolower($b); $task = $a; }
                else { $act = strtolower($a); $task = $b; }
            }

            if (!isset($taskRows[$task])) {
                $taskRows[$task] = [
                    'label'   => str_replace('_', ' ', $task),
                    'actions' => [],
                    'perms'   => [],
                ];
            }
            $taskRows[$task]['actions'][$act] = true;
            $taskRows[$task]['perms'][$act]   = $nm;
            $actions->push($act);
        }
    }

    // Susun header actions unik + urutan prioritas
    $actions = $actions->unique()->values();
    $priority = ['view','create','edit','update','delete','export','import','approve','print','download','upload','archive','restore'];
    $actions = $actions->sortBy(function($x) use ($priority){
        $i = array_search($x, $priority);
        return $i !== false ? $i : (100 + ord($x[0]));
    })->values();

    // Hitung ringkasan
    $totalTasks = count($taskRows);
    $totalPerms = count($rolePerms);
@endphp

<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-eye text-primary"></i> Detail Role
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Role</a></li>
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
                <!-- Detail Role -->
                <div class="col-lg-8">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-info-circle"></i> Informasi Role
                            </h3>
                            <div class="card-tools">
                                @if (\App\Support\RoleProyek::bolehKelola($role, auth()->user()))
                                @can('edit.roles')
                                <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                @endcan
                                @else
                                <span class="badge badge-secondary" title="{{ \App\Support\RoleProyek::PESAN_BAWAAN }}">Bawaan semua proyek</span>
                                @endif
                                <a href="{{ route('roles.index') }}" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-id-badge text-primary"></i> Nama Role</strong>
                                </div>
                                <div class="col-md-8">
                                    <h5 class="text-bold mb-0">{{ $role->name }}</h5>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-shield-alt text-info"></i> Guard</strong>
                                </div>
                                <div class="col-md-8">
                                    <span class="badge badge-info badge-lg">{{ $role->guard_name ?? 'web' }}</span>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-list-check text-success"></i> Ringkasan</strong>
                                </div>
                                <div class="col-md-8">
                                    <span class="badge badge-success mr-1">
                                        <i class="fas fa-table"></i> {{ $totalTasks }} task
                                    </span>
                                    <span class="badge badge-primary">
                                        <i class="fas fa-key"></i> {{ $totalPerms }} permission
                                    </span>
                                </div>
                            </div>

                            <hr class="my-4">

                            <!-- Tabel Task x Aksi -->
                            <div class="table-responsive perm-table-wrap">
                                <table class="table table-bordered table-hover perm-table">
                                    <thead class="thead-light sticky-head">
                                        <tr>
                                            <th style="min-width:280px">Task</th>
                                            @foreach($actions as $act)
                                                <th class="text-center align-middle" style="min-width:120px">
                                                    <span class="font-weight-bold">{{ strtoupper($act) }}</span>
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($taskRows as $taskName => $row)
                                            @php
                                                // hitung total checked di baris, untuk highlight
                                                $checkedCount = collect($row['actions'])->filter()->count();
                                                $totalCols    = count($row['actions']);
                                                $rowClass     = $checkedCount === 0 ? '' : ($checkedCount === $totalCols ? 'all-checked' : 'partial');
                                            @endphp
                                            <tr class="perm-row {{ $rowClass }}">
                                                <td>
                                                    <strong class="text-uppercase d-block text-truncate" title="{{ $row['label'] }}">
                                                        {{ $row['label'] }}
                                                    </strong>
                                                    <small class="text-muted">
                                                        {{ $checkedCount }} aksi dipunya dari {{ $totalCols }} aksi terdaftar
                                                    </small>
                                                </td>

                                                @foreach($actions as $act)
                                                    @php $has = isset($row['actions'][$act]) ? $row['actions'][$act] : false; @endphp
                                                    <td class="text-center align-middle">
                                                        @if(isset($row['perms'][$act]))
                                                            @if($has)
                                                                <span class="badge badge-success">
                                                                    <i class="fas fa-check"></i>
                                                                    <span class="d-none d-md-inline">{{ $act }}</span>
                                                                </span>
                                                            @else
                                                                <span class="text-muted">—</span>
                                                            @endif
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $actions->count() + 1 }}" class="text-center text-muted">
                                                    <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                    <p>Belum ada data task/permission untuk role ini.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Informasi Audit -->
                    <div class="card card-secondary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-history"></i> Informasi Audit Trail
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-clock text-success"></i> Tanggal Dibuat</strong>
                                </div>
                                <div class="col-md-8">
                                    <span class="text-muted">
                                        <i class="far fa-calendar-alt"></i>
                                        {{ optional($role->created_at)->format('d F Y') ?? '-' }}
                                        <i class="far fa-clock ml-2"></i>
                                        {{ optional($role->created_at)->format('H:i') ?? '-' }} WIB
                                    </span>
                                    @if($role->created_at)
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-history"></i>
                                        {{ $role->created_at->diffForHumans() }}
                                    </small>
                                    @endif
                                </div>
                            </div>

                            @if($role->updated_at && $role->updated_at != $role->created_at)
                            <hr>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-clock text-warning"></i> Tanggal Diubah</strong>
                                </div>
                                <div class="col-md-8">
                                    <span class="text-muted">
                                        <i class="far fa-calendar-alt"></i>
                                        {{ optional($role->updated_at)->format('d F Y') ?? '-' }}
                                        <i class="far fa-clock ml-2"></i>
                                        {{ optional($role->updated_at)->format('H:i') ?? '-' }} WIB
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-history"></i>
                                        {{ $role->updated_at->diffForHumans() }}
                                    </small>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="col-lg-4">
                    <!-- Aksi Cepat -->
                    <div class="card card-info card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-bolt"></i> Aksi Cepat
                            </h3>
                        </div>
                        <div class="card-body">
                            @php($bolehKelolaRole = \App\Support\RoleProyek::bolehKelola($role, auth()->user()))
                            @if ($bolehKelolaRole)
                            @can('edit.roles')
                            <a href="{{ route('roles.edit', $role->id) }}" class="btn btn-warning btn-block mb-2">
                                <i class="fas fa-edit"></i> Edit Role
                            </a>
                            @endcan
                            @endif

                            @if ($bolehKelolaRole && ! in_array($role->name, \App\Support\RoleProyek::BAWAAN, true))
                            @can('delete.roles')
                            <button type="button" class="btn btn-danger btn-block mb-2 btn-delete"
                                    data-id="{{ $role->id }}"
                                    data-name="{{ $role->name }}">
                                <i class="fas fa-trash"></i> Hapus Role
                            </button>

                            <form id="delete-form-{{ $role->id }}"
                                  action="{{ route('roles.destroy', $role->id) }}"
                                  method="POST" style="display:none;">
                                @csrf
                                @method('DELETE')
                            </form>
                            @endcan
                            @endif

                            <a href="{{ route('roles.index') }}" class="btn btn-secondary btn-block">
                                <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                            </a>
                        </div>
                    </div>

                    <!-- Ringkasan User (opsional) -->
                    @isset($users)
                    <div class="card card-success card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-users"></i> Pengguna dengan Role Ini
                            </h3>
                        </div>
                        <div class="card-body p-0">
                            @if($users->count())
                                <ul class="list-group list-group-flush">
                                    @foreach($users->take(8) as $u)
                                    <li class="list-group-item d-flex align-items-center">
                                        <i class="fas fa-user-circle mr-2 text-muted"></i>
                                        <span class="text-truncate" title="{{ $u->name }}">{{ $u->name }}</span>
                                        <small class="ml-auto text-muted">{{ $u->email }}</small>
                                    </li>
                                    @endforeach
                                </ul>
                                @if($users->count() > 8)
                                <div class="p-2 text-center">
                                    <span class="text-muted small">+ {{ $users->count() - 8 }} lainnya</span>
                                </div>
                                @endif
                            @else
                                <div class="p-3 text-center text-muted">
                                    Belum ada user dengan role ini.
                                </div>
                            @endif
                        </div>
                    </div>
                    @endisset
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('css')
<style>
    .card-primary.card-outline   { border-top: 3px solid #007bff; }
    .card-secondary.card-outline { border-top: 3px solid #6c757d; }
    .card-info.card-outline      { border-top: 3px solid #17a2b8; }
    .card-success.card-outline   { border-top: 3px solid #28a745; }
    .badge-lg { font-size: 1rem; padding: 0.5rem 0.75rem; }
    .text-bold { font-weight: 700; }

    .perm-table-wrap { max-height: calc(100vh - 420px); overflow: auto; }
    .sticky-head th { position: sticky; top: 0; z-index: 2; background: #f8f9fa; }
    .perm-table { table-layout: fixed; }
    .perm-table th, .perm-table td { vertical-align: middle; overflow: hidden; text-overflow: ellipsis; }

    /* highlight baris */
    .perm-row.all-checked { background: #f1fbf6; }
    .perm-row.partial     { background: #fffaf1; }
</style>
@endpush

@push('js')
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function(){
    // Hapus role
    $('.btn-delete').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');

        Swal.fire({
            title: 'Konfirmasi Hapus',
            html: `Yakin ingin menghapus role:<br><strong>${name}</strong>?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            reverseButtons: true,
            focusCancel: true
        }).then((res) => {
            if (res.isConfirmed) {
                Swal.fire({
                    title: 'Menghapus...',
                    text: 'Mohon tunggu sebentar',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading()
                });
                document.getElementById(`delete-form-${id}`).submit();
            }
        });
    });

    // flash
    @if(session('success'))
    Swal.fire({ icon:'success', title:'Berhasil!', text:'{{ session('success') }}', timer:3000, showConfirmButton:false, toast:true, position:'top-end' });
    @endif
    @if(session('error'))
    Swal.fire({ icon:'error', title:'Gagal!', text:'{{ session('error') }}' });
    @endif
});
</script>
@endpush
