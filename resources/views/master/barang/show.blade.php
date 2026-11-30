@extends('layouts.app')

@section('title', 'Detail Barang')

@section('content')
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-eye text-primary"></i> Detail Barang
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('barangs.index') }}">Barang</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Detail Barang -->
                <div class="col-lg-8">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-info-circle"></i> Informasi Barang
                            </h3>
                            <div class="card-tools">
                                @can('edit.barangs')
                                <a href="{{ route('barangs.edit', $barang->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                @endcan
                                <a href="{{ route('barangs.index') }}" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-barcode text-primary"></i> Barcode</strong>
                                </div>
                                <div class="col-md-8">
                                    @if($barang->barcode_barang)
                                        <code class="text-primary mr-2" style="font-size: 1.05rem;">{{ $barang->barcode_barang }}</code>
                                        <button type="button" class="btn btn-xs btn-outline-primary btn-copy" data-copy="{{ $barang->barcode_barang }}">
                                            <i class="far fa-copy"></i> Salin
                                        </button>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-qrcode text-info"></i> Kode Barang</strong>
                                </div>
                                <div class="col-md-8">
                                    @if($barang->kode_barang)
                                        <span class="badge badge-info badge-lg">{{ $barang->kode_barang }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-box text-success"></i> Nama Barang</strong>
                                </div>
                                <div class="col-md-8">
                                    <h5 class="text-bold mb-0">{{ $barang->nama_barang }}</h5>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-balance-scale text-warning"></i> Satuan</strong>
                                </div>
                                <div class="col-md-8">
                                    @if($barang->satuan)
                                        <span class="badge badge-warning badge-lg">{{ strtoupper($barang->satuan) }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>

                            @can('harga.barangs')
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-money-bill-wave text-success"></i> Harga</strong>
                                </div>
                                <div class="col-md-8">
                                    @if(!is_null($barang->harga))
                                        <h5 class="mb-0">Rp {{ number_format($barang->harga, 0, ',', '.') }}</h5>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>
                            @endcan

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-list-ol text-primary"></i> QTY PO</strong>
                                </div>
                                <div class="col-md-8">
                                    <h5 class="mb-0 text-primary">{{ number_format(($qtyPoTotal ?? 0), 0, ',', '.') }}</h5>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-align-left text-secondary"></i> Deskripsi</strong>
                                </div>
                                <div class="col-md-8">
                                    @if($barang->deskripsi)
                                        <p class="text-justify mb-0">{{ $barang->deskripsi }}</p>
                                    @else
                                        <span class="text-muted">Tidak ada deskripsi</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- VARIAN BARANG -->
                    
                    <!-- /VARIAN BARANG -->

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
                                    <strong><i class="fas fa-user-plus text-success"></i> Dibuat Oleh</strong>
                                </div>
                                <div class="col-md-8">
                                    @if(!empty($barang->creator))
                                        <span class="badge badge-success">
                                            <i class="fas fa-user"></i> {{ $barang->creator->name }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-clock text-success"></i> Tanggal Dibuat</strong>
                                </div>
                                <div class="col-md-8">
                                    <span class="text-muted">
                                        <i class="far fa-calendar-alt"></i>
                                        {{ optional($barang->created_at)->format('d F Y') }}
                                        <i class="far fa-clock ml-2"></i>
                                        {{ optional($barang->created_at)->format('H:i') }} WIB
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-history"></i>
                                        {{ optional($barang->created_at)->diffForHumans() }}
                                    </small>
                                </div>
                            </div>

                            @if($barang->updated_at && $barang->updated_at != $barang->created_at)
                            <hr>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-user-edit text-warning"></i> Diubah Oleh</strong>
                                </div>
                                <div class="col-md-8">
                                    @if(!empty($barang->updater))
                                        <span class="badge badge-warning">
                                            <i class="fas fa-user"></i> {{ $barang->updater->name }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-clock text-warning"></i> Tanggal Diubah</strong>
                                </div>
                                <div class="col-md-8">
                                    <span class="text-muted">
                                        <i class="far fa-calendar-alt"></i>
                                        {{ optional($barang->updated_at)->format('d F Y') }}
                                        <i class="far fa-clock ml-2"></i>
                                        {{ optional($barang->updated_at)->format('H:i') }} WIB
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-history"></i>
                                        {{ optional($barang->updated_at)->diffForHumans() }}
                                    </small>
                                </div>
                            </div>
                            @endif

                            @if($barang->deleted_at)
                            <hr>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-user-times text-danger"></i> Dihapus Oleh</strong>
                                </div>
                                <div class="col-md-8">
                                    @if(!empty($barang->deleter))
                                        <span class="badge badge-danger">
                                            <i class="fas fa-user"></i> {{ $barang->deleter->name }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <strong><i class="fas fa-clock text-danger"></i> Tanggal Dihapus</strong>
                                </div>
                                <div class="col-md-8">
                                    <span class="text-muted">
                                        <i class="far fa-calendar-alt"></i>
                                        {{ optional($barang->deleted_at)->format('d F Y') }}
                                        <i class="far fa-clock ml-2"></i>
                                        {{ optional($barang->deleted_at)->format('H:i') }} WIB
                                    </span>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-history"></i>
                                        {{ optional($barang->deleted_at)->diffForHumans() }}
                                    </small>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Spesifikasi & Foto -->
                <div class="col-lg-8">
                    <div class="card card-secondary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-list-ul"></i> Spesifikasi & Foto
                            </h3>
                        </div>
                        <div class="card-body">
                            @if($barang->spesifikasis && $barang->spesifikasis->count())
                                @foreach($barang->spesifikasis as $idx => $spec)
                                    <div class="mb-4 pb-3 border-bottom">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h5 class="mb-0">
                                                <span class="badge badge-secondary">#{{ $idx + 1 }}</span>
                                                Detail Spesifikasi
                                            </h5>
                                            @if($spec->created_at)
                                                <small class="text-muted">
                                                    <i class="far fa-clock"></i>
                                                    {{ $spec->created_at->format('d M Y H:i') }}
                                                </small>
                                            @endif
                                        </div>

                                        @if($spec->detail)
                                            <div class="mb-2" style="white-space: pre-line;">{!! nl2br(e($spec->detail)) !!}</div>
                                        @else
                                            <div class="text-muted mb-2">(Tidak ada deskripsi)</div>
                                        @endif

                                        @if($spec->media && $spec->media->count())
                                            <div class="row no-gutters gallery-row">
                                                @foreach($spec->media as $m)
                                                    <div class="col-6 col-sm-4 col-md-3 p-1">
                                                        <a href="{{ asset('storage/'.$m->path) }}" target="_blank" class="d-block border rounded overflow-hidden shadow-sm">
                                                            <img src="{{ asset('storage/'.$m->path) }}" alt="Foto Spesifikasi" class="img-fluid" style="object-fit: cover; width: 100%; height: 140px;">
                                                        </a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-muted">Tidak ada foto untuk spesifikasi ini.</div>
                                        @endif
                                    </div>
                                @endforeach
                            @else
                                <div class="text-center py-5">
                                    <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                                    <h6 class="text-muted mb-0">Belum ada spesifikasi ditambahkan</h6>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Sidebar Actions -->
                <div class="col-lg-4">
                    <!-- Quick Actions -->
                    <div class="card card-info card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-bolt"></i> Aksi Cepat
                            </h3>
                        </div>
                        <div class="card-body">
                            @can('edit.barangs')
                            <a href="{{ route('barangs.edit', $barang->id) }}" class="btn btn-warning btn-block mb-2">
                                <i class="fas fa-edit"></i> Edit Barang
                            </a>
                            @endcan

                            @can('delete.barangs')
                            <button type="button" class="btn btn-danger btn-block mb-2 btn-delete"
                                    data-id="{{ $barang->id }}"
                                    data-name="{{ $barang->nama_barang }}">
                                <i class="fas fa-trash"></i> Hapus Barang
                            </button>

                            <form id="delete-form-{{ $barang->id }}"
                                  action="{{ route('barangs.destroy', $barang->id) }}"
                                  method="POST"
                                  style="display: none;">
                                @csrf
                                @method('DELETE')
                            </form>
                            @endcan

                            <a href="{{ route('barangs.index') }}" class="btn btn-secondary btn-block">
                                <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                            </a>
                        </div>
                    </div>

                    <!-- Statistik -->
                    <div class="card card-success card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-chart-bar"></i> Statistik
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="info-box bg-light">
                                <span class="info-box-icon bg-info">
                                    <i class="fas fa-cubes"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Stock</span>
                                    <span class="info-box-number">0 {{ strtoupper($barang->satuan ?? 'PCS') }}</span>
                                </div>
                            </div>

                            <div class="info-box bg-light">
                                <span class="info-box-icon bg-success">
                                    <i class="fas fa-arrow-down"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Inbound</span>
                                    <span class="info-box-number">0 {{ strtoupper($barang->satuan ?? 'PCS') }}</span>
                                </div>
                            </div>

                            <div class="info-box bg-light">
                                <span class="info-box-icon bg-warning">
                                    <i class="fas fa-arrow-up"></i>
                                </span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Outbound</span>
                                    <span class="info-box-number">0 {{ strtoupper($barang->satuan ?? 'PCS') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- QR Code Preview (Barang) -->
                    @if($barang->barcode_barang)
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-qrcode"></i> QR Code Barang
                            </h3>
                        </div>
                        <div class="card-body text-center">
                            <div id="qrcodeBarang" class="mb-3"></div>
                            <button type="button" class="btn btn-primary btn-sm" id="downloadQRBarang">
                                <i class="fas fa-download"></i> Download QR
                            </button>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal QR Varian -->
<div class="modal fade" id="qrVarianModal" tabindex="-1" role="dialog" aria-labelledby="qrVarianModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h5 class="modal-title" id="qrVarianModalLabel">QR Varian</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <div id="qrVarianBox"></div>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-primary btn-sm" id="btnDownloadQRVarian"><i class="fas fa-download"></i> Download</button>
      </div>
    </div>
  </div>
</div>
@endsection

@push('css')
<style>
    .card-primary.card-outline { border-top: 3px solid #007bff; }
    .card-secondary.card-outline { border-top: 3px solid #6c757d; }
    .card-info.card-outline { border-top: 3px solid #17a2b8; }
    .card-success.card-outline { border-top: 3px solid #28a745; }
    .badge-lg { font-size: 1rem; padding: 0.5rem 0.75rem; }
    .text-bold { font-weight: 700; }
    .info-box { min-height: 80px; margin-bottom: 15px; }
    .info-box-icon { width: 70px; }
    #qrcodeBarang, #qrVarianBox { display: flex; justify-content: center; align-items: center; }
    #qrcodeBarang canvas, #qrVarianBox canvas { max-width: 100%; height: auto !important; }
    .table td, .table th { vertical-align: middle; }
    /* gallery */
    .gallery-row img { transition: transform .2s ease; }
    .gallery-row a:hover img { transform: scale(1.03); }
</style>
@endpush

@push('js')
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- QRCode.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
$(function() {
    // --- Copy to clipboard (barang & varian) ---
    $(document).on('click', '.btn-copy', function(){
        const text = $(this).data('copy') || '';
        if (!text) return;
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        Swal.fire({ icon: 'success', title: 'Disalin', text: 'Barcode disalin ke clipboard', timer: 1400, showConfirmButton: false });
    });

    // --- QR Barang (sidebar) ---
    @if($barang->barcode_barang)
    const qrBarang = new QRCode(document.getElementById("qrcodeBarang"), {
        text: "{{ $barang->barcode_barang }}",
        width: 200, height: 200,
        colorDark : "#000000", colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });

    $('#downloadQRBarang').on('click', function() {
        const canvas = document.querySelector('#qrcodeBarang canvas');
        if (!canvas) return;
        const url = canvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.download = 'QR_BARANG_{{ $barang->kode_barang ?? $barang->id }}.png';
        link.href = url; link.click();
        Swal.fire({ icon: 'success', title: 'Berhasil', text: 'QR Barang didownload', timer: 1600, showConfirmButton: false });
    });
    @endif

    // --- QR Varian (modal) ---
    let currentVarText = '';
    let currentVarTitle = '';
    let qrVarInstance = null;

    $(document).on('click', '.btn-show-qr', function(){
        currentVarText = $(this).data('text') || '';
        currentVarTitle = $(this).data('title') || 'QR Varian';
        $('#qrVarianModalLabel').text(currentVarTitle);

        // reset box
        const box = document.getElementById('qrVarianBox');
        box.innerHTML = '';
        qrVarInstance = new QRCode(box, {
            text: currentVarText, width: 220, height: 220,
            colorDark : "#000000", colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });

        $('#qrVarianModal').modal('show');
    });

    $('#btnDownloadQRVarian').on('click', function(){
        const canvas = document.querySelector('#qrVarianBox canvas');
        if (!canvas) return;
        const url = canvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.download = (currentVarTitle || 'QR_Varian') + '.png';
        link.href = url; link.click();
    });

    // --- Delete barang ---
    $('.btn-delete').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');

        Swal.fire({
            title: 'Konfirmasi Hapus',
            html: `Apakah Anda yakin ingin menghapus barang:<br><strong>${name}</strong>?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times"></i> Batal',
            reverseButtons: true,
            focusCancel: true
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({ title: 'Menghapus...', allowOutsideClick: false, allowEscapeKey: false, didOpen: () => Swal.showLoading() });
                document.getElementById(`delete-form-${id}`).submit();
            }
        });
    });

    // --- Delete varian ---
    $(document).on('click', '.btn-del-varian', function(){
        const $form = $(this).closest('form.frm-del-varian');
        const name = $(this).data('name') || 'varian';
        Swal.fire({
            title: 'Hapus Varian?',
            text: `Yakin menghapus varian "${name}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
            reverseButtons: true,
        }).then((res) => {
            if (res.isConfirmed) $form.submit();
        });
    });
});
</script>

@if(session('success'))
<script>
    Swal.fire({
        icon: 'success',
        title: 'Berhasil!',
        text: '{{ session('success') }}',
        timer: 3000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end'
    });
</script>
@endif

@if(session('error'))
<script>
    Swal.fire({
        icon: 'error',
        title: 'Gagal!',
        text: '{{ session('error') }}',
        showConfirmButton: true
    });
</script>
@endif
@endpush
