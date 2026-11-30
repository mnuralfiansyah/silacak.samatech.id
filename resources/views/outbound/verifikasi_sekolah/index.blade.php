@extends('layouts.app')

@section('title', 'Verifikasi Sekolah')
@include('outbound.verifikasi_sekolah.partials.bukti-styles')

@section('content')
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-clipboard-check text-primary"></i> Verifikasi Sekolah</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
            <li class="breadcrumb-item active">Verifikasi Sekolah</li>
          </ol>
        </div>
      </div>
      @if (session('success'))<div class="alert alert-success my-2">{{ session('success') }}</div>@endif
      @if (session('error'))<div class="alert alert-danger my-2">{{ session('error') }}</div>@endif
      @if ($errors->any())
        <div class="alert alert-danger my-2" role="alert">
          @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
      @endif
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
        <h5 class="mb-1">Ringkasan Bukti Terima</h5>
        <small class="text-muted">Jumlah order sekolah sesuai pencarian dan filter verifikasi/tanggal</small>
      </div>
      <div class="row mb-2">
        @foreach(\App\Models\CustomerOrder::BUKTI_TERIMA_STATUSES as $status => $config)
          <div class="col-md-4 mb-3">
            <a href="{{ route('verifikasi_sekolah.index', array_merge(request()->except('page'), ['status_bukti' => $status])) }}"
               class="receipt-summary receipt-{{ $config['tone'] }} {{ request('status_bukti') === $status ? 'is-active' : '' }}">
              <div>
                <strong>{{ $config['label'] }} Bukti</strong>
                <div class="receipt-summary-number">{{ number_format($buktiSummary[$status]) }}</div>
                <small>order sekolah &middot; Lihat daftar <i class="fas fa-arrow-right" aria-hidden="true"></i></small>
              </div>
              <span class="receipt-summary-icon"><i class="{{ $config['icon'] }}" aria-hidden="true"></i></span>
            </a>
          </div>
        @endforeach
      </div>
      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Daftar Sekolah Order</h3>
        </div>
        <div class="card-body">
          <form method="GET" action="{{ route('verifikasi_sekolah.index') }}" class="mb-3">
            <div class="bg-light rounded p-2">
              <div class="d-flex flex-wrap align-items-end" style="gap:.75rem;">
                <div style="min-width:240px;">
                  <label class="mb-1 small">Pencarian</label>
                  <input type="text" name="search" class="form-control form-control-sm" placeholder="Nomor / Sekolah" value="{{ request('search') }}">
                </div>
                <div>
                  <label class="mb-1 small">Dari</label>
                  <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div>
                  <label class="mb-1 small">Sampai</label>
                  <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                </div>
                <div>
                  <label class="mb-1 small">Status</label>
                  <select name="is_verified_sekolah" class="form-control form-control-sm">
                    <option value="" {{ request('is_verified_sekolah','')===''?'selected':'' }}>Semua</option>
                    <option value="1" {{ request('is_verified_sekolah')==='1'?'selected':'' }}>Sudah Diverifikasi</option>
                    <option value="0" {{ request('is_verified_sekolah')==='0'?'selected':'' }}>Belum Diverifikasi</option>
                  </select>
                </div>
                <div>
                  <label for="filter-status-bukti" class="mb-1 small">Bukti Terima</label>
                  <select id="filter-status-bukti" name="status_bukti" class="form-control form-control-sm">
                    <option value="">Semua Bukti</option>
                    @foreach(\App\Models\CustomerOrder::BUKTI_TERIMA_STATUSES as $status => $config)
                      <option value="{{ $status }}" @selected(request('status_bukti') === $status)>{{ $config['label'] }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="ml-auto">
                  <label class="mb-1 small">Per Halaman</label>
                  <select name="per_page" class="form-control form-control-sm">
                    @foreach([10,25,50,100] as $pp)
                      <option value="{{ $pp }}" {{ (int)request('per_page',10)===$pp?'selected':'' }}>{{ $pp }}</option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Tampilkan</button>
                  <a href="{{ route('verifikasi_sekolah.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-redo"></i> Reset</a>
                </div>
              </div>
            </div>
          </form>

          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="thead-light">
                <tr>
                  <th class="text-center" style="width:5%">No</th>
                  <th>Nomor</th>
                  <th>Tanggal</th>
                  <th>Sekolah</th>
                  <th class="text-right">Jumlah Qty</th>
                  <th>Status</th>
                  <th>Bukti Terima</th>
                  <th>Diverifikasi Oleh</th>
                  <th class="text-center" style="width:10%">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse($customerOrders as $idx => $co)
                  <tr class="{{ $unreadNotificationOrderIds->has((int) $co->id) ? 'verification-has-notification' : '' }}">
                    <td class="text-center">{{ $customerOrders->firstItem() + $idx }}</td>
                    <td><strong>{{ $co->nomor }}</strong></td>
                    <td>{{ optional($co->tanggal)->format('d/m/Y') }}</td>
                    <td>{{ $co->nama_customer ?? optional($co->customer)->nama_customer ?? '-' }}</td>
                    <td class="text-right">{{ number_format((int)($co->jumlah_qty ?? 0)) }}</td>
                    <td>
                      @if($co->is_verified_sekolah)
                        <span class="badge badge-success"><i class="fas fa-check-circle"></i> Sudah Diverifikasi</span>
                      @else
                        <span class="badge badge-warning"><i class="fas fa-clock"></i> Belum Diverifikasi</span>
                      @endif
                    </td>
                    <td>@include('outbound.verifikasi_sekolah.partials.bukti-badge')</td>
                    <td>
                      {{ optional($co->sekolahVerifier)->name ?? '-' }}
                      @if($co->verified_sekolah_at)
                        <div><small class="text-muted">{{ $co->verified_sekolah_at->format('d/m/Y H:i') }}</small></div>
                      @endif
                    </td>
                    <td class="text-center">
                      <a href="{{ route('verifikasi_sekolah.show', $co->id) }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-eye"></i> Detail
                      </a>
                      <button type="button" class="btn btn-outline-info btn-sm mt-1 text-nowrap" data-toggle="modal" data-target="#receipt-modal-{{ $co->id }}">
                        <i class="fas fa-file-upload mr-1"></i> Bukti Terima
                      </button>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center text-muted">
                      <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                      <p>Tidak ada data sekolah order</p>
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          @foreach($customerOrders as $co)
            <div class="modal fade" id="receipt-modal-{{ $co->id }}" tabindex="-1" role="dialog" aria-labelledby="receipt-title-{{ $co->id }}" aria-hidden="true">
              <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="receipt-title-{{ $co->id }}">Bukti Terima</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                  </div>
                  <div class="modal-body">@include('outbound.verifikasi_sekolah.partials.bukti-panel')</div>
                </div>
              </div>
            </div>
          @endforeach

          <div class="mt-3">
            <div class="row">
              <div class="col-md-6">
                <p class="text-muted">Menampilkan {{ $customerOrders->firstItem() ?? 0 }} sampai {{ $customerOrders->lastItem() ?? 0 }} dari {{ $customerOrders->total() }} data</p>
              </div>
              <div class="col-md-6">{{ $customerOrders->appends(request()->query())->links() }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection

@push('css')
<style>
  .table tbody tr.verification-has-notification,
  .table-striped tbody tr.verification-has-notification:nth-of-type(odd) {
    background-color: #ffe0eb;
  }

  .table-hover tbody tr.verification-has-notification:hover {
    background-color: #ffcddd;
  }
</style>
@endpush

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function(){
  const perPage = document.querySelector('select[name="per_page"]');
  if (perPage) {
    perPage.addEventListener('change', function(){ this.closest('form').submit(); });
  }
});
</script>
@endpush
