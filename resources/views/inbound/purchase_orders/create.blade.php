@extends('layouts.app')

@section('title', 'Tambah PO Vendor')

@section('content')
<div class="content-wrapper">
    <!-- Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-file-invoice text-primary"></i> Tambah PO Vendor
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('purchase_orders.index') }}">PO Vendors</a></li>
                        <li class="breadcrumb-item active">Tambah</li>
                    </ol>
                </div>
            </div>

            @if (session('error'))
                <div class="alert alert-danger my-2">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger my-2">
                    <strong>Validasi gagal.</strong>
                    <ul class="mb-0 pl-3">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <!-- Content -->
    <section class="content">
        <div class="container-fluid">
            <form action="{{ route('purchase_orders.store') }}" method="POST" id="po-form" enctype="multipart/form-data">
                @csrf

                <div class="row">
                    <div class="col-lg-4">
                        <div class="card card-primary card-outline">
                            <div class="card-header"><strong>Informasi PO</strong></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Nomor (opsional)</label>
                                    <input type="text" name="nomor" class="form-control" placeholder="Otomatis jika dikosongkan" value="{{ old('nomor') }}">
                                </div>

                                {{-- Tanggal (d-m-Y tampilan, Y-m-d yang dikirim) --}}
                                @php
                                    $tglOld = old('tanggal', now()->toDateString()); // Y-m-d
                                    $tglDisp = \Carbon\Carbon::parse($tglOld)->format('d-m-Y');
                                    $ddlOlddeadline_progress = old('deadline_progress'); // bisa null
                                    $ddlDispdeadline_progress = $ddlOlddeadline_progress ? \Carbon\Carbon::parse($ddlOlddeadline_progress)->format('d-m-Y') : '';

                                    $ddlOlddeadline_barang_tiba = old('deadline_barang_tiba'); // bisa null
                                    $ddlDispdeadline_barang_tiba = $ddlOlddeadline_barang_tiba ? \Carbon\Carbon::parse($ddlOlddeadline_barang_tiba)->format('d-m-Y') : '';


                                @endphp
                                <div class="form-group">
                                    <label>Tanggal <span class="text-danger">*</span></label>
                                    <input type="hidden" name="tanggal" id="tanggal-hidden" value="{{ $tglOld }}">
                                    <input type="text" id="tanggal-display" class="form-control datepicker" value="{{ $tglDisp }}" autocomplete="off" required>
                                </div>
                                <div class="form-group">
                                    <label>Deadline Progress</label>
                                    <input type="hidden" name="deadline_progress" id="deadline-hidden" value="{{ $ddlOlddeadline_progress }}">
                                    <input type="text" id="deadline-display" class="form-control datepicker" value="{{ $ddlDispdeadline_progress }}" autocomplete="off" placeholder="dd-mm-yyyy">
                                </div>

                                
                                <div class="form-group">
                                    <label>Deadline Barang Tiba</label>
                                    <input type="hidden" name="deadline_barang_tiba" id="deadline-hidden-barang-tiba" value="{{ $ddlOlddeadline_barang_tiba }}">
                                    <input type="text" id="deadline-display-barang-tiba" class="form-control datepicker" value="{{ $ddlDispdeadline_barang_tiba }}" autocomplete="off" placeholder="dd-mm-yyyy">
                                </div>


                                <div class="form-group">
                                    <label>Vendor <span class="text-danger">*</span></label>
                                    <select name="vendor_id" id="vendor_id" class="form-control" required data-placeholder="-- Pilih Vendor --">
                                        <option value=""></option>
                                        @foreach ($vendors as $v)
                                            <option value="{{ $v->id }}" {{ old('vendor_id')==$v->id?'selected':'' }}>
                                                {{ $v->nama_vendor }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group mb-0">
                                    <label>Catatan</label>
                                    <textarea name="catatan" rows="3" class="form-control" placeholder="(opsional)">{{ old('catatan') }}</textarea>
                                </div>

                                <div class="form-group mb-0">
                                    <label>Spesifikasi Tambahan</label>
                                    <textarea name="spesifikasi_tambahan" rows="3" class="form-control" placeholder="(opsional)">{{ old('catatan') }}</textarea>
                                </div>



                                
                                <!-- Upload Foto (dibawah Vendor) -->
                                <div class="form-group mt-3">
                                    <label class="d-block">Lampiran Spesifikasi Tambahan</label>
                                    <input type="file" name="images[]" id="images-input" multiple accept="image/*" class="form-control-file">
                                    <small class="text-muted d-block">Pilih satu atau beberapa foto. Pratinjau akan muncul di bawah.</small>
                                    <div id="images-preview" class="row mt-2"></div>
                                </div>

                                
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card card-primary card-outline">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <strong>Detail Barang</strong>
                                <div class="d-flex align-items-center">
                                    <div class="input-group input-group-sm mr-2" style="width: 260px;">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                                        </div>
                                        <input type="text" id="scan-barcode" class="form-control" placeholder="Scan barcode di sini...">
                                    </div>

                                    <button type="button" class="btn btn-success btn-sm" id="btn-open-modal">
                                        <i class="fas fa-plus"></i> Tambah Barang
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped mb-0" id="items-table">
                                        <thead class="thead-light">
                                            <tr>
                                                <th style="width:40px;"></th>
                                                <th>Barang / Varian</th>
                                                <th style="width:110px;">Satuan</th>
                                                <th style="width:110px;" class="text-right">QTY PO</th>
                                                <th style="width:130px;" class="text-right">Qty</th>
                                                <th style="width:80px;" class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="items-body">
                                            <!-- baris parent & child akan ditambahkan via JS atau dari old() -->
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="4" class="text-right">Total Qty</th>
                                                <th class="text-right" id="total-qty">0</th>
                                                <th></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer text-right">
                                <a href="{{ route('purchase_orders.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Simpan
                                </button>
                            </div>
                        </div>
                    </div>
                </div> <!-- /.row -->

            </form>
        </div>
    </section>
</div>

{{-- ============ MODAL PILIH BARANG ============ --}}
<div class="modal fade" id="barangModal" tabindex="-1" role="dialog" aria-labelledby="barangModalLabel" aria-hidden="true" data-url="{{ route('ajax.barangs.modal') }}">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-box-open"></i> Tambah Barang</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        {{-- Toolbar --}}
        <div class="d-flex flex-wrap align-items-end mb-3" style="gap: .75rem;">
            <div class="mr-3">
                <label class="mb-0 small">Baris Per Halaman</label>
                <select id="modal-per-page" class="form-control form-control-sm select2-modal" style="width:120px;">
                    <option>10</option><option>25</option><option>50</option>
                </select>
            </div>
            <div style="min-width:220px;">
                <label for="modal-kategori" class="mb-0 small">Kategori Barang</label>
                <select id="modal-kategori" class="form-control form-control-sm select2-modal">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriBarangs as $kategori)
                        <option value="{{ $kategori->id }}">{{ $kategori->nama_kategori_barang }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" class="btn btn-sm btn-primary mr-2" id="btn-filter">
                <i class="fas fa-filter"></i> Filter
            </button>
            <div class="input-group input-group-sm" style="max-width:320px;">
                <input type="text" id="modal-search" class="form-control" placeholder="Pencarian">
                <div class="input-group-append">
                    <button class="btn btn-primary" id="btn-search"><i class="fas fa-search"></i></button>
                </div>
            </div>
        </div>

        {{-- Tabel (parent only, varian muncul saat klik) --}}
        <div class="table-responsive" style="max-height:60vh; overflow:auto;">
            <table class="table table-hover">
                <thead class="thead-light">
                    <tr>
                        <th style="width:60px;">No.</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th style="width:300px;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="modal-tbody"><!-- diisi via JS --></tbody>
            </table>
            <div id="modal-empty" class="text-center text-muted py-4 d-none">
                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                Data masih kosong
            </div>
        </div>
      </div>

      <div class="modal-footer">
        <small class="text-muted mr-auto">Barang yang memiliki varian <strong>wajib</strong> dipilih per-variannya.</small>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

{{-- =================== TEMPLATE BARIS =================== --}}
<template id="tpl-parent-row">
<tr class="item-row parent" data-item-index="__IDX__" data-barang-id="__BARANG_ID__" data-has-variants="__HAS_VARIANTS__">
    <td class="text-center align-middle">
        <button type="button" class="btn btn-xs btn-light btn-toggle-child" title="Tampil/Sembunyikan varian">
            <i class="fas fa-angle-down"></i>
        </button>
    </td>
    <td class="align-middle">
        <strong class="title">__BARANG_NAMA__</strong>
        <div class="text-muted small">Kode: <span class="kode">__KODE__</span></div>

        <input type="hidden" name="items[__IDX__][barang_id]" value="__BARANG_ID__">
        <input type="hidden" name="items[__IDX__][barang_varian_id]" value="">
        <input type="hidden" name="items[__IDX__][satuan]" value="__SATUAN__">
        <input type="hidden" class="child-count" value="0">

        {{-- META untuk rehydrate saat validasi gagal --}}
        <input type="hidden" name="items[__IDX__][__meta][barang_nama]" value="__BARANG_NAMA__">
        <input type="hidden" name="items[__IDX__][__meta][kode]" value="__KODE__">
        <input type="hidden" name="items[__IDX__][__meta][satuan]" value="__SATUAN__">
        <input type="hidden" name="items[__IDX__][__meta][has_variants]" value="__HAS_VARIANTS__">
        <input type="hidden" name="items[__IDX__][__meta][qty_po]" value="__QTYPO__">
    </td>
    <td class="align-middle satuan">__SATUAN__</td>
    <td class="align-middle text-right qty-po">__QTYPO__</td>
    <td class="align-middle text-right">
        <input type="number" class="form-control form-control-sm text-right qty" name="items[__IDX__][qty]" value="1" min="0" step="1">
    </td>
    <td class="text-center align-middle">
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-danger btn-remove-parent" title="Hapus">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    </td>
</tr>
</template>

<template id="tpl-child-row">
<tr class="item-row child" data-parent-index="__PARENT_IDX__" data-barang-id="__BARANG_ID__" data-varian-id="__VARIAN_ID__">
    <td class="text-center align-middle"><i class="fas fa-level-up-alt fa-rotate-90 text-secondary"></i></td>
    <td class="align-middle">
        <span class="text-muted small d-block">Kode Barcode</span>
        <strong class="title barcode">__BARCODE__</strong>
        <div class="small">__VARIAN_LABEL__</div>

        <input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][barang_id]" value="__BARANG_ID__">
        <input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][barang_varian_id]" value="__VARIAN_ID__">
        <input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][satuan]" value="__SATUAN__">

        {{-- META varian untuk rehydrate --}}
        <input type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][barcode]" value="__BARCODE__">
        <input type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][label]" value="__VARIAN_LABEL__">
    </td>
    <td class="align-middle satuan">__SATUAN__</td>
    <td class="align-middle text-right qty-po">-</td>
    <td class="align-middle text-right">
        <input type="number" class="form-control form-control-sm text-right qty-child"
               name="items[__PARENT_IDX__][varian][__CH_IDX__][qty]"
               value="1" min="0" step="1">
    </td>
    <td class="text-center align-middle">
        <button type="button" class="btn btn-sm btn-danger btn-remove-child" title="Hapus">
            <i class="fas fa-trash"></i>
        </button>
    </td>
