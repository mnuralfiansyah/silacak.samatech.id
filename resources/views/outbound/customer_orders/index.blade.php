@extends('layouts.app')

@section('title', 'Order Sekolah')

@push('css')
<style>
  .card-primary.card-outline { border-top: 3px solid #007bff; }
  .table-responsive, .card-body { overflow: visible !important; }
  .dropdown-menu { font-size: .9rem; z-index: 1050 !important; }
  .dropdown-item { padding: .5rem 1rem; cursor: pointer; }
  .dropdown-item:hover { background: #f8f9fa; }
  .dropdown-item i { width: 20px; margin-right: 5px; }

  /* Nomor order */
  .order-nomor { font-weight: 600; color: #007bff; font-size: .85rem; }

  /* Sekolah cell */
  .sekolah-name { font-weight: 500; display: block; }
  .sekolah-type { font-size: .75rem; color: #6c757d; }

  /* Siswa cell */
  .siswa-total { font-weight: 500; display: block; text-align: right; }
  .siswa-detail { font-size: .72rem; color: #6c757d; white-space: nowrap; }

  /* Status verifikasi cell */
  .verif-col { display: flex; flex-direction: column; gap: 3px; }
  .verif-col .badge { font-size: .72rem; display: inline-flex; align-items: center; gap: 3px; }
</style>
@endpush

@section('content')
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-file-invoice text-primary"></i> Order Sekolah</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
            <li class="breadcrumb-item active">Order Sekolah</li>
          </ol>
        </div>
      </div>
      @if(session('success'))
        <div class="alert alert-success my-2">{{ session('success') }}</div>
      @endif
      @if(session('error'))
        <div class="alert alert-danger my-2">{{ session('error') }}</div>
      @endif
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="card card-primary card-outline">

        {{-- Card Header --}}
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Order Sekolah</h3>
          <div class="card-tools">
            @can('view.customer_orders')
              <a href="{{ route('customer_orders.export', request()->except(['page', 'per_page'])) }}" class="btn btn-success btn-sm mr-2">
                <i class="fas fa-file-excel"></i> Export Excel
              </a>
              <a href="{{ route('customer_orders.cocokkan') }}" class="btn btn-info btn-sm mr-2" title="Cek data sistem terhadap Excel manual">
                <i class="fas fa-balance-scale"></i> Cocokkan Data
              </a>
            @endcan
            @can('create.customer_orders')
              <a href="{{ route('customer_orders.import') }}" class="btn btn-warning btn-sm mr-2">
                <i class="fas fa-file-upload"></i> Import Excel
              </a>
              <a href="{{ route('customer_orders.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah Order
              </a>
            @endcan
          </div>
        </div>

        <div class="card-body">

          {{-- Filter --}}
          <form method="GET" action="{{ route('customer_orders.index') }}" class="mb-3">
            <div class="bg-light rounded p-2">
              <div class="d-flex flex-wrap align-items-end" style="gap:.75rem;">

                <div style="min-width:220px;">
                  <label class="mb-1 small">Pencarian</label>
                  <input type="text" name="search" class="form-control form-control-sm"
                         placeholder="Nomor / Sekolah" value="{{ request('search') }}">
                </div>

                <div>
                  <label class="mb-1 small">Dari</label>
                  <input type="date" name="date_from" class="form-control form-control-sm"
                         value="{{ request('date_from') }}">
                </div>

                <div>
                  <label class="mb-1 small">Sampai</label>
                  <input type="date" name="date_to" class="form-control form-control-sm"
                         value="{{ request('date_to') }}">
                </div>

                <div>
                  <label class="mb-1 small">Jenis Sekolah</label>
                  <select name="jenis_sekolah" class="form-control form-control-sm">
                    <option value="" {{ request('jenis_sekolah', '') === '' ? 'selected' : '' }}>Semua</option>
                    @foreach(['SD', 'SMP', 'SMA', 'SMK'] as $jenis)
                      <option value="{{ $jenis }}" {{ request('jenis_sekolah') === $jenis ? 'selected' : '' }}>
                        {{ $jenis }}
                      </option>
                    @endforeach
                  </select>
                </div>

                <div>
                  <label class="mb-1 small">Status Verifikasi</label>
                  <select name="is_verified" class="form-control form-control-sm">
                    <option value="" {{ request('is_verified', '') === '' ? 'selected' : '' }}>Semua</option>
                    <option value="1" {{ request('is_verified') === '1' ? 'selected' : '' }}>Sudah Diverifikasi</option>
                    <option value="0" {{ request('is_verified') === '0' ? 'selected' : '' }}>Belum Diverifikasi</option>
                  </select>
                </div>

                <div class="ml-auto">
                  <label class="mb-1 small">Per Halaman</label>
                  <select name="per_page" class="form-control form-control-sm" id="per-page-select">
                    @foreach([10, 25, 50, 100] as $pp)
                      <option value="{{ $pp }}" {{ (int) request('per_page', 10) === $pp ? 'selected' : '' }}>
                        {{ $pp }}
                      </option>
                    @endforeach
                  </select>
                </div>

                <div>
                  <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-search"></i> Tampilkan
                  </button>
                  <a href="{{ route('customer_orders.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-redo"></i> Reset
                  </a>
                </div>

              </div>
            </div>
          </form>

          {{-- Tabel --}}
          <div class="table-responsive">
            <table class="table table-bordered table-hover table-sm">
              <thead class="thead-light">
                <tr>
                  <th class="text-center" style="width:45px">No</th>
                  <th>Nomor</th>
                  <th style="width:100px">Tanggal</th>
                  <th>Sekolah</th>
                  <th class="text-right" style="width:60px">Qty</th>
                  <th class="text-center" style="width:130px">Siswa  <br>(Pria / Wanita)</th>
                  <th style="width:190px">Status Verifikasi</th>
                  <th class="text-center" style="width:140px">Status</th>
                  <th class="text-center" style="width:90px">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse($customer_orders as $idx => $co)
                  <tr id="row-{{ $co->id }}">

                    {{-- No --}}
                    <td class="text-center">{{ $customer_orders->firstItem() + $idx }}</td>

                    {{-- Nomor --}}
                    <td>
                      <span class="order-nomor">{{ $co->nomor }}</span>
                    </td>

                    {{-- Tanggal --}}
                    <td>{{ optional($co->tanggal)->format('d/m/Y') }}</td>

                    {{-- Sekolah: nama + jenis --}}
                    <td>
                      <span class="sekolah-name">
                        {{ $co->nama_customer ?? optional($co->customer)->nama_customer ?? '-' }}
                      </span>
                      <span class="sekolah-type">
                        {{ $co->jenis_sekolah ?? optional($co->customer)->jenis_sekolah ?? '-' }}
                      </span>
                    </td>

                    {{-- Qty --}}
                    <td class="text-right">{{ number_format((int)($co->jumlah_qty ?? 0)) }}</td>

                    {{-- Siswa: total + pria/wanita --}}
                    <td  class="text-center">
                      <span class="">{{ number_format((int)($co->jumlah_siswa ?? 0)) }}</span>
                      <span class="siswa-detail d-block text-center">
                        {{ number_format((int)($co->jumlah_pria ?? 0)) }} P
                        &nbsp;/&nbsp;
                        {{ number_format((int)($co->jumlah_wanita ?? 0)) }} W
                      </span>
                    </td>

                    {{-- Status Verifikasi (Admin + Sekolah digabung) --}}
                    <td>
                      <div class="verif-col">
                        {{-- Admin --}}
                        @if($co->is_verified)
                          <span class="badge badge-success">
                            <i class="fas fa-check-circle"></i> Admin: Sudah
                          </span>
                        @else
                          <span class="badge badge-warning">
                            <i class="fas fa-clock"></i> Admin: Belum
                          </span>
                        @endif

                        {{-- Sekolah --}}
                        @if($co->is_verified_sekolah)
                          <span class="badge badge-success">
                            <i class="fas fa-check-circle"></i>
                            Sekolah: Sudah
                            @if(optional($co->sekolahVerifier)->name)
                              <small class="ml-1 text-muted font-weight-normal">
                                ({{ $co->sekolahVerifier->name }})
                              </small>
                            @endif
                          </span>
                        @else
                          <span class="badge badge-warning">
                            <i class="fas fa-clock"></i> Sekolah: Belum
                          </span>
                        @endif
                      </div>
                    </td>

                    {{-- Status alur Order --}}
                    <td class="text-center">
                      <span class="badge {{ $co->status_order_badge }}">
                        @if($co->isRakitan())
                          <i class="fas {{ \App\Services\StatusOrderRakitanService::IKON[$co->status_order] }}"></i>
                        @elseif($co->status_order === 'selesai')
                          <i class="fas fa-check-circle"></i>
                        @elseif($co->status_order === 'proses_kirim')
                          <i class="fas fa-truck"></i>
                        @elseif($co->status_order === 'sorting')
                          <i class="fas fa-box-open"></i>
                        @else
                          <i class="fas fa-clock"></i>
                        @endif
                        {{ $co->status_order_label }}
                      </span>
                    </td>

                    {{-- Aksi --}}
                    <td class="text-center">
                      <div class="btn-group" role="group">
                        <button type="button" class="btn btn-primary btn-sm dropdown-toggle"
                                data-toggle="dropdown" aria-expanded="false">
                          <i class="fas fa-cog"></i> Aksi
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">

                          @can('view.customer_orders')
                            <a class="dropdown-item" href="{{ route('customer_orders.show', $co->id) }}">
                              <i class="fas fa-eye text-info"></i> Detail
                            </a>
                            <a class="dropdown-item" href="{{ route('customer_orders.print_bast', $co->id) }}"
                               target="_blank" rel="noopener">
                              <i class="fas fa-file-signature text-danger"></i> Cetak BAST
                            </a>
                          @endcan

                          @can('edit.customer_orders')
                            @if(!$co->is_verified)
                              <a class="dropdown-item" href="{{ route('customer_orders.edit', $co->id) }}">
                                <i class="fas fa-edit text-warning"></i> Edit
                              </a>
                            @endif
                          @endcan

                          @can('verifikasi.customer_orders')
                            @if(!$co->is_verified)
                              <div class="dropdown-divider"></div>
                              <a class="dropdown-item btn-verify-order" href="javascript:void(0)"
                                 data-name="{{ $co->nomor }}"
                                 data-action="{{ route('customer_orders.verify', $co->id) }}">
                                <i class="fas fa-check-circle text-success"></i> Verifikasi
                              </a>
                            @elseif(!$co->is_selesai)
                              <div class="dropdown-divider"></div>
                              <a class="dropdown-item btn-complete-order" href="javascript:void(0)"
                                 data-name="{{ $co->nomor }}"
                                 data-action="{{ route('customer_orders.complete', $co->id) }}">
                                <i class="fas fa-check-double text-info"></i> Tandai Pengeluaran Komplit
                              </a>
                            @endif
                          @endcan

                          @can('edit.customer_orders')
                            {{-- Proyek rakitan selesai lewat validasi berita acara, bukan form ini. --}}
                            @if(! $co->isRakitan() && $co->status_order === 'proses_kirim')
                              <div class="dropdown-divider"></div>
                              <a class="dropdown-item" href="{{ route('customer_orders.show', $co->id) }}#form-penyelesaian-order">
                                <i class="fas fa-flag-checkered text-success"></i> Selesaikan Order
                              </a>
                            @endif
                          @endcan

                          @can('delete.customer_orders')
                            @if(!$co->is_verified)
                              <div class="dropdown-divider"></div>
                              <a class="dropdown-item btn-delete" href="javascript:void(0)"
                                 data-id="{{ $co->id }}"
                                 data-name="{{ $co->nomor }}"
                                 data-action="{{ route('customer_orders.destroy', $co->id) }}">
                                <i class="fas fa-trash text-danger"></i> Hapus
                              </a>
                            @endif
                          @endcan

                        </div>
                      </div>

                      @can('delete.customer_orders')
                        <form id="delete-form-{{ $co->id }}"
                              action="{{ route('customer_orders.destroy', $co->id) }}"
                              method="POST" style="display:none;">
                          @csrf
                          @method('DELETE')
                        </form>
                      @endcan
                    </td>

                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                      <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                      <p class="mb-0">Tidak ada data order sekolah</p>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          {{-- Pagination --}}
          <div class="mt-3">
            <div class="row align-items-center">
              <div class="col-md-6">
                <p class="text-muted small mb-0">
                  Menampilkan {{ $customer_orders->firstItem() ?? 0 }}
                  sampai {{ $customer_orders->lastItem() ?? 0 }}
                  dari {{ $customer_orders->total() }} data
                </p>
              </div>
              <div class="col-md-6 d-flex justify-content-end">
                {{ $customer_orders->appends(request()->query())->links() }}
              </div>
            </div>
          </div>

        </div>{{-- /.card-body --}}
      </div>{{-- /.card --}}
    </div>
  </section>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    || document.querySelector('input[name="_token"]')?.value
    || '';

  // Auto-submit saat per_page berubah
  const perPageSelect = document.getElementById('per-page-select');
  if (perPageSelect) {
    perPageSelect.addEventListener('change', function () {
      this.closest('form').submit();
    });
  }

  async function postOrderAction(action) {
    const response = await fetch(action, {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({}),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || data.ok === false) {
      throw new Error(data.message || 'Terjadi kesalahan.');
    }
    return data;
  }

  document.addEventListener('click', async function (e) {
    const btn = e.target.closest('.btn-verify-order');
    if (!btn) return;

    const result = await Swal.fire({
      title: 'Verifikasi Order?',
      text: `Order ${btn.dataset.name} akan diverifikasi.`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Ya, verifikasi',
      cancelButtonText: 'Batal',
    });
    if (!result.isConfirmed) return;

    try {
      Swal.fire({
        title: 'Memproses...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading(),
      });
      const data = await postOrderAction(btn.dataset.action);
      await Swal.fire({
        icon: 'success',
        title: 'Berhasil',
        text: data.message || 'Order berhasil diverifikasi.',
      });
      location.reload();
    } catch (error) {
      Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
    }
  });

  document.addEventListener('click', async function (e) {
    const btn = e.target.closest('.btn-complete-order');
    if (!btn) return;

    const result = await Swal.fire({
      title: 'Tandai Pengeluaran Komplit?',
      text: `Pengeluaran untuk Order ${btn.dataset.name} akan dinyatakan selesai. Gunakan pilihan ini jika barang aktual berbeda dari Qty Order.`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Ya, tandai komplit',
      cancelButtonText: 'Batal',
    });
    if (!result.isConfirmed) return;

    try {
      Swal.fire({
        title: 'Memproses...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading(),
      });
      const data = await postOrderAction(btn.dataset.action);
      await Swal.fire({
        icon: 'success',
        title: 'Berhasil',
        text: data.message || 'Pengeluaran Order ditandai komplit.',
      });
      location.reload();
    } catch (error) {
      Swal.fire({ icon: 'error', title: 'Gagal', text: error.message });
    }
  });

  // Hapus order dengan konfirmasi SweetAlert2
  document.addEventListener('click', async function (e) {
    const btn = e.target.closest('.btn-delete');
    if (!btn) return;

    const id     = btn.dataset.id;
    const name   = btn.dataset.name;
    const action = btn.dataset.action;
    const row    = document.getElementById('row-' + id);

    const result = await Swal.fire({
      title: 'Konfirmasi Hapus',
      html: `Hapus order:<br><strong>${name}</strong>?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
      cancelButtonText: '<i class="fas fa-times"></i> Batal',
      reverseButtons: true,
      focusCancel: true,
    });

    if (!result.isConfirmed) return;

    Swal.fire({
      title: 'Menghapus...',
      text: 'Mohon tunggu sebentar',
      allowOutsideClick: false,
      allowEscapeKey: false,
      didOpen: () => Swal.showLoading(),
    });

    try {
      const tokenMeta  = document.querySelector('meta[name="csrf-token"]');
      const tokenInput = document.querySelector('input[name="_token"]');
      const token      = tokenMeta
        ? tokenMeta.getAttribute('content')
        : (tokenInput ? tokenInput.value : '');

      const res  = await fetch(action, {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': token,
          'Accept': 'application/json',
        },
        body: new URLSearchParams({ _method: 'DELETE' }),
      });

      const contentType = res.headers.get('Content-Type') || '';

      if (res.ok) {
        if (contentType.includes('application/json')) {
          const data = await res.json().catch(() => ({}));
          if (data && data.success) {
            if (row) {
              row.style.transition = 'opacity .2s ease';
              row.style.opacity = '0';
              setTimeout(() => row.remove(), 220);
            }
            Swal.fire({
              icon: 'success',
              title: 'Berhasil',
              text: data.message || 'Order berhasil dihapus',
              timer: 1600,
              showConfirmButton: false,
            });
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Gagal',
              text: (data && data.message) ? data.message : 'Gagal menghapus order.',
            });
          }
        } else {
          Swal.close();
          location.reload();
        }
      } else {
        let errMsg = 'Gagal menghapus order.';
        if (contentType.includes('application/json')) {
          const data = await res.json().catch(() => ({}));
          if (data && data.message) errMsg = data.message;
        }
        Swal.fire({ icon: 'error', title: 'Gagal', text: errMsg });
      }
    } catch (err) {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: (err && err.message) ? err.message : 'Terjadi kesalahan tak terduga.',
      });
    }
  });

});
</script>
@endpush
