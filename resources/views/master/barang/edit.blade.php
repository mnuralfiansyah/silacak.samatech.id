@extends('layouts.app')

@section('title', 'Edit Barang')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-edit text-warning"></i> Edit Barang
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('barangs.index') }}">Barang</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card card-warning card-outline elevation-3">
                        <div class="card-header bg-gradient-warning">
                            <h3 class="card-title">
                                <i class="fas fa-edit"></i> Form Edit Barang
                            </h3>
                        </div>

                        <form action="{{ route('barangs.update', $barang->id) }}" method="POST" enctype="multipart/form-data" id="formEditBarang">
                            @csrf
                            @method('PUT')

                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <!-- Kode Barang -->
                                        <div class="form-group">
                                            <label for="kode_barang"><i class="fas fa-barcode text-primary"></i> Kode Barang</label>
                                            <div class="input-group input-group-lg">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                                </div>
                                                <input type="text" class="form-control @error('kode_barang') is-invalid @enderror" id="kode_barang" name="kode_barang" value="{{ old('kode_barang', $barang->kode_barang) }}" placeholder="Opsional">
                                                @error('kode_barang')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <!-- Satuan -->
                                        <div class="form-group">
                                            <label for="satuan"><i class="fas fa-balance-scale text-info"></i> Satuan</label>
                                            <select class="form-control select2 @error('satuan') is-invalid @enderror" id="satuan" name="satuan" data-placeholder="-- Pilih Satuan --" style="width: 100%">
                                                <option value=""></option>
                                                @foreach ($satuan as $s)
                                                    <option value="{{ $s }}" {{ old('satuan', $barang->satuan) == $s ? 'selected' : '' }}>{{ strtoupper($s) }}</option>
                                                @endforeach
                                            </select>
                                            @error('satuan')
                                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                @include('master.barang._kategori_gender', ['barang' => $barang])

                                @can('harga.barangs')
                                <div class="row">
                                    <div class="col-md-6">
                                        <!-- Harga -->
                                        <div class="form-group">
                                            <label for="harga"><i class="fas fa-money-bill-wave text-success"></i> Harga</label>
                                            <div class="input-group input-group-lg">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text">Rp</span>
                                                </div>
                                                <input type="text" class="form-control @error('harga') is-invalid @enderror" id="harga" name="harga" value="{{ old('harga', $barang->harga) }}" placeholder="0">
                                                @error('harga')
                                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endcan

                                <!-- Nama Barang -->
                                <div class="form-group">
                                    <label for="nama_barang"><i class="fas fa-box text-success"></i> Nama Barang <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-lg">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-cube"></i></span>
                                        </div>
                                        <input type="text" class="form-control @error('nama_barang') is-invalid @enderror" id="nama_barang" name="nama_barang" value="{{ old('nama_barang', $barang->nama_barang) }}" required>
                                        @error('nama_barang')
                                            <span class="invalid-feedback d-block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </div>

                                <!-- Deskripsi -->
                                <div class="form-group">
                                    <label for="deskripsi"><i class="fas fa-align-left text-warning"></i> Deskripsi</label>
                                    <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi" rows="4" placeholder="Deskripsi barang (opsional)">{{ old('deskripsi', $barang->deskripsi) }}</textarea>
                                    @error('deskripsi')
                                        <span class="invalid-feedback d-block">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="row"><div class="col-12"><hr class="border-warning" style="border-width: 2px;"></div></div>

                                <!-- Spesifikasi Eksisting -->
                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <h4 class="text-warning mb-0"><i class="fas fa-list-ul"></i> Spesifikasi</h4>
                                        <small class="text-muted">Kelola deskripsi dan foto spesifikasi</small>
                                    </div>
                                    <button type="button" class="btn btn-info" id="btnAddSpecNew"><i class="fas fa-plus-circle"></i> Tambah Spesifikasi</button>
                                </div>

                                <div id="containerSpecExisting">
                                    @forelse($barang->spesifikasis as $spec)
                                        <div class="card card-secondary card-outline mb-3 spec-card-existing" data-spec-id="{{ $spec->id }}">
                                            <div class="card-header">
                                                <h3 class="card-title"><i class="fas fa-clipboard-list"></i> Spesifikasi #{{ $loop->iteration }}</h3>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-group">
                                                    <label>Detail Spesifikasi</label>
                                                    <textarea name="spesifikasi[{{ $spec->id }}][detail]" class="form-control" rows="4" placeholder="Detail spesifikasi...">{{ old('spesifikasi.'.$spec->id.'.detail', $spec->detail) }}</textarea>
                                                </div>

                                                <div class="form-group">
                                                    <label>Tambah Foto</label>
                                                    <div class="custom-file">
                                                        <input type="file" class="custom-file-input spec-photos" id="specPhotos{{ $spec->id }}" name="spesifikasi[{{ $spec->id }}][photos][]" accept="image/*" multiple data-preview="previewExisting{{ $spec->id }}">
                                                        <label class="custom-file-label" for="specPhotos{{ $spec->id }}"><i class="fas fa-cloud-upload-alt"></i> Pilih foto</label>
                                                    </div>
                                                    <small class="form-text text-muted"><i class="fas fa-info-circle"></i> JPG/JPEG/PNG, max 2MB per file.</small>
                                                    <div class="image-preview-container mt-2" id="previewExisting{{ $spec->id }}"></div>
                                                </div>

                                                @if($spec->media && $spec->media->count())
                                                    <label class="d-block">Foto Saat Ini</label>
                                                    <div class="row no-gutters">
                                                        @foreach($spec->media as $m)
                                                            <div class="col-6 col-sm-4 col-md-3 p-1">
                                                                <div class="position-relative border rounded overflow-hidden thumb {{ old('spesifikasi.'.$spec->id.'.delete_media') && in_array($m->id, old('spesifikasi.'.$spec->id.'.delete_media', [])) ? 'to-delete' : '' }}">
                                                                    <img src="{{ asset('storage/'.$m->path) }}" alt="foto" class="img-fluid" style="object-fit: cover; width:100%; height:140px;">
                                                                    <div class="p-1">
                                                                        <div class="custom-control custom-checkbox custom-control-sm">
                                                                            <input type="checkbox" class="custom-control-input chk-del-media" id="delMedia{{ $m->id }}" name="spesifikasi[{{ $spec->id }}][delete_media][]" value="{{ $m->id }}">
                                                                            <label class="custom-control-label text-danger" for="delMedia{{ $m->id }}"><i class="fas fa-trash"></i> Hapus</label>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div class="text-muted">Belum ada foto pada spesifikasi ini.</div>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-muted">Belum ada spesifikasi. Tambahkan di bawah.</div>
                                    @endforelse
                                </div>

                                <!-- Spesifikasi Baru -->
                                <div id="containerSpecNew"></div>
                            </div>

                            <div class="card-footer bg-light">
                                <div class="row">
                                    <div class="col-md-6 mb-2">
                                        <button type="submit" class="btn btn-success btn-lg btn-block"><i class="fas fa-save"></i> Simpan Perubahan</button>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <a href="{{ route('barangs.index') }}" class="btn btn-secondary btn-lg btn-block"><i class="fas fa-times"></i> Batal</a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css">
