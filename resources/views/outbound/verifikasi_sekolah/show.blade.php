@extends('layouts.app')

@section('title', 'Detail Verifikasi Sekolah')
@include('outbound.verifikasi_sekolah.partials.bukti-styles')

@section('content')
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-clipboard-check text-primary"></i> Detail Verifikasi Sekolah</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('verifikasi_sekolah.index') }}">Verifikasi Sekolah</a></li>
            <li class="breadcrumb-item active">Detail</li>
          </ol>
        </div>
      </div>
      @if (session('success'))<div class="alert alert-success my-2">{{ session('success') }}</div>@endif
      @if (session('error'))<div class="alert alert-danger my-2">{{ session('error') }}</div>@endif
      @if ($errors->any())
        <div class="alert alert-danger my-2">
          @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
          @endforeach
        </div>
      @endif
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="card card-primary card-outline">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
          <div>
            <strong>Order:</strong> {{ $co->nomor ?? '-' }}<br>
            <strong>Tanggal:</strong> {{ optional($co->tanggal)->format('d/m/Y') }}
            @if ($co->tanggal_deadline)
              <span class="ml-3"><strong>Deadline:</strong> {{ optional($co->tanggal_deadline)->format('d/m/Y') }}</span>
            @endif
          </div>
          <div class="mt-2 mt-sm-0">
            <a href="{{ route('verifikasi_sekolah.index') }}" class="btn btn-secondary btn-sm">
              <i class="fas fa-arrow-left"></i> Kembali
            </a>
          </div>
        </div>
        <div class="card-body">
          @php
            $conversationActive = request('tab') === 'percakapan' || $errors->note->any();
          @endphp
          <ul class="nav nav-tabs verification-tabs mb-3" role="tablist">
            <li class="nav-item"><a class="nav-link {{ !$conversationActive ? 'active' : '' }}" id="detail-tab" data-toggle="tab" href="#detail-bukti" role="tab" aria-controls="detail-bukti" aria-selected="{{ !$conversationActive ? 'true' : 'false' }}"><i class="fas fa-file-signature mr-1"></i> Detail &amp; Bukti Terima</a></li>
            <li class="nav-item"><a class="nav-link {{ $conversationActive ? 'active' : '' }}" id="conversation-tab" data-toggle="tab" href="#percakapan" role="tab" aria-controls="percakapan" aria-selected="{{ $conversationActive ? 'true' : 'false' }}"><i class="fas fa-comments mr-1"></i> Riwayat Percakapan</a></li>
          </ul>
          <div class="tab-content">
          <div class="tab-pane fade {{ !$conversationActive ? 'show active' : '' }}" id="detail-bukti" role="tabpanel" aria-labelledby="detail-tab">
          <div class="card card-outline card-info mb-4" id="bukti-terima">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-file-signature mr-1"></i> Bukti Terima</h3></div>
            <div class="card-body">@include('outbound.verifikasi_sekolah.partials.bukti-panel')</div>
          </div>
          <div class="row mb-3">
            <div class="col-md-6">
              <h6 class="mb-2">Sekolah</h6>
              <table class="table table-borderless table-sm mb-3">
                <tr><td style="width:160px;">Nama Sekolah</td><td style="width:10px;">:</td><td>{{ $co->nama_customer ?? optional($co->customer)->nama_customer ?? '-' }}</td></tr>
                <tr><td>Jenis Sekolah</td><td>:</td><td>{{ $co->jenis_sekolah ?? optional($co->customer)->jenis_sekolah ?? '-' }}</td></tr>
                <tr><td>Jumlah Qty</td><td>:</td><td>{{ number_format((int)($co->jumlah_qty ?? 0)) }}</td></tr>
              </table>
            </div>
            <div class="col-md-6">
              <h6 class="mb-2">Status Verifikasi Sekolah</h6>
              <div class="border rounded p-2" style="min-height:72px;">
                @if($co->is_verified_sekolah)
                  <span class="badge badge-success mb-2"><i class="fas fa-check-circle"></i> Sudah Diverifikasi</span>
                  <div>{{ optional($co->sekolahVerifier)->name ?? '-' }}</div>
                  <small class="text-muted">{{ optional($co->verified_sekolah_at)->format('d/m/Y H:i') }}</small>
                @else
                  <span class="badge badge-warning"><i class="fas fa-clock"></i> Belum Diverifikasi</span>
                @endif
              </div>
            </div>
          </div>

          @php
            $parents = $co->items->whereNull('parent_id')->values();
            $childrenByParent = $co->items->whereNotNull('parent_id')->groupBy('parent_id');
            $readonly = (bool) $co->is_verified_sekolah;
          @endphp

          <form action="{{ route('verifikasi_sekolah.update', $co->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="table-responsive mt-2">
              <table class="table table-striped table-bordered">
                <thead class="thead-light">
                  <tr>
                    <th style="width:40px;">No</th>
                    <th>Barang</th>
                    <th style="width:160px;">Varian</th>
                    <th style="width:100px;" class="text-right">Qty</th>
                    <th style="width:100px;">Satuan</th>
                    <th style="width:300px;">Catatan Verifikasi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse($parents as $idx => $item)
                    @php
                      $childs = $childrenByParent->get($item->id) ?? collect();
                      $qtyDisplay = $childs->count() > 0 ? $childs->sum('qty') : (int) $item->qty;
                    @endphp
                    <tr>
                      <td class="align-middle">{{ $idx + 1 }}</td>
                      <td class="align-middle"><strong>{{ optional($item->barang)->nama_barang ?? '-' }}</strong></td>
                      <td class="align-middle">-</td>
                      <td class="align-middle text-right">{{ $qtyDisplay }}</td>
                      <td class="align-middle">{{ $item->satuan ?? '-' }}</td>
                      <td>
                        <textarea name="items[{{ $item->id }}][catatan_verifikasi_sekolah]" class="form-control form-control-sm" rows="2" {{ $readonly ? 'readonly' : '' }}>{{ old('items.'.$item->id.'.catatan_verifikasi_sekolah', $item->catatan_verifikasi_sekolah) }}</textarea>
                      </td>
                    </tr>
                    @foreach($childs as $ch)
                      @php $varLabel = optional($ch->varianBarang)->nama_varian ?? optional($ch->varianBarang)->barcode_varian ?? '-'; @endphp
                      <tr>
                        <td></td>
                        <td class="pl-4">- {{ optional($ch->barang)->nama_barang ?? '-' }}</td>
                        <td>{{ $varLabel }}</td>
                        <td class="text-right">{{ (int) $ch->qty }}</td>
                        <td>{{ $ch->satuan ?? '-' }}</td>
                        <td>
                          <textarea name="items[{{ $ch->id }}][catatan_verifikasi_sekolah]" class="form-control form-control-sm" rows="2" {{ $readonly ? 'readonly' : '' }}>{{ old('items.'.$ch->id.'.catatan_verifikasi_sekolah', $ch->catatan_verifikasi_sekolah) }}</textarea>
                        </td>
                      </tr>
                    @endforeach
                  @empty
                    <tr><td colspan="6" class="text-center">Tidak ada item.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>

            <div class="form-group mt-3">
              <label>Catatan Tambahan</label>
              <textarea name="catatan_verifikasi_sekolah" class="form-control" rows="3" {{ $readonly ? 'readonly' : '' }}>{{ old('catatan_verifikasi_sekolah', $co->catatan_verifikasi_sekolah) }}</textarea>
            </div>

            @if(!$readonly)
              <div class="custom-control custom-checkbox mb-3">
                <input type="checkbox" name="data_sesuai" value="1" class="custom-control-input @error('data_sesuai') is-invalid @enderror" id="data_sesuai" {{ old('data_sesuai') ? 'checked' : '' }}>
                <label class="custom-control-label" for="data_sesuai">Saya menyatakan data sekolah order sudah sesuai.</label>
                @error('data_sesuai')<span class="invalid-feedback d-block">{{ $message }}</span>@enderror
              </div>

              <button type="submit" class="btn btn-success">
                <i class="fas fa-check"></i> Verifikasi Sekolah
              </button>
            @endif
            <a href="{{ route('verifikasi_sekolah.index') }}" class="btn btn-secondary">
              <i class="fas fa-arrow-left"></i> Kembali
            </a>
          </form>

          </div>
          <div class="tab-pane fade {{ $conversationActive ? 'show active' : '' }}" id="percakapan" role="tabpanel" aria-labelledby="conversation-tab">
          <div class="card card-outline card-info" id="riwayat-catatan">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-history mr-1"></i> Riwayat Percakapan
              </h3>
            </div>
            <div class="card-body">
              @forelse($co->verificationNotes as $history)
                <div class="verification-note {{ !$loop->last ? 'mb-3' : '' }}">
                  <div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
                    <div>
                      <strong>
                        <i class="fas fa-user-circle text-info mr-1"></i>
                        {{ optional($history->author)->name ?? 'Pengguna tidak tersedia' }}
                      </strong>
                    </div>
                    <small class="text-muted" title="{{ optional($history->created_at)->format('Y-m-d H:i:s') }}">
                      <i class="far fa-clock mr-1"></i>
                      {{ optional($history->created_at)->format('d/m/Y H:i') ?? '-' }}
                    </small>
                  </div>

                  <div class="verification-note-text">{{ $history->note }}</div>

                  @if($history->attachments->isNotEmpty())
                    <div class="row mt-3">
                      @foreach($history->attachments as $photo)
                        @php
                          $photoUrl = route('verifikasi_sekolah.notes.file', [$co->id, $history->id, $photo->id]);
                          $photoName = $photo->original_name ?: basename($photo->path);
                        @endphp
                        <div class="col-12 col-lg-6 mb-3">
                          <div class="receipt-file">
                            @if(in_array($photo->mime_type, ['image/jpeg', 'image/png', 'image/webp']))
                              <img class="document-image-preview" src="{{ $photoUrl }}" alt="{{ $photoName }}" loading="lazy">
                            @elseif($photo->mime_type === 'application/pdf')
                              <iframe class="document-pdf-preview" src="{{ $photoUrl }}#view=FitH" title="Preview {{ $photoName }}" loading="lazy"></iframe>
                            @else
                              <div class="p-4 text-muted"><i class="fas fa-file-alt mr-1"></i> Dokumen</div>
                            @endif
                            <a class="receipt-file-name" href="{{ $photoUrl }}" target="_blank" rel="noopener">{{ $photoName }} &middot; Buka file</a>
                          </div>
                        </div>
                      @endforeach
                    </div>
                  @endif
                </div>
              @empty
                <div class="text-muted">Belum ada riwayat catatan.</div>
              @endforelse
            </div>
          </div>

          @if(\App\Helpers\MenuHelper::can('verifikasi.verifikasi_sekolah'))
            <div class="card card-outline card-secondary mt-3">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-reply mr-1"></i> Kirim Pesan atau Dokumen
                </h3>
              </div>
              <form action="{{ route('verifikasi_sekolah.notes.store', $co->id) }}" method="POST"
                    enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                  @if($errors->note->any())
                    <div class="alert alert-danger">
                      @foreach($errors->note->all() as $error)
                        <div>{{ $error }}</div>
                      @endforeach
                    </div>
                  @endif

                  <div class="form-group">
                    <label for="verification-note">Pesan</label>
                    <textarea id="verification-note" name="note"
                              class="form-control @error('note', 'note') is-invalid @enderror"
                              rows="4" maxlength="5000">{{ old('note') }}</textarea>
                    <small class="form-text text-muted">
                      Tulis pesan atau pilih dokumen. Percakapan tetap tersedia setelah verifikasi selesai.
                    </small>
                    @error('note', 'note')
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>

                  <div class="form-group mb-0">
                    <label for="verification-note-photos">Lampiran Foto / Dokumen</label>
                    <input type="file" id="verification-note-photos" name="photos[]"
                           class="form-control-file document-preview-input @error('photos', 'note') is-invalid @enderror @error('photos.*', 'note') is-invalid @enderror"
                           data-preview-target="conversation-preview"
                           accept=".jpeg,.jpg,.png,.webp,.heic,.pdf,.doc,.docx,.xls,.xlsx"
                           multiple>
                    <small class="form-text text-muted">
                      Foto, PDF, Word, atau Excel. Maksimal 10 file dengan total ukuran 5 MB.
                    </small>
                    <div id="conversation-preview" class="row mt-3 document-selection-preview" aria-live="polite"></div>
                  </div>
                </div>
                <div class="card-footer text-right">
                  <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane mr-1"></i> Kirim
                  </button>
                </div>
              </form>
            </div>
          @endif
          </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection

@push('js')
<script>
$(function () {
  function openLinkedTab() {
    if (['#riwayat-catatan', '#percakapan'].includes(window.location.hash)) $('#conversation-tab').tab('show');
    if (['#bukti-terima', '#detail-bukti'].includes(window.location.hash)) $('#detail-tab').tab('show');
  }
  openLinkedTab();
  window.addEventListener('hashchange', openLinkedTab);
  $('.verification-tabs a').on('shown.bs.tab', function (event) {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', event.target.id === 'conversation-tab' ? 'percakapan' : 'detail');
    url.hash = event.target.getAttribute('href');
    history.replaceState(null, '', url);
  });
});
</script>
@endpush

@push('css')
<style>
  .verification-note {
    padding: 1rem;
    border: 1px solid #dee2e6;
    border-left: 4px solid #17a2b8;
    border-radius: .25rem;
    background: #f8f9fa;
  }

  .verification-note-text {
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }

  .verification-note-photo {
    display: block;
    overflow: hidden;
    color: #495057;
    border: 1px solid #dee2e6;
    border-radius: .25rem;
    background: #fff;
  }

  .verification-note-photo:hover {
    color: #007bff;
    text-decoration: none;
  }

  .verification-note-photo img {
    display: block;
    width: 100%;
    height: 140px;
    object-fit: cover;
  }

  .verification-note-photo span {
    display: block;
    padding: .4rem .5rem;
    overflow: hidden;
    font-size: .8rem;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
</style>
@endpush