</tr>
</template>
@endsection

@push('css')
<!-- Bootstrap Datepicker -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker.min.css" rel="stylesheet"/>

<!-- Select2 -->
<link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2/css/select2.min.css">
<link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">

<style>
    /* Minimal custom CSS - hanya yang benar-benar diperlukan */

    /* Child row styling */
    .item-row.child {
        background-color: #f8f9fa;
    }

    /* Flash animation untuk highlight row */
    @keyframes flash-row {
        0% { background-color: #fff3cd; }
        100% { background-color: transparent; }
    }

    .table-warning-brief {
        animation: flash-row 0.65s ease-out;
    }

    /* Readonly qty input */
    .qty[readonly] {
        background-color: #e9ecef;
        cursor: not-allowed;
    }

    /* Modal variant rows */
    .modal-variant-row {
        background-color: #f8f9fa;
    }

    .modal-variant-header {
        background-color: #e9ecef;
    }
</style>
@endpush

@push('js')
<script>
(function(){
  const input = document.getElementById('images-input');
  const preview = document.getElementById('images-preview');
  if (!input || !preview) return;

  let selectedFiles = [];

  function setInputFiles(files){
    const dt = new DataTransfer();
    files.forEach(f => dt.items.add(f));
    try { input.files = dt.files; } catch (e) {}
  }

  function renderPreview(){
    preview.innerHTML = '';
    selectedFiles.forEach((file, idx) => {
      const col = document.createElement('div');
      col.className = 'col-6 mb-3';
      const wrap = document.createElement('div');
      wrap.className = 'border rounded overflow-hidden position-relative';

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn btn-danger btn-sm btn-remove-new';
      btn.dataset.index = String(idx);
      btn.textContent = '×';
      btn.style.cssText = 'position:absolute;top:6px;right:6px;z-index:2;line-height:1;padding:2px 8px;';

      const img = document.createElement('img');
      img.className = 'img-fluid d-block w-100';
      img.style.height = 'auto';
      img.style.maxHeight = '240px';
      img.style.objectFit = 'contain';
      const url = URL.createObjectURL(file);
      img.src = url;
      img.onload = () => URL.revokeObjectURL(url);

      wrap.appendChild(btn);
      wrap.appendChild(img);
      col.appendChild(wrap);
      preview.appendChild(col);
    });
  }

  // Helper: compress image via canvas (JPEG)
  const compressImage = (file, maxDim = 1600, quality = 0.8) => new Promise((resolve) => {
    try {
      const img = new Image();
      img.onload = () => {
        let w = img.width, h = img.height;
        if (w > h && w > maxDim) { h = Math.round(h * (maxDim / w)); w = maxDim; }
        else if (h >= w && h > maxDim) { w = Math.round(w * (maxDim / h)); h = maxDim; }
        const canvas = document.createElement('canvas');
        canvas.width = w; canvas.height = h;
        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
        canvas.toBlob((blob) => {
          if (!blob) return resolve(file);
          const extReplaced = file.name.replace(/\.(png|webp|gif|bmp)$/i, '.jpg');
          resolve(new File([blob], extReplaced, { type: 'image/jpeg' }));
        }, 'image/jpeg', quality);
      };
      img.onerror = () => resolve(file);
      img.src = URL.createObjectURL(file);
    } catch (e) { resolve(file); }
  });

  input.addEventListener('change', async function(){
    const files = Array.from(this.files || []);
    selectedFiles = [];
    for (const f of files){
      if (!f || !f.type || !f.type.startsWith('image/')) continue;
      selectedFiles.push(await compressImage(f));
    }
    setInputFiles(selectedFiles);
    renderPreview();
  });

  document.addEventListener('click', function(e){
    const btn = e.target.closest('.btn-remove-new');
    if (!btn) return;
    const idx = parseInt(btn.dataset.index || '-1', 10);
    if (idx >= 0){
      selectedFiles.splice(idx, 1);
      setInputFiles(selectedFiles);
      renderPreview();
    }
  });
})();
</script>
@endpush

@push('js')
<!-- Bootstrap Datepicker -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/js/bootstrap-datepicker.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/locales/bootstrap-datepicker.id.min.js"></script>

<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
(function(){
    const el  = q => document.querySelector(q);
    const els = q => Array.from(document.querySelectorAll(q));
    const fmtInt = n => parseInt(n||0, 10);
    let idx = 0;
    const modal = $('#barangModal');

    // ====== DATEPICKER (Indonesia, dd-mm-yyyy) ======
    function dmY_to_Ymd(s){
        if(!s) return '';
        const [d,m,y] = s.split('-');
        if(!d || !m || !y) return '';
        return `${y}-${m.padStart(2,'0')}-${d.padStart(2,'0')}`;
    }
    function Ymd_to_dmY(s){
        if(!s) return '';
        const [y,m,d] = s.split('-');
        if(!y || !m || !d) return '';
        return `${d.padStart(2,'0')}-${m.padStart(2,'0')}-${y}`;
    }

    $('#tanggal-display').datepicker({
        language: 'id',
        autoclose: true,
        todayHighlight: true,
        format: 'dd-mm-yyyy',
        orientation: 'bottom auto'
    }).on('changeDate', function(){
        const val = $(this).val();
        $('#tanggal-hidden').val(dmY_to_Ymd(val));
    });

    $('#deadline-display').datepicker({
        language: 'id',
        autoclose: true,
        todayHighlight: true,
        clearBtn: true,
        format: 'dd-mm-yyyy',
        orientation: 'bottom auto'
    }).on('changeDate', function(){
        const val = $(this).val();
        $('#deadline-hidden').val(val ? dmY_to_Ymd(val) : '');
    });

    $('#tanggal-display-barang-tiba').datepicker({
        language: 'id',
        autoclose: true,
        todayHighlight: true,
        format: 'dd-mm-yyyy',
        orientation: 'bottom auto'
    }).on('changeDate', function(){
        const val = $(this).val();
        $('#tanggal-hidden').val(dmY_to_Ymd(val));
    });

    $('#deadline-display-barang-tiba').datepicker({
        language: 'id',
        autoclose: true,
        todayHighlight: true,
        clearBtn: true,
        format: 'dd-mm-yyyy',
        orientation: 'bottom auto'
    }).on('changeDate', function(){
        const val = $(this).val();
        $('#deadline-hidden').val(val ? dmY_to_Ymd(val) : '');
    });



    // Saat submit pastikan hidden sudah sinkron
    $('#po-form').on('submit', function(){
        const tDisp = $('#tanggal-display').val();
        const dDisp = $('#deadline-display').val();
        if(tDisp) $('#tanggal-hidden').val(dmY_to_Ymd(tDisp));
        if(dDisp) $('#deadline-hidden').val(dmY_to_Ymd(dDisp));

        const tDisp_barang_tiba = $('#tanggal-display-barang-tiba').val();
        const dDisp_barang_tiba = $('#deadline-display-barang-tiba').val();
        if(tDisp_barang_tiba) $('#tanggal-hidden-barang-tiba').val(dmY_to_Ymd(tDisp_barang_tiba));
        if(dDisp_barang_tiba) $('#deadline-hidden-barang-tiba').val(dmY_to_Ymd(dDisp_barang_tiba));


    });

    // ====== SELECT2 ======
    $(document).ready(function(){
        $('#vendor_id').select2({
            theme: 'bootstrap4',
            placeholder: '-- Pilih Vendor --',
            allowClear: true
        });

        $('.select2-modal').select2({
            theme: 'bootstrap4',
            width: '100%',
            dropdownParent: $('#barangModal'),
            minimumResultsForSearch: 10
        });
    });

    // ================== CEK DUPLIKAT ==================
    function findParentRow(barangId){ return el(`#items-body tr.parent[data-barang-id="${barangId}"]`); }
    function findChildRow(barangId, varianId){ return el(`#items-body tr.child[data-barang-id="${barangId}"][data-varian-id="${varianId}"]`); }
    function isParentSelected(barangId){ return !!findParentRow(barangId); }
    function isVariantSelected(barangId, varianId){ return !!findChildRow(barangId, varianId); }

    // ================== MODAL ==================
    el('#btn-open-modal').addEventListener('click', () => { loadModalParents(); modal.modal('show'); });
    el('#btn-search').addEventListener('click', function(e){ e.preventDefault(); loadModalParents(); });
    $('#modal-per-page, #modal-kategori').on('change', () => loadModalParents(1));
    el('#btn-filter').addEventListener('click', () => loadModalParents(1));
    el('#modal-search').addEventListener('keyup', function(e){ if (e.key === 'Enter') loadModalParents(); });

    let modalRequestId = 0;
    async function loadModalParents(page=1, expandBarangId=null){
        const requestId = ++modalRequestId;
        const url = document.getElementById('barangModal').dataset.url;
        const q = el('#modal-search').value || '';
        const per_page = el('#modal-per-page').value || 10;
        const kategori = el('#modal-kategori').value || '';
        try{
            const params = new URLSearchParams({q, per_page, page, kategori_barang_id: kategori});
            params.set('exclude_barang_ids', els('#items-body tr.parent')
                .filter(row => row.dataset.hasVariants !== '1').map(row => row.dataset.barangId).join(','));
            params.set('exclude_varian_ids', els('#items-body tr.child')
                .map(row => row.dataset.varianId).join(','));
            const res = await fetch(`${url}?${params}`, {headers:{'Accept':'application/json'}});
            if(!res.ok) throw new Error('Gagal memuat data barang.');
            const payload = await res.json().catch(()=>({data:[]}));
            if (requestId !== modalRequestId) return;
            const rows = (payload.data || payload || []).map(r => ({
                ...r,
                has_variants: Array.isArray(r.varians) && r.varians.length > 0
            }));
            renderModalParents(rows, expandBarangId);

        }catch(e){
            if (requestId !== modalRequestId) return;
            Swal.fire({icon:'error', title:'Gagal', text:e.message || 'Gagal memuat data.'});
        }
    }

    function renderModalParents(rows, expandBarangId=null){
        const tbody = el('#modal-tbody');
        const empty = el('#modal-empty');
        tbody.innerHTML = '';
        if (!rows || rows.length === 0){ empty.classList.remove('d-none'); return; }
        empty.classList.add('d-none');

        rows.forEach((row,i)=>{
            const selected = isParentSelected(row.id);
            const tr = document.createElement('tr');
            tr.className = 'modal-parent-row';
            tr.dataset.barang = JSON.stringify(row);

            const btnAddParent = row.has_variants
                ? ``
                : `<button class="btn btn-sm ${selected ? 'btn-secondary' : 'btn-success'} btn-add-parent" ${selected ? 'disabled' : ''}>
                        ${selected ? 'Dipilih' : '+ Tambah'}
                   </button>`;

            const btnVariants = row.has_variants
                ? `<button class="btn btn-sm btn-info btn-variants" data-loaded="0">Varian</button>`
                : ``;

            tr.innerHTML = `
                <td>${i+1}</td>
                <td>${row.kode_barang || '-'}</td>
                <td>${row.nama_barang || '-'}</td>
                <td>${row.satuan || '-'}</td>
                <td class="text-center">
                    <div class="btn-group btn-group-sm">
                        ${btnAddParent}
                        ${btnVariants}
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });

        tbody.querySelectorAll('.btn-add-parent:not([disabled])').forEach(btn=>{
            btn.addEventListener('click', (e)=>{
                const barang = JSON.parse(e.currentTarget.closest('tr').dataset.barang);
                addOrCreateParent(barang, /*hasVar*/ false, /*increment*/ true);
                e.currentTarget.closest('tr').remove();
                loadModalParents();
            });
        });

        tbody.querySelectorAll('.btn-variants').forEach(btn=>{
            btn.addEventListener('click', async (e)=>{
                const parentTr = e.currentTarget.closest('tr');
                const barang = JSON.parse(parentTr.dataset.barang);
                let varians = (barang.varians && Array.isArray(barang.varians)) ? barang.varians : null;

                if (!varians) {
                    try {
                        const resp = await fetch(`/inbound/ajax/barangs/${barang.id}/varians`, {headers:{'Accept':'application/json'}});
                        if(!resp.ok) throw new Error('Gagal memuat varian.');
                        varians = await resp.json();
                        if (!Array.isArray(varians)) varians = [];
                    } catch (err) {
                        Swal.fire({icon:'error', title:'Gagal', text: err.message || 'Gagal memuat varian.'});
                        varians = [];
                    }
                }

                toggleRenderVariantsUnder(parentTr, barang, varians||[]);
            });
        });
        if (expandBarangId !== null) {
            const parent = Array.from(tbody.querySelectorAll('.modal-parent-row'))
                .find(row => String(JSON.parse(row.dataset.barang).id) === String(expandBarangId));
            parent?.querySelector('.btn-variants')?.click();
        }
    }

    function toggleRenderVariantsUnder(parentTr, barang, varians){
        const next = parentTr.nextElementSibling;
        if (next && next.classList.contains('modal-variant-header')){
            let cur = next;
            while (cur && !cur.classList.contains('modal-parent-row')){
                const rm = cur; cur = cur.nextElementSibling; rm.remove();
            }
            return;
        }

        const header = document.createElement('tr');
        header.className = 'modal-variant-header';
        header.innerHTML = `
            <td></td>
            <td colspan="3" class="text-muted small">Kode Barcode &nbsp; | &nbsp; Tipe/Ukuran/Warna</td>
            <td class="text-center text-muted small">Aksi</td>
        `;
        parentTr.insertAdjacentElement('afterend', header);

        varians.forEach(v=>{
            const already = isVariantSelected(barang.id, v.id);
            const trv = document.createElement('tr');
            trv.className = 'modal-variant-row';
            trv.innerHTML = `
                <td></td>
                <td>${v.barcode_varian || '-'}</td>
                <td colspan="2">${v.label || '-'}</td>
                <td class="text-center">
                    <button class="btn btn-sm ${already ? 'btn-secondary' : 'btn-success'} btn-add-child"
                        ${already ? 'disabled' : '' }
                        data-parent='${JSON.stringify(barang).replace(/'/g,"&apos;")}'
                        data-var='${JSON.stringify(v).replace(/'/g,"&apos;")}'>
                        ${already ? 'Dipilih' : '+ Tambah'}
                    </button>
                </td>
            `;
            header.insertAdjacentElement('afterend', trv);

            const btn = trv.querySelector('.btn-add-child:not([disabled])');
            if (btn){
                btn.addEventListener('click', ()=>{
                    const b = JSON.parse(btn.dataset.parent.replace(/&apos;/g,"'"));
                    const v = JSON.parse(btn.dataset.var.replace(/&apos;/g,"'"));
                    addOrIncrementChild(b, v);
                    trv.remove();
                    loadModalParents(1, b.id);
                });
            }
        });
    }

    // ================== TABEL UTAMA ==================
    function addOrCreateParent(barang, hasVar, increment){
        const existing = findParentRow(barang.id);
        if (existing){
            if (!hasVar && increment){
                const qty = existing.querySelector('.qty');
                qty.value = fmtInt(qty.value) + 1;
            }
            syncParentQty(existing);
            recalcTotal();
            flashRow(existing);
            return existing;
        }

        const qtyPoVal = (typeof barang.total !== 'undefined' && barang.total !== null)
            ? barang.total
            : (barang.qty_po || '');
        const tpl = document.getElementById('tpl-parent-row').innerHTML
            .replaceAll('__IDX__', idx)
            .replaceAll('__BARANG_ID__', barang.id)
            .replaceAll('__BARANG_NAMA__', (barang.nama_barang||'-'))
            .replaceAll('__KODE__', (barang.kode_barang||'-'))
            .replaceAll('__SATUAN__', (barang.satuan||'-'))
            .replaceAll('__HAS_VARIANTS__', hasVar ? '1' : '0')
            .replaceAll('__QTYPO__', (qtyPoVal !== '' ? qtyPoVal : '-'));

        const wrap = document.createElement('tbody');
        wrap.innerHTML = tpl;
        const row = wrap.firstElementChild;
        el('#items-body').appendChild(row);

        const qtyInput = row.querySelector('.qty');
        if (hasVar){
            qtyInput.value = 0;
            qtyInput.readOnly = true;
            qtyInput.setAttribute('tabindex','-1');
            qtyInput.title = 'Qty ditentukan oleh total varian';
        }else if (increment){
            qtyInput.value = fmtInt(qtyInput.value);
        }

        bindRowEvents(row);
        idx++;
        syncParentQty(row);
        recalcTotal();
        return row;
    }

    function ensureParentFor(barang){
        let parent = findParentRow(barang.id);
        if (!parent){
            parent = addOrCreateParent(barang, /*hasVar*/ true, /*increment*/ false);
        }
        return parent;
    }

    function addOrIncrementChild(barang, varian){
        const dup = findChildRow(barang.id, varian.id);
        if (dup){
            const qty = dup.querySelector('.qty-child');
            qty.value = fmtInt(qty.value) + 1;
            const parent = findParentRow(barang.id);
            syncParentQty(parent);
            recalcTotal();
            flashRow(dup);
            return;
        }

        const parent = ensureParentFor(barang);
        const parentIdx = parent.dataset.itemIndex;
        const chCountEl = parent.querySelector('.child-count');
        const chIdx = fmtInt(chCountEl.value);

        const tpl = document.getElementById('tpl-child-row').innerHTML
            .replaceAll('__PARENT_IDX__', parentIdx)
            .replaceAll('__CH_IDX__', chIdx)
            .replaceAll('__BARANG_ID__', barang.id)
            .replaceAll('__VARIAN_ID__', varian.id)
            .replaceAll('__BARCODE__', (varian.barcode_varian||'-'))
            .replaceAll('__VARIAN_LABEL__', (varian.label||'-'))
            .replaceAll('__SATUAN__', (barang.satuan||'-'));

        const wrap = document.createElement('tbody');
        wrap.innerHTML = tpl;
        const child = wrap.firstElementChild;

        let insertAfter = parent;
        while (insertAfter.nextElementSibling && insertAfter.nextElementSibling.classList.contains('child') && insertAfter.nextElementSibling.dataset.parentIndex === parentIdx){
            insertAfter = insertAfter.nextElementSibling;
        }
        insertAfter.insertAdjacentElement('afterend', child);

        chCountEl.value = chIdx + 1;
        bindChildEvents(child);

        syncParentQty(parent);
        recalcTotal();
        flashRow(child);
    }

    function syncParentQty(parentRow){
        if (!parentRow) return;
        const hasVar = parentRow.dataset.hasVariants === '1';
        const qtyInput = parentRow.querySelector('.qty');
        if (!qtyInput) return;

        if (hasVar){
            const parentIdx = parentRow.dataset.itemIndex;
            let sum = 0;
            els(`#items-body tr.child[data-parent-index="${parentIdx}"] .qty-child`).forEach(inp => sum += fmtInt(inp.value));
            qtyInput.value = sum;
            qtyInput.readOnly = true;
            qtyInput.classList.add('is-readonly');
            parentRow.querySelector('.child-count').value =
                els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).length;
        } else {
            qtyInput.readOnly = false;
            qtyInput.classList.remove('is-readonly');
        }
    }

    function bindRowEvents(row){
        const qty = row.querySelector('.qty');
        qty && qty.addEventListener('input', ()=>{
            if (row.dataset.hasVariants === '1'){
                syncParentQty(row);
            }
            recalcTotal();
        });

        const btnToggle = row.querySelector('.btn-toggle-child');
        if (btnToggle){
            btnToggle.addEventListener('click', ()=>{
                const parentIdx = row.dataset.itemIndex;
                els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(c=>c.classList.toggle('d-none'));
            });
        }

        const btnRemove = row.querySelector('.btn-remove-parent');
        btnRemove && btnRemove.addEventListener('click', ()=>{
            const parentIdx = row.dataset.itemIndex;
            els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(c=>c.remove());
            row.remove();
            recalcTotal();
        });
    }

    function bindChildEvents(childRow){
        const qty = childRow.querySelector('.qty-child');
        qty && qty.addEventListener('input', ()=>{
            const parent = els(`#items-body tr.parent[data-item-index="${childRow.dataset.parentIndex}"]`)[0];
            syncParentQty(parent);
            recalcTotal();
        });

        const btnRemove = childRow.querySelector('.btn-remove-child');
        btnRemove && btnRemove.addEventListener('click', ()=>{
            const parentIdx = childRow.dataset.parentIndex;
            childRow.remove();

            const parent = els(`#items-body tr.parent[data-item-index="${parentIdx}"]`)[0];
            if (parent){
                const sisaChild = els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).length;
                parent.querySelector('.child-count').value = sisaChild;

                if (parent.dataset.hasVariants === '1'){
                    if (sisaChild === 0){
                        parent.remove();
                    } else {
                        syncParentQty(parent);
                    }
                }
            }
            recalcTotal();
        });
    }

    // ================== SCAN BARCODE ==================
    const scanInput = document.getElementById('scan-barcode');
    scanInput.addEventListener('keydown', async function(e){
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const code = this.value.trim();
        if (!code) return;

        try {
            const res = await fetch(`{{ route('ajax.barangs.lookup') }}?barcode=${encodeURIComponent(code)}`, { headers: {'Accept':'application/json'} });
            if (!res.ok){
                if (res.status === 404){
                    Swal.fire({icon:'warning', title:'Tidak Ditemukan', text:'Barcode tidak dikenali.'});
                    this.value = '';
                    return;
                }
                throw new Error('Lookup gagal');
            }
            const data = await res.json();

            if (data.type === 'varian' && data.barang && data.varian){
                addOrIncrementChild(data.barang, data.varian);
            } else if (data.type === 'barang' && data.barang){
                let hasVar = !!data.has_variants;
                if (typeof data.has_variants === 'undefined') {
                    try {
                        const resp = await fetch(`/inbound/ajax/barangs/${data.barang.id}/varians`, {headers:{'Accept':'application/json'}});
                        const arr = await resp.json();
                        hasVar = Array.isArray(arr) && arr.length > 0;
                    } catch { hasVar = false; }
                }

                if (hasVar){
                    Swal.fire({icon:'warning', title:'Wajib Scan Varian', text:'Barang ini memiliki varian. Silakan scan barcode VARIAN (bukan barcode barang induk).'});
                } else {
                    addOrCreateParent({...data.barang}, /*hasVar*/ false, /*increment*/ true);
                }
            } else {
                Swal.fire({icon:'warning', title:'Tidak Dikenali', text:'Barcode tidak dikenali.'});
            }
        } catch (err){
            Swal.fire({icon:'error', title:'Gagal', text:err.message || 'Gagal membaca barcode.'});
        } finally {
            this.value = '';
        }
    });

    // ================== TOTAL QTY ==================
    function recalcTotal(){
        let totalQty = 0;
        els('#items-body tr.parent').forEach(parent=>{
            const hasVar = parent.dataset.hasVariants === '1';
            syncParentQty(parent);
            totalQty += fmtInt(parent.querySelector('.qty').value || 0);
        });
        el('#total-qty').textContent = totalQty;
    }

    // ================== UTIL ==================
    function flashRow(row){
        row.classList.add('table-warning-brief');
        row.scrollIntoView({behavior:'smooth', block:'nearest'});
        setTimeout(()=>row.classList.remove('table-warning-brief'), 650);
    }
    function disableBtn(btn){
        btn.classList.remove('btn-success');
        btn.classList.add('btn-secondary');
        btn.setAttribute('disabled','disabled');
        btn.textContent='Dipilih';
    }

    // === REHYDRATE dari old('items') saat validasi gagal ===
    function hydrateOldItems() {
        const oldItems = @json(old('items', []));
        if (!oldItems || Object.keys(oldItems).length === 0) return;

        // Reset table
        document.querySelector('#items-body').innerHTML = '';
        idx = 0;

        // Urutkan berdasarkan key supaya stabil
        const keys = Object.keys(oldItems).sort((a,b)=>parseInt(a)-parseInt(b));

        keys.forEach((k) => {
            const row = oldItems[k] || {};
            const meta = (row['__meta'] || {});
            const hasVar = String(meta['has_variants'] || '0') === '1' || (row['varian'] && Object.keys(row['varian']).length > 0);

            // Bangun objek barang dari meta (tanpa fetch)
            const barang = {
                id: row['barang_id'],
                nama_barang: meta['barang_nama'] || '-',
                kode_barang: meta['kode'] || '-',
                satuan: meta['satuan'] || (row['satuan'] || '-'),
                qty_po: meta['qty_po'] || ''
            };

            // Set idx = key lama agar name[] konsisten
            idx = parseInt(k, 10);
            const parentEl = addOrCreateParent(barang, /*hasVar*/ hasVar, /*increment*/ false);

            // Set qty parent jika non-varian
            if (!hasVar) {
                const qty = parseInt(row['qty'] || 0, 10);
                const inp = parentEl.querySelector('.qty');
                inp.value = isNaN(qty) ? 0 : qty;
            }

            // Hydrate varian jika ada
            const varGroup = row['varian'] || {};
            const metaVarGroup = row['__meta_var'] || {};
            Object.keys(varGroup).sort((a,b)=>parseInt(a)-parseInt(b)).forEach((ck) => {
                const ch = varGroup[ck] || {};
                const chMeta = metaVarGroup[ck] || {};

                const varian = {
                    id: ch['barang_varian_id'],
                    barcode_varian: chMeta['barcode'] || '-',
                    label: chMeta['label'] || '-',
                };

                // Tambahkan child (default +1) lalu timpa qty sesuai old
                addOrIncrementChild(barang, varian);

                const parentIdx = parentEl.dataset.itemIndex;
                const childRow = document.querySelector(`#items-body tr.child[data-parent-index="${parentIdx}"][data-varian-id="${varian.id}"]`);
                if (childRow) {
                    const q = parseInt(ch['qty'] || 0, 10);
                    childRow.querySelector('.qty-child').value = isNaN(q) ? 0 : q;
                }
            });

            // Sinkron qty parent setelah varian di-set
            syncParentQty(parentEl);
        });

        // Setelah semua, hitung total
        recalcTotal();
    }

    // Panggil rehydrate TERAKHIR setelah helper siap
    $(document).ready(function(){
        hydrateOldItems();
    });
})();
</script>
@endpush
