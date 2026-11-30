@extends('layouts.app')

@section('title', 'Notifikasi Catatan')

@section('content')
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="far fa-bell text-warning"></i> Notifikasi Catatan</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item active">Notifikasi Catatan</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-md-6">
          <div class="small-box bg-info">
            <div class="inner">
              <h3>{{ number_format($totalNotifications) }}</h3>
              <p>Total Notifikasi Catatan</p>
            </div>
            <div class="icon"><i class="far fa-bell"></i></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="small-box bg-warning">
            <div class="inner">
              <h3>{{ number_format($unreadNotifications) }}</h3>
              <p>Belum Dibaca</p>
            </div>
            <div class="icon"><i class="far fa-envelope"></i></div>
          </div>
        </div>
      </div>

      <div class="card card-primary card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list mr-1"></i> Daftar Notifikasi</h3>
        </div>
        <div class="card-body">
          <form method="GET" action="{{ route('verification_notifications.index') }}" class="mb-3">
            <div class="bg-light rounded p-2">
              <div class="d-flex flex-wrap align-items-end" style="gap:.75rem;">
                <div style="min-width:220px;">
                  <label class="mb-1 small">Pencarian</label>
                  <input type="text" name="search" class="form-control form-control-sm"
                         placeholder="Order, pengirim, atau catatan" value="{{ request('search') }}">
                </div>

                @if(auth()->user()->customer_id === null)
                  <div>
                    <label class="mb-1 small">Tampilan</label>
                    <select name="view" class="form-control form-control-sm">
                      <option value="group" {{ $groupBySchool ? 'selected' : '' }}>Per Sekolah</option>
                      <option value="detail" {{ !$groupBySchool ? 'selected' : '' }}>Rincian Catatan</option>
                    </select>
                  </div>
                  <div style="min-width:220px;">
                    <label class="mb-1 small">Sekolah</label>
                    <select name="school_id" class="form-control form-control-sm">
                      <option value="">Semua Sekolah</option>
                      @foreach($schools as $school)
                        <option value="{{ $school->id }}"
                                {{ (string) request('school_id') === (string) $school->id ? 'selected' : '' }}>
                          {{ $school->nama_customer ?: 'Sekolah #'.$school->id }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                @endif

                <div>
                  <label class="mb-1 small">Status</label>
                  <select name="status" class="form-control form-control-sm">
                    <option value="">Semua Status</option>
                    <option value="unread" {{ request('status') === 'unread' ? 'selected' : '' }}>Belum Dibaca</option>
                    <option value="read" {{ request('status') === 'read' ? 'selected' : '' }}>Sudah Dibaca</option>
                  </select>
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
                  <label class="mb-1 small">Per Halaman</label>
                  <select name="per_page" class="form-control form-control-sm">
                    @foreach([10, 20, 50, 100] as $perPage)
                      <option value="{{ $perPage }}" {{ (int) request('per_page', 20) === $perPage ? 'selected' : '' }}>
                        {{ $perPage }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div>
                  <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fas fa-filter mr-1"></i> Filter
                  </button>
                  <a href="{{ route('verification_notifications.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-redo mr-1"></i> Reset
                  </a>
                </div>
              </div>
            </div>
          </form>

          @if($groupBySchool)
            <div class="table-responsive">
              <table class="table table-bordered table-hover">
                <thead class="thead-light">
                  <tr>
                    <th>Sekolah</th>
                    <th class="text-center" style="width:150px;">Total Catatan</th>
                    <th class="text-center" style="width:170px;">Belum Dibaca</th>
                    <th style="width:180px;">Aktivitas Terakhir</th>
                    <th class="text-center" style="width:160px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($notificationGroups as $group)
                    @php
                      $school = $groupSchools->get((int) $group->customer_id);
                      $latestAt = $group->latest_at
                        ? \Illuminate\Support\Carbon::parse($group->latest_at)
                        : null;
                    @endphp
                    <tr class="{{ (int) $group->unread_count > 0 ? 'table-warning' : '' }}">
                      <td>
                        <strong><i class="fas fa-school text-primary mr-1"></i>
                          {{ optional($school)->nama_customer ?: 'Sekolah #'.$group->customer_id }}
                        </strong>
                      </td>
                      <td class="text-center">
                        <span class="badge badge-info">{{ number_format((int) $group->total_count) }}</span>
                      </td>
                      <td class="text-center">
                        @if((int) $group->unread_count > 0)
                          <span class="badge badge-danger">
                            {{ number_format((int) $group->unread_count) }} baru
                          </span>
                        @else
                          <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Semua dibaca</span>
                        @endif
                      </td>
                      <td>
                        {{ optional($latestAt)->format('d/m/Y H:i') ?? '-' }}
                        @if($latestAt)
                          <div><small class="text-muted">{{ $latestAt->diffForHumans() }}</small></div>
                        @endif
                      </td>
                      <td class="text-center">
                        <a href="{{ route('verification_notifications.index', array_merge(
                          request()->except('page'),
                          ['view' => 'detail', 'school_id' => $group->customer_id]
                        )) }}" class="btn btn-primary btn-sm">
                          <i class="fas fa-comments mr-1"></i> Lihat Catatan
                        </a>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5" class="text-center text-muted py-4">
                        <i class="far fa-bell-slash fa-3x mb-3 d-block"></i>
                        Tidak ada sekolah yang sesuai filter.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <div class="row mt-3">
              <div class="col-md-6">
                <p class="text-muted">
                  Menampilkan {{ $notificationGroups->firstItem() ?? 0 }} sampai
                  {{ $notificationGroups->lastItem() ?? 0 }} dari
                  {{ $notificationGroups->total() }} sekolah
                </p>
              </div>
              <div class="col-md-6">{{ $notificationGroups->links() }}</div>
            </div>
          @else
            @if(auth()->user()->customer_id === null)
              <div class="mb-3">
                <a href="{{ route('verification_notifications.index', request()->except(['view', 'page'])) }}"
                   class="btn btn-outline-secondary btn-sm">
                  <i class="fas fa-arrow-left mr-1"></i> Kembali ke Grup Sekolah
                </a>
              </div>
            @endif

            <div class="table-responsive">
              <table class="table table-bordered table-hover">
                <thead class="thead-light">
                  <tr>
                    <th style="width:105px;">Status</th>
                    <th style="width:145px;">Waktu</th>
                    <th>Sekolah</th>
                    <th>Order</th>
                    <th>Pengirim</th>
                    <th>Catatan</th>
                    <th class="text-center" style="width:120px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($notifications as $notification)
                    @php
                      $data = $notification->data;
                      $order = $orders->get($data['customer_order_id'] ?? null);
                      $schoolName = $data['customer_name']
                        ?? optional(optional($order)->customer)->nama_customer
                        ?? optional($order)->nama_customer
                        ?? '-';
                    @endphp
                    <tr class="{{ $notification->read_at ? '' : 'table-warning' }}">
                      <td>
                        @if($notification->read_at)
                          <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Dibaca</span>
                        @else
                          <span class="badge badge-warning"><i class="fas fa-envelope mr-1"></i> Baru</span>
                        @endif
                      </td>
                      <td>
                        {{ optional($notification->created_at)->format('d/m/Y H:i') }}
                        <div><small class="text-muted">{{ optional($notification->created_at)->diffForHumans() }}</small></div>
                      </td>
                      <td>{{ $schoolName }}</td>
                      <td><strong>{{ $data['order_number'] ?? optional($order)->nomor ?? '-' }}</strong></td>
                      <td>
                        {{ $data['author_name'] ?? '-' }}
                        <div>
                          <small class="text-muted">
                            {{ ($data['author_type'] ?? '') === 'sekolah' ? 'Sekolah' : 'Admin' }}
                          </small>
                        </div>
                      </td>
                      <td class="notification-note-preview">{{ $data['note_preview'] ?? '-' }}</td>
                      <td class="text-center">
                        <a href="{{ $data['url'] ?? route('verifikasi_sekolah.index') }}"
                           class="btn btn-primary btn-sm">
                          <i class="fas fa-comments mr-1"></i> Buka
                        </a>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="7" class="text-center text-muted py-4">
                        <i class="far fa-bell-slash fa-3x mb-3 d-block"></i>
                        Tidak ada notifikasi yang sesuai filter.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <div class="row mt-3">
              <div class="col-md-6">
                <p class="text-muted">
                  Menampilkan {{ $notifications->firstItem() ?? 0 }} sampai {{ $notifications->lastItem() ?? 0 }}
                  dari {{ $notifications->total() }} notifikasi
                </p>
              </div>
              <div class="col-md-6">{{ $notifications->links() }}</div>
            </div>
          @endif

          <div class="alert alert-light border mb-0">
            <i class="fas fa-info-circle text-info mr-1"></i>
            Notifikasi baru dianggap dibaca setelah halaman catatan dibuka.
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection

@push('css')
<style>
  .notification-note-preview {
    min-width: 240px;
    max-width: 420px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }
</style>
@endpush
