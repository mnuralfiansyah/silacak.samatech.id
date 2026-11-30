@php($canManageReceipt = \App\Helpers\MenuHelper::can('verifikasi.verifikasi_sekolah'))
<div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap:.5rem;">
  <div>
    <strong>{{ $co->nomor }}</strong>
    <div class="text-muted small">{{ $co->nama_customer ?? optional($co->customer)->nama_customer ?? '-' }}</div>
  </div>
  @include('outbound.verifikasi_sekolah.partials.bukti-badge')
</div>

@if($co->bukti_terima_uploaded_at)
  <div class="small text-muted mb-3">
    Diunggah oleh {{ optional($co->buktiTerimaUploader)->name ?? '-' }}
    &middot; {{ $co->bukti_terima_uploaded_at->format('d/m/Y H:i') }}
    @if($co->bukti_terima_validated_at)
      <br>Divalidasi oleh {{ optional($co->buktiTerimaValidator)->name ?? '-' }}
      &middot; {{ $co->bukti_terima_validated_at->format('d/m/Y H:i') }}
    @endif
  </div>
  <div class="row">
    @foreach($co->buktiTerimaFiles as $file)
      <div class="col-12 col-lg-6 mb-3">
        <div class="receipt-file">
          @if(str_starts_with($file->mime_type, 'image/'))
            <img class="document-image-preview" src="{{ route('verifikasi_sekolah.bukti_terima.file', [$co->id, $file->id]) }}" alt="Bukti terima {{ $loop->iteration }}" loading="lazy">
          @else
            <iframe class="document-pdf-preview" src="{{ route('verifikasi_sekolah.bukti_terima.file', [$co->id, $file->id]) }}#view=FitH" title="Preview {{ $file->original_name }}" loading="lazy"></iframe>
          @endif
          <a class="receipt-file-name" href="{{ route('verifikasi_sekolah.bukti_terima.file', [$co->id, $file->id]) }}" target="_blank" rel="noopener">{{ $file->original_name }} <i class="fas fa-external-link-alt ml-1" aria-hidden="true"></i><br><small>Buka ukuran penuh / PDF tidak tampil</small></a>
        </div>
      </div>
    @endforeach
  </div>
@else
  <p class="text-muted">Sekolah belum mengunggah bukti terima untuk order ini.</p>
@endif

@if($canManageReceipt && !auth()->user()->isSchoolUser() && $co->status_bukti_terima === 'belum_validasi')
  <form method="POST" action="{{ route('verifikasi_sekolah.bukti_terima.validate', $co->id) }}" class="border rounded p-3 mb-3">
    @csrf
    <input type="hidden" name="bukti_terima_media_id" value="{{ $co->buktiTerimaFiles->max('id') }}">
    <div class="custom-control custom-checkbox mb-3">
      <input type="checkbox" class="custom-control-input" name="bukti_terima_sesuai" value="1" id="receipt-confirm-{{ $co->id }}" required>
      <label class="custom-control-label" for="receipt-confirm-{{ $co->id }}">Saya sudah memeriksa bukti terima dan datanya sesuai.</label>
    </div>
    <button type="submit" class="btn btn-success"><i class="fas fa-check-circle mr-1"></i> Validasi Bukti Terima</button>
  </form>
@endif

@if($canManageReceipt)
  <form method="POST" action="{{ route('verifikasi_sekolah.bukti_terima.upload', $co->id) }}" enctype="multipart/form-data" class="receipt-upload">
    @csrf
    <label for="receipt-files-{{ $co->id }}">{{ $co->bukti_terima_uploaded_at ? 'Ganti Bukti Terima' : 'Upload Bukti Terima' }}</label>
    <input type="file" id="receipt-files-{{ $co->id }}" name="bukti_terima[]" class="form-control-file receipt-files document-preview-input" data-preview-target="receipt-preview-{{ $co->id }}" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple required aria-describedby="receipt-help-{{ $co->id }}">
    <small id="receipt-help-{{ $co->id }}" class="form-text text-muted">JPG, PNG, WebP, atau PDF. Maksimal 10 file dengan total ukuran 5 MB per unggahan.</small>
    <div id="receipt-preview-{{ $co->id }}" class="row mt-3 document-selection-preview" aria-live="polite"></div>
    @if($co->bukti_terima_uploaded_at)
      <p class="small mt-2 mb-0">Unggahan ini mengganti seluruh bukti sebelumnya dan perlu divalidasi kembali.</p>
    @endif
    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-cloud-upload-alt mr-1"></i> {{ $co->bukti_terima_uploaded_at ? 'Simpan Bukti Pengganti' : 'Upload Bukti Terima' }}</button>
  </form>
@endif
