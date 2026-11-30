@extends('layouts.app')

@section('title', 'Serah Terima BAST')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-file-signature text-primary"></i> Serah Terima BAST</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item active">Serah Terima BAST</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-list"></i> Daftar Serah Terima BAST</h3>
                    @can('create.basts')
                        <div class="card-tools">
                            <a href="{{ route('basts.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> Tambah BAST
                            </a>
                        </div>
                    @endcan
                </div>

                <div class="card-body">
                    <form method="GET" action="{{ route('basts.index') }}" class="mb-3">
                        <div class="row">
                            <div class="col-6 col-md-3">
                                <div class="form-group">
                                    <label for="tanggal_from">Tanggal Dari</label>
                                    <input type="date" id="tanggal_from" name="tanggal_from" value="{{ $filter['tanggal_from'] }}" class="form-control">
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="form-group">
                                    <label for="tanggal_to">Tanggal Sampai</label>
                                    <input type="date" id="tanggal_to" name="tanggal_to" value="{{ $filter['tanggal_to'] }}" class="form-control">
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <div class="form-group">
                                    <label for="per_page">Tampilkan</label>
                                    <select id="per_page" name="per_page" class="form-control" onchange="this.form.submit()">
                                        @foreach (\App\Http\Controllers\Outbound\BastController::PER_PAGE as $pilihan)
                                            <option value="{{ $pilihan }}" @selected($filter['per_page'] === $pilihan)>{{ $pilihan }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-6 col-md-auto d-flex align-items-end">
                                <div class="btn-group mb-3 w-100">
                                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
                                    <a href="{{ route('basts.index') }}" class="btn btn-default" title="Reset filter" aria-label="Reset filter"><i class="fas fa-redo"></i></a>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive tabel-bast">
                        <table class="table table-bordered table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 60px;">No</th>
                                    <th>Tanggal &amp; Jam Diserahkan</th>
                                    <th class="text-center" style="width: 150px;">Jumlah Sekolah</th>
                                    <th>Dokumen</th>
                                    <th class="text-center" style="width: 110px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($basts as $bast)
                                    <tr id="row-{{ $bast->id }}">
                                        <td>{{ $basts->firstItem() + $loop->index }}</td>
                                        <td>{{ $bast->tanggal_serah->format('d-m-Y') }}, {{ $bast->jam_singkat }} WIB</td>
                                        <td class="text-center font-weight-bold">{{ number_format($bast->customers_count, 0, ',', '.') }}</td>
                                        <td>
                                            @php $dokumen = $bast->dokumens->map->dataPratinjau()->values(); @endphp
                                            @if ($dokumen->isEmpty())
                                                <span class="text-muted">-</span>
                                            @else
                                                <button type="button" class="btn btn-link p-0 text-left btn-lihat-dokumen" data-dokumen="{{ $dokumen->toJson() }}">
                                                    <i class="far {{ $dokumen[0]['jenis'] === 'pdf' ? 'fa-file-pdf text-danger' : 'fa-file-image text-info' }} mr-1"></i>{{ $dokumen[0]['nama'] }}
                                                    @if ($dokumen->count() > 1)
                                                        <span class="badge badge-light border ml-1">+{{ $dokumen->count() - 1 }} file</span>
                                                    @endif
                                                </button>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group {{ $loop->remaining < 2 && $loop->count > 2 ? 'dropup' : '' }}">
                                                <button type="button" class="btn btn-primary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    Aksi
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <a class="dropdown-item" href="{{ route('basts.show', $bast->id) }}"><i class="fas fa-eye text-info mr-2"></i>Detail</a>
                                                    @can('edit.basts')
                                                        <a class="dropdown-item" href="{{ route('basts.edit', $bast->id) }}"><i class="fas fa-edit text-warning mr-2"></i>Edit</a>
                                                    @endcan
                                                    @can('delete.basts')
                                                        <div class="dropdown-divider"></div>
                                                        <button type="button" class="dropdown-item text-danger btn-delete"
                                                            data-id="{{ $bast->id }}"
                                                            data-name="{{ $bast->tanggal_serah->format('d-m-Y') }} ({{ $bast->customers_count }} sekolah)"
                                                            data-action="{{ route('basts.destroy', $bast->id) }}">
                                                            <i class="fas fa-trash mr-2"></i>Hapus
                                                        </button>
                                                    @endcan
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada data serah terima BAST.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="bg-light">
                                    <th colspan="2" class="text-right">Total Jumlah Sekolah</th>
                                    <th class="text-center">{{ number_format($totalSekolah, 0, ',', '.') }}</th>
                                    <th colspan="2"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if ($basts->hasPages())
                        <div class="d-flex flex-wrap justify-content-between align-items-center mt-3">
                            <small class="text-muted mb-2">Menampilkan {{ $basts->firstItem() }}–{{ $basts->lastItem() }} dari {{ $basts->total() }} data</small>
                            {{ $basts->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    @include('outbound.bast._dokumen')
</div>
@endsection

@push('css')
<style>
    .btn-lihat-dokumen { white-space: normal; overflow-wrap: anywhere; }
</style>
@endpush

@push('js')
<script src="{{ \URL::to('/') }}/plugins/sweetalert2/sweetalert2.all.min.js"></script>
<script>
    // Dokumen tiap BAST dibuka di jendela pratinjau; datanya dibaca sekali supaya PDF tidak diunduh ulang.
    $(document).on('click', '.btn-lihat-dokumen', function () {
        if (!this.dokumenBast) this.dokumenBast = JSON.parse(this.dataset.dokumen || '[]');
        window.BastDokumen.pratinjau(this.dokumenBast, 0);
    });

    $(document).on('click', '.btn-delete', async function () {
        const name = $(this).data('name');
        const action = $(this).data('action');

        const konfirmasi = await Swal.fire({
            title: 'Konfirmasi Hapus',
            html: 'Hapus serah terima BAST tanggal:<br><strong></strong>?',
            didOpen: (popup) => { popup.querySelector('strong').textContent = name; },
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            reverseButtons: true,
            focusCancel: true
        });
        if (!konfirmasi.isConfirmed) return;

        try {
            const res = await fetch(action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: new URLSearchParams({ '_method': 'DELETE' })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) {
                throw new Error(data.message || 'Gagal menghapus data.');
            }
            await Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 1500, showConfirmButton: false });
            window.location.reload();
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'Gagal', text: e.message });
        }
    });

    @if (session('success'))
        Swal.fire({ icon: 'success', title: 'Berhasil', text: @json(session('success')), timer: 2500, showConfirmButton: false });
    @endif
</script>
@endpush