<style>
    .thumb.to-delete { outline: 3px solid #dc3545; }
    .select2-container--bootstrap4 .select2-selection { height: calc(2.25rem + 2px); }
    .select2-container--bootstrap4 .select2-selection__rendered { line-height: 2.25rem; }
    .select2-container--bootstrap4 .select2-selection__arrow { height: 2.25rem; }
    .card-spec { transition: all .3s ease; }
    .card-spec:hover { transform: translateY(-2px); }
    .image-preview-container { display: flex; flex-wrap: wrap; gap: 10px; }
    .image-preview-item { width: 120px; height: 120px; overflow: hidden; border-radius: .25rem; position: relative; }
    .image-preview-item img { width: 100%; height: 100%; object-fit: cover; }
    .btn-remove-image { position: absolute; top:5px; right:5px; }
    .has-specs-empty { display: none; }
    .input-group-lg>.form-control { font-size: 1rem; }
    .custom-control-sm .custom-control-label { font-size: .8rem; }
    .custom-control-sm .custom-control-input { transform: scale(0.9); }
    .custom-control-sm { padding-left: 1.3rem; }
    .custom-control-sm .custom-control-label::before, .custom-control-sm .custom-control-label::after { top: .1rem; left: -1.3rem; width: 1rem; height: 1rem; }
    .custom-control-sm .custom-control-label { padding-top: 0; }
    .custom-control-sm .custom-control-input:checked~.custom-control-label::before { background-color: #dc3545; border-color: #dc3545; }
    .custom-control-input:checked ~ .custom-control-label { color: #dc3545; }
    .border-warning { border-color: #ffc107 !important; }
    .bg-gradient-warning { background: linear-gradient(45deg,#ffc107,#ffca2c) !important; color: #212529; }
    .bg-gradient-warning .card-title { color: #212529; }
    .btn-info { color: #fff; }
    .btn-info:hover { color: #fff; }
    .btn-warning { color: #212529; }
    .btn-warning:hover { color: #212529; }
    .invalid-feedback { display: block; }
    .custom-file-label::after { content: 'Browse'; }
    .select2 { width: 100% !important; }
    .select2-container--bootstrap4 .select2-selection--single { height: calc(2.875rem + 2px); }
    .select2-container--bootstrap4 .select2-selection__rendered { line-height: 2.7rem; }
    .select2-container--bootstrap4 .select2-selection__arrow { height: 2.7rem; }
    .gallery-row a:hover img { transform: scale(1.03); }
    .gallery-row img { transition: transform .2s ease; }
    .thumb { background: #fff; }
    .thumb img { display: block; }
    .thumb .p-1 { background: rgba(255,255,255,0.9); position: absolute; left:0; right:0; bottom:0; }
    .custom-control-label.text-danger { font-weight: 600; }
    .card-title .fas { margin-right: .25rem; }
    .content-header .breadcrumb a { text-decoration: none; }
    .content-header .breadcrumb .breadcrumb-item+.breadcrumb-item::before { content: ">"; }
    .card .card-header .card-title i { margin-right: .4rem; }
    .card .card-header .card-title { font-weight: 600; }
    .card .card-header { padding: .75rem 1rem; }
</style>
@endpush

@push('js')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    $('.select2').select2({ theme: 'bootstrap4', allowClear: true, width: '100%' });

    // Uppercase kode
    document.getElementById('kode_barang').addEventListener('input', function(){ this.value = this.value.toUpperCase(); });

    // Toggle style saat centang hapus foto
    $(document).on('change', '.chk-del-media', function(){
        const box = $(this).closest('.thumb');
        if (this.checked) box.addClass('to-delete'); else box.removeClass('to-delete');
    });

    // Tambah spesifikasi baru (sederhana)
    let newIndex = 0;
    function createNewSpecTpl(idx) {
        return `
        <div class="card card-info card-outline mb-3 card-spec" data-new-index="${idx}">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-plus"></i> Spesifikasi Baru</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool btn-remove-new" title="Hapus">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>Detail Spesifikasi</label>
                    <textarea name="spesifikasi_baru[${idx}][detail]" class="form-control" rows="4" placeholder="Detail spesifikasi..."></textarea>
                </div>
                <div class="form-group mb-0">
                    <label>Foto Spesifikasi (Multiple)</label>
                    <div class="custom-file">
                        <input type="file" class="custom-file-input spec-photos" id="specNewPhotos${idx}" name="spesifikasi_baru[${idx}][photos][]" accept="image/*" multiple data-preview="previewNew${idx}">
                        <label class="custom-file-label" for="specNewPhotos${idx}"><i class="fas fa-cloud-upload-alt"></i> Pilih foto</label>
                    </div>
                    <small class="form-text text-muted"><i class="fas fa-info-circle"></i> JPG/JPEG/PNG, max 2MB per file.</small>
                    <div class="image-preview-container mt-2" id="previewNew${idx}"></div>
                </div>
            </div>
        </div>`;
    }
    $('#btnAddSpecNew').on('click', function(){
        $('#containerSpecNew').append(createNewSpecTpl(newIndex));
        initFileInputHandlers(`#specNewPhotos${newIndex}`);
        newIndex++;
        $('html, body').animate({ scrollTop: $('#containerSpecNew').offset().top - 80 }, 300);
    });
    $(document).on('click', '.btn-remove-new', function(){ $(this).closest('.card-spec').remove(); });

    // ---------- File input handler (preview + label + remove) ----------
    function updateFileInputLabel($input, count) {
        const label = $(`label[for="${$input.attr('id')}"]`);
        if (count === 0) {
            label.html('<i class="fas fa-cloud-upload-alt"></i> Pilih foto');
        } else if (count === 1) {
            label.html('<i class="fas fa-check-circle text-success"></i> 1 foto dipilih');
        } else {
            label.html(`<i class="fas fa-check-circle text-success"></i> ${count} foto dipilih`);
        }
    }

    function displayPreview(file, previewId, fileIndex) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const html = `
                <div class="image-preview-item border shadow-sm" data-file-index="${fileIndex}">
                    <img src="${e.target.result}" alt="Preview">
                    <button type="button" class="btn btn-danger btn-sm btn-remove-image" data-preview="${previewId}" data-file-index="${fileIndex}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `;
            $(`#${previewId}`).append(html);
        };
        reader.readAsDataURL(file);
    }

     // Format harga: ketik 1000 => tampil 1.000, submit => 1000
    (function() {
        const el = document.getElementById('harga');
        if (el) {
            // format on load if has value
            if (el.value && /\d/.test(el.value)) {
                const digits = (el.value || '').replace(/[^0-9]/g, '');
                el.value = digits ? Number(digits).toLocaleString('id-ID') : '';
            }
            el.addEventListener('input', function(){
                const digits = (this.value || '').replace(/[^0-9]/g, '');
                this.value = digits ? Number(digits).toLocaleString('id-ID') : '';
            });
        }
    })();

    // On submit, kirim hanya digit
    document.getElementById('formEditBarang').addEventListener('submit', function(){
        const el = document.getElementById('harga');
        if (el) {
            el.value = (el.value || '').replace(/[^0-9]/g, '');
        }
    });
    

    function initFileInputHandlers(selector) {
        const $input = $(selector);
        const previewId = $input.data('preview');
        let selectedFiles = [];

        $input.on('change', function(e) {
            const files = Array.from(e.target.files || []);
            files.forEach(file => {
                if (file.size > 2 * 1024 * 1024) {
                    Swal.fire({ icon: 'warning', title: 'File > 2MB', text: `${file.name}`, timer: 1800, toast: true, position: 'top-end', showConfirmButton: false });
                    return;
                }
                if (!file.type.match('image.*')) {
                    Swal.fire({ icon: 'warning', title: 'Bukan gambar', text: `${file.name}`, timer: 1800, toast: true, position: 'top-end', showConfirmButton: false });
                    return;
                }
                selectedFiles.push(file);
                displayPreview(file, previewId, selectedFiles.length - 1);
            });
            $input.data('selectedFiles', selectedFiles);
            updateFileInputLabel($input, selectedFiles.length);
            // clear native selection to avoid duplication when selecting again
            $input.val('');
        });
    }

    // init existing file inputs
    $('.spec-photos').each(function(){ initFileInputHandlers(this); });

    // remove a preview item
    $(document).on('click', '.btn-remove-image', function(){
        const previewId = $(this).data('preview');
        const fileIndex = $(this).data('file-index');
        // find related input by previewId
        const $input = $(`.spec-photos[data-preview='${previewId}']`);
        let selectedFiles = $input.data('selectedFiles') || [];
        if (fileIndex >= 0 && fileIndex < selectedFiles.length) {
            selectedFiles.splice(fileIndex, 1);
            $input.data('selectedFiles', selectedFiles);
        }
        $(this).closest('.image-preview-item').remove();
        updateFileInputLabel($input, selectedFiles.length);
        // reindex remaining preview items' data-file-index
        $(`#${previewId} .image-preview-item`).each(function(i){
            $(this).attr('data-file-index', i);
            $(this).find('.btn-remove-image').attr('data-file-index', i);
        });
    });

    // On submit, assign DataTransfer from selectedFiles to each input
    $('#formEditBarang').on('submit', function(){
        $('.spec-photos').each(function(){
            const selectedFiles = $(this).data('selectedFiles') || [];
            if (selectedFiles.length) {
                const dt = new DataTransfer();
                selectedFiles.forEach(f => dt.items.add(f));
                this.files = dt.files;
            }
        });
    });
});
</script>
@endpush
   
