@extends('layouts.app')

@section('title', 'Tambah Pengeluaran Antar Gudang')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-dolly text-primary"></i> Tambah Pengeluaran Antar Gudang</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('pengeluaran_antar_gudangs.index') }}">Pengeluaran
                                    Antar Gudang
                                    Barang</a></li>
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
                <div id="ajax-error" class="alert alert-danger my-2 d-none"></div>
                <div id="ajax-success" class="alert alert-success my-2 d-none"></div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <form action="{{ route('pengeluaran_antar_gudangs.store') }}" method="POST" id="out-form"
                    enctype="multipart/form-data">@csrf
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="card card-primary card-outline">
                                <div class="card-header"><strong>Informasi Pengeluaran Antar Gudang</strong></div>
                                <div class="card-body">
                                    @php
                                        $tglOld = old('tanggal', now()->toDateString());
                                        $tglDisp = \Carbon\Carbon::parse($tglOld)->format('d-m-Y');
                                    @endphp
                                    <div class="form-group"><label>Nomor (opsional)</label><input type="text"
                                            name="nomor" class="form-control" placeholder="Otomatis jika dikosongkan"
                                            value="{{ old('nomor') }}"></div>
                                    <div class="form-group"><label>Tanggal <span class="text-danger">*</span></label><input
                                            type="hidden" name="tanggal" id="tanggal-hidden"
                                            value="{{ $tglOld }}"><input type="text" id="tanggal-display"
                                            class="form-control datepicker" value="{{ $tglDisp }}" autocomplete="off"
                                            required></div>
                                    <div class="form-group"><label>Gudang Asal <span
                                                class="text-danger">*</span></label><select name="gudang_asal_id"
                                            id="gudang_asal_id" class="form-control" required
                                            data-placeholder="-- Pilih Gudang Asal --" style="width: 100%">
                                            <option value=""></option>
                                            @foreach ($gudangs as $c)
                                                <option value="{{ $c->id }}"
                                                    {{ old('gudang_asal_id') == $c->id ? 'selected' : '' }}>
                                                    {{ $c->nama_gudang }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group"><label>Gudang Tujuan <span class="text-danger">*</span></label><select
                                            name="gudang_tujuan_id" id="gudang_tujuan_id" class="form-control"
                                            data-placeholder="-- Pilih Gudang Tujuan --" required style="width: 100%">
                                            <option value=""></option>
                                            @foreach ($gudangs as $g)
                                                <option value="{{ $g->id }}"
                                                    {{ old('gudang_tujuan_id') == $g->id ? 'selected' : '' }}>
                                                    {{ $g->nama_gudang }}
                                                </option>
                                            @endforeach
                                        </select></div>
                                    <div class="form-group mb-0"><label>Catatan</label>
                                        <textarea name="catatan" rows="3" class="form-control" placeholder="(opsional)">{{ old('catatan') }}</textarea>
                                    </div>

                                    <div class="form-group mt-3">
                                        <label class="d-block">Lampiran Gambar (bisa lebih dari 1)</label>
                                        <input type="file" name="images[]" id="images-input" multiple accept="image/*"
                                            class="form-control-file">
                                        <small class="text-muted d-block">Pilih satu atau beberapa foto. Pratinjau akan
                                            muncul di bawah.</small>
                                        <div id="images-preview" class="row mt-2"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="card card-primary card-outline">
                                <div class="card-header d-flex justify-content-between align-items-center"><strong>Detail
                                        Barang</strong>
                                    <div class="d-flex align-items-center">
                                        <div class="input-group input-group-sm mr-2" style="width: 260px;">
                                            <div class="input-group-prepend"><span class="input-group-text"><i
                                                        class="fas fa-barcode"></i></span></div><input type="text"
                                                id="scan-barcode" class="form-control"
                                                placeholder="Scan barcode di sini...">
                                        </div>
                                        <button type="button" class="btn btn-success btn-sm" id="btn-open-modal"><i
                                                class="fas fa-plus"></i> Tambah Barang</button>
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div id="summary-bar" class="border-bottom p-2 bg-white">
                                        <div class="d-flex flex-wrap align-items-center">
                                            <div class="mr-4 mb-1">
                                                <small class="text-muted">Jumlah Barang:</small>
                                                <strong id="sum-items-count">0</strong>
                                            </div>
                                            <div class="mr-4 mb-1">
                                                <small class="text-muted">Jumlah Qty Order:</small>
                                                <strong id="sum-order-qty">0</strong>
                                            </div>
                                            <div class="mr-4 mb-1">
                                                <small class="text-muted">Jumlah Qty:</small>
                                                <strong id="sum-scanned-qty">0</strong>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped mb-0" id="items-table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th style="width:40px;"></th>
                                                    <th>Barang / Varian</th>
                                                    <th style="width:110px;">Satuan</th>
                                                    <th style="width:130px;" class="text-right th-order-qty d-none">Qty
                                                        Order</th>
                                                    <th style="width:130px;" class="text-right">Qty</th>
                                                    <th style="width:80px;" class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody id="items-body"></tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="3" class="text-right" id="tfoot-total-label">Total
                                                        Qty</th>
                                                    <th class="text-right" id="total-qty">0</th>
                                                    <th></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer text-right"><a
                                        href="{{ route('pengeluaran_antar_gudangs.index') }}"
                                        class="btn btn-secondary mr-2"><i class="fas fa-arrow-left"></i>
                                        Kembali</a><button type="button" class="btn btn-primary" id="btn-submit"><i
                                            class="fas fa-save"></i>
                                        <span class="btn-text">Simpan</span></button></div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </div>

    {{-- ============ MODAL PILIH BARANG ============ --}}
    <div class="modal fade" id="barangModal" tabindex="-1" role="dialog" aria-labelledby="barangModalLabel"
        aria-hidden="true" data-url="{{ route('ajax.barangs.modal') }}">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-box-open"></i> Tambah Barang</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="mr-3">
                            <label class="mb-0 small">Baris Per Halaman</label>
                            <select id="modal-per-page" class="form-control form-control-sm select2-modal"
                                style="width:120px;">
                                <option>10</option>
                                <option>25</option>
                                <option>50</option>
                            </select>
                        </div>
                        <div class="btn-group btn-group-toggle mr-2" data-toggle="buttons" title="Mode List">
                            <label class="btn btn-outline-secondary btn-sm active">
                                <input type="radio" checked> <i class="fas fa-list"></i>
                            </label>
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
                    <small class="text-muted mr-auto">Barang yang memiliki varian <strong>wajib</strong> dipilih
                        per-variannya.</small>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    {{-- =================== TEMPLATE BARIS =================== --}}
    <template id="tpl-parent-row">
        <tr class="item-row parent" data-item-index="__IDX__" data-barang-id="__BARANG_ID__"
            data-has-variants="__HAS_VARIANTS__">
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
                <input type="hidden" name="items[__IDX__][customer_order_barang_id]" class="cob-id-parent"
                    value="">
                <input type="hidden" class="child-count" value="0">

                {{-- META untuk rehydrate saat validasi gagal --}}
                <input type="hidden" name="items[__IDX__][__meta][barang_nama]" value="__BARANG_NAMA__">
                <input type="hidden" name="items[__IDX__][__meta][kode]" value="__KODE__">
                <input type="hidden" name="items[__IDX__][__meta][satuan]" value="__SATUAN__">
                <input type="hidden" name="items[__IDX__][__meta][has_variants]" value="__HAS_VARIANTS__">
            </td>
            <td class="align-middle satuan">__SATUAN__</td>
            <td class="align-middle text-right order-qty d-none"><span class="order-qty-value">-</span></td>
            <td class="align-middle text-right">
                <input type="number" class="form-control form-control-sm text-right qty" name="items[__IDX__][qty]"
                    value="1" min="0" step="1">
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
        <tr class="item-row child" data-parent-index="__PARENT_IDX__" data-barang-id="__BARANG_ID__"
            data-varian-id="__VARIAN_ID__">
            <td class="text-center align-middle"><i class="fas fa-level-up-alt fa-rotate-90 text-secondary"></i></td>
            <td class="align-middle">
                <span class="text-muted small d-block">Kode Barcode</span>
                <strong class="title barcode">__BARCODE__</strong>
                <div class="small">__VARIAN_LABEL__</div>

                <input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][barang_id]" value="__BARANG_ID__">
                <input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][barang_varian_id]"
                    value="__VARIAN_ID__">
                <input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][satuan]" value="__SATUAN__">
                <input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][customer_order_barang_id]"
                    class="cob-id-child" value="">

                {{-- META varian untuk rehydrate --}}
                <input type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][barcode]" value="__BARCODE__">
                <input type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][label]"
                    value="__VARIAN_LABEL__">
            </td>
            <td class="align-middle satuan">__SATUAN__</td>
            <td class="align-middle text-right order-qty d-none"><span class="order-qty-value">-</span></td>
            <td class="align-middle text-right">
                <input type="number" class="form-control form-control-sm text-right qty-child"
                    name="items[__PARENT_IDX__][varian][__CH_IDX__][qty]" value="1" min="0" step="1">
            </td>
            <td class="text-center align-middle">
                <button type="button" class="btn btn-sm btn-danger btn-remove-child" title="Hapus">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    </template>
    @push('css')
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker.min.css"
            rel="stylesheet" />
        <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2/css/select2.min.css">
        <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
        <style>
            .item-row.child {
                background: #f8f9fa
            }

            .qty[readonly] {
                background: #fff;
                /* keep inputs white even when readonly */
                cursor: not-allowed
            }

            .modal-variant-row {
                background: #f8f9fa
            }

            .modal-variant-header {
                background: #e9ecef
            }

            .table-warning-brief {
                animation: flashRow .65s ease-in-out;
            }

            @keyframes flashRow {
                from {
                    background: #fff3cd;
                }

                to {
                    background: transparent;
                }
            }

            .datepicker {
                z-index: 1150 !important
            }

            /* Highlight mismatch between order qty and scanned qty */
            .qty.mismatch,
            .qty-child.mismatch {
                background-color: #fff !important;
                /* keep inputs white on mismatch */
                border-color: #dc3545 !important;
                /* stronger red border */
                color: inherit;
            }

            .item-row.row-mismatch>td {
                background-color: #f8d7da !important;
            }

            /* Optional subtle look for order qty column */
            .order-qty .order-qty-value {
                color: #495057;
            }

            /* Stronger borders for qty inputs to contrast on red/white backgrounds */
            #items-table input.qty,
            #items-table input.qty-child {
                border: 2px solid #000 !important;
                box-shadow: none !important;
            }

            #items-table input.qty:focus,
            #items-table input.qty-child:focus {
                border-color: #000 !important;
                box-shadow: 0 0 0 .15rem rgba(0, 0, 0, 0.06) !important;
            }

            /* Stronger row separators for items table */
            #items-table thead th {
                border-bottom: 2px solid #000 !important;
            }

            #items-table tbody tr td {
                border-top: 2px solid #000 !important;
            }

            #items-table tfoot th {
                border-top: 2px solid #000 !important;
            }

            /* Hide toggle button when item has no variants */
            #items-table tr.parent[data-has-variants="0"] .btn-toggle-child {
                display: none !important;
            }
        </style>
    @endpush
    @push('js')
        <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/js/bootstrap-datepicker.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/locales/bootstrap-datepicker.id.min.js">
        </script>
        <script src="{{ \URL::to('/') }}/plugins/select2/js/select2.full.min.js"></script>
        <script src="{{ \URL::to('/') }}/plugins/sweetalert2/sweetalert2.all.min.js"></script>
        <script>
            // Disable console.log when APP_DEBUG=false
            (function() {
                try {
                    var __APP_DEBUG__ = {!! json_encode(config('app.debug')) !!};
                    if (!__APP_DEBUG__ && typeof console !== 'undefined' && typeof console.log === 'function') {
                        console.log = function() {};
                    }
                } catch (e) {}
            })();
            (function() {
                // Preview new images selection
                const imgInput = document.getElementById('images-input');
                const imgPreview = document.getElementById('images-preview');
                let selectedImgs = [];

                function setImgInputFiles(files) {
                    const dt = new DataTransfer();
                    files.forEach(f => dt.items.add(f));
                    try {
                        imgInput.files = dt.files;
                    } catch (e) {}
                }

                function renderImgPreview() {
                    if (!imgPreview) return;
                    imgPreview.innerHTML = '';
                    selectedImgs.forEach((file, i) => {
                        const col = document.createElement('div');
                        col.className = 'col-6 col-md-4 mb-3';
                        const wrap = document.createElement('div');
                        wrap.className = 'border rounded overflow-hidden position-relative';
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn-danger btn-sm btn-remove-new';
                        btn.dataset.index = String(i);
                        btn.textContent = '×';
                        btn.style.cssText =
                            'position:absolute;top:6px;right:6px;z-index:2;line-height:1;padding:2px 8px;';
                        const img = document.createElement('img');
                        img.className = 'img-fluid d-block w-100';
                        img.style.objectFit = 'contain';
                        img.style.maxHeight = '240px';
                        const url = URL.createObjectURL(file);
                        img.src = url;
                        img.onload = () => URL.revokeObjectURL(url);
                        wrap.appendChild(btn);
                        wrap.appendChild(img);
                        col.appendChild(wrap);
                        imgPreview.appendChild(col);
                    });
                }
                const compressImg = (file, maxDim = 1600, quality = 0.8) => new Promise((resolve) => {
                    try {
                        const im = new Image();
                        im.onload = () => {
                            let w = im.width,
                                h = im.height;
                            if (w > h && w > maxDim) {
                                h = Math.round(h * (maxDim / w));
                                w = maxDim;
                            } else if (h >= w && h > maxDim) {
                                w = Math.round(w * (maxDim / h));
                                h = maxDim;
                            }
                            const cvs = document.createElement('canvas');
                            cvs.width = w;
                            cvs.height = h;
                            cvs.getContext('2d').drawImage(im, 0, 0, w, h);
                            cvs.toBlob((blob) => {
                                if (!blob) return resolve(file);
                                const name = file.name.replace(/\.(png|webp|gif|bmp)$/i, '.jpg');
                                resolve(new File([blob], name, {
                                    type: 'image/jpeg'
                                }));
                            }, 'image/jpeg', quality);
                        };
                        im.onerror = () => resolve(file);
                        im.src = URL.createObjectURL(file);
                    } catch (e) {
                        resolve(file);
                    }
                });
                if (imgInput && imgPreview) {
                    imgInput.addEventListener('change', async function() {
                        const files = Array.from(this.files || []);
                        selectedImgs = [];
                        for (const f of files) {
                            if (!f || !f.type || !f.type.startsWith('image/')) continue;
                            selectedImgs.push(await compressImg(f));
                        }
                        setImgInputFiles(selectedImgs);
                        renderImgPreview();
                    });
                    document.addEventListener('click', function(e) {
                        const btn = e.target.closest('.btn-remove-new');
                        if (!btn) return;
                        const idx = parseInt(btn.dataset.index || '-1', 10);
                        if (idx >= 0) {
                            selectedImgs.splice(idx, 1);
                            setImgInputFiles(selectedImgs);
                            renderImgPreview();
                        }
                    });
                }

                const el = q => document.querySelector(q),
                    els = q => Array.from(document.querySelectorAll(q));
                const fmtInt = n => parseInt(n || 0, 10);
                let idx = 0;
                const modal = $('#barangModal');

                function dmY_to_Ymd(s) {
                    if (!s) return '';
                    const [d, m, y] = s.split('-');
                    return `${y}-${m.padStart(2,'0')}-${d.padStart(2,'0')}`;
                }
                $('#tanggal-display').datepicker({
                    language: 'id',
                    autoclose: true,
                    todayHighlight: true,
                    format: 'dd-mm-yyyy',
                    orientation: 'bottom auto'
                }).on('changeDate', function() {
                    $('#tanggal-hidden').val(dmY_to_Ymd($(this).val()));
                });
                $(document).ready(function() {
                    const tDisp = $('#tanggal-display').val();
                    if (tDisp) $('#tanggal-hidden').val(dmY_to_Ymd(tDisp));
                    $('#gudang_asal_id').select2({
                        theme: 'bootstrap4',
                        placeholder: '-- Pilih Gudang Asal --',
                        allowClear: true
                    });
                    $('#gudang_tujuan_id').select2({
                        theme: 'bootstrap4',
                        placeholder: '-- Pilih Gudang Tujuan--',
                        allowClear: true
                    });
             
                    $('#modal-per-page').select2({
                        theme: 'bootstrap4',
                        dropdownParent: $('#barangModal'),
                        minimumResultsForSearch: -1
                    });
                });
                // Ensure open Select2 is closed when modal/Swal opens
                $(document).on('show.bs.modal', '#barangModal', function() {
                    try {
                        $('.select2-hidden-accessible').select2('close');
                    } catch (e) {}
                });
                // Patch Swal.fire: close any open select2 dropdown, and prevent outside-click dismiss
                if (window.Swal && typeof Swal.fire === 'function') {
                    const __origSwalFire = Swal.fire.bind(Swal);
                    Swal.fire = function() {
                        try {
                            $('.select2-hidden-accessible').select2('close');
                        } catch (e) {}
                        const args = Array.from(arguments);
                        if (args.length === 1 && typeof args[0] === 'object' && args[0] !== null) {
                            const cfg = Object.assign({
                                allowOutsideClick: false
                            }, args[0]);
                            return __origSwalFire(cfg);
                        }
                        if (args.length >= 1 && typeof args[0] === 'string') {
                            const title = args[0];
                            const text = args.length > 1 ? args[1] : undefined;
                            const icon = args.length > 2 ? args[2] : undefined;
                            return __origSwalFire({
                                title,
                                text,
                                icon,
                                allowOutsideClick: false
                            });
                        }
                        // Fallback
                        return __origSwalFire({
                            allowOutsideClick: false
                        });
                    };
                }

                function findParentRow(id) {
                    return el(`#items-body tr.parent[data-barang-id="${id}"]`);
                }

                function findChildRow(bid, vid) {
                    return el(`#items-body tr.child[data-barang-id="${bid}"][data-varian-id="${vid}"]`);
                }

                function isParentSelected(id) {
                    return !!findParentRow(id);
                }

                function isVariantSelected(bid, vid) {
                    return !!findChildRow(bid, vid);
                }

                el('#btn-open-modal').addEventListener('click', () => {
                    loadModalParents();
                    modal.modal('show');
                });
                el('#btn-search').addEventListener('click', e => {
                    e.preventDefault();
                    loadModalParents();
                });
                el('#modal-per-page').addEventListener('change', loadModalParents);
                el('#btn-filter').addEventListener('click', loadModalParents);
                el('#modal-search').addEventListener('keyup', e => {
                    if (e.key === 'Enter') loadModalParents();
                });
                async function loadModalParents(page = 1) {
                    const url = document.getElementById('barangModal').dataset.url;
                    const q = el('#modal-search').value || '';
                    const per_page = el('#modal-per-page').value || 10;
                    try {
                        const res = await fetch(`${url}?q=${encodeURIComponent(q)}&per_page=${per_page}&page=${page}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) throw new Error('Gagal memuat data barang.');
                        const payload = await res.json().catch(() => ({
                            data: []
                        }));
                        const rows = (payload.data || payload || []).map(r => ({
                            ...r,
                            has_variants: Array.isArray(r.varians) && r.varians.length > 0
                        }));
                        renderModalParents(rows);
                        setTimeout(() => {
                            $('.select2-modal').select2({
                                theme: 'bootstrap4',
                                width: '100%',
                                dropdownParent: $('#barangModal'),
                                minimumResultsForSearch: 10
                            });
                        }, 100);
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: e.message || 'Gagal memuat data.'
                        });
                    }
                }

                function renderModalParents(rows) {
                    const tbody = el('#modal-tbody');
                    const empty = el('#modal-empty');
                    tbody.innerHTML = '';
                    if (!rows || rows.length === 0) {
                        empty.classList.remove('d-none');
                        return;
                    }
                    empty.classList.add('d-none');
                    rows.forEach((row, i) => {
                        const selected = isParentSelected(row.id);
                        const tr = document.createElement('tr');
                        tr.className = 'modal-parent-row';
                        tr.dataset.barang = JSON.stringify(row);
                        const btnAddParent = row.has_variants ? `` :
                            `<button class="btn btn-sm ${selected?'btn-secondary':'btn-success'} btn-add-parent" ${selected?'disabled':''}>${selected?'Dipilih':'+ Tambah'}</button>`;
                        const btnVariants = row.has_variants ?
                            `<button class="btn btn-sm btn-info btn-variants" data-loaded="0">Varian</button>` : ``;
                        tr.innerHTML =
                            `<td>${i+1}</td><td>${row.kode_barang||'-'}</td><td>${row.nama_barang||'-'}</td><td>${row.satuan||'-'}</td><td class="text-center"><div class="btn-group btn-group-sm">${btnAddParent}${btnVariants}</div></td>`;
                        tbody.appendChild(tr);
                    });
                    tbody.querySelectorAll('.btn-add-parent:not([disabled])').forEach(btn => {
                        btn.addEventListener('click', e => {
                            const b = JSON.parse(e.currentTarget.closest('tr').dataset.barang);
                            addOrCreateParent(b, false, true);
                            disableBtn(e.currentTarget);
                        });
                    });
                    tbody.querySelectorAll('.btn-variants').forEach(btn => {
                        btn.addEventListener('click', async e => {
                            const parentTr = e.currentTarget.closest('tr');
                            const b = JSON.parse(parentTr.dataset.barang);
                            let varians = (b.varians && Array.isArray(b.varians)) ? b.varians : null;
                            if (!varians) {
                                try {
                                    const resp = await fetch(`/inbound/ajax/barangs/${b.id}/varians`, {
                                        headers: {
                                            'Accept': 'application/json'
                                        }
                                    });
                                    if (!resp.ok) throw new Error('Gagal memuat varian.');
                                    varians = await resp.json();
                                    if (!Array.isArray(varians)) varians = [];
                                } catch (err) {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Gagal',
                                        text: err.message || 'Gagal memuat varian.'
                                    });
                                    varians = [];
                                }
                            }
                            toggleRenderVariantsUnder(parentTr, b, varians || []);
                        });
                    });
                }

                function toggleRenderVariantsUnder(parentTr, barang, varians) {
                    const next = parentTr.nextElementSibling;
                    if (next && next.classList.contains('modal-variant-header')) {
                        let cur = next;
                        while (cur && !cur.classList.contains('modal-parent-row')) {
                            const rm = cur;
                            cur = cur.nextElementSibling;
                            rm.remove();
                        }
                        return;
                    }
                    const header = document.createElement('tr');
                    header.className = 'modal-variant-header';
                    header.innerHTML =
                        `<td></td><td colspan="3" class="text-muted small">Kode Barcode &nbsp; | &nbsp; Tipe/Ukuran/Warna</td><td class="text-center text-muted small">Aksi</td>`;
                    parentTr.insertAdjacentElement('afterend', header);
                    varians.forEach(v => {
                        const already = isVariantSelected(barang.id, v.id);
                        const trv = document.createElement('tr');
                        trv.className = 'modal-variant-row';
                        trv.innerHTML =
                            `<td></td><td>${v.barcode_varian||'-'}</td><td colspan="2">${v.label||'-'}</td><td class="text-center"><button class="btn btn-sm ${already?'btn-secondary':'btn-success'} btn-add-child" ${already?'disabled':''} data-parent='${JSON.stringify(barang).replace(/'/g,"&apos;")}' data-var='${JSON.stringify(v).replace(/'/g,"&apos;")}' >${already?'Dipilih':'+ Tambah'}</button></td>`;
                        header.insertAdjacentElement('afterend', trv);
                        const btn = trv.querySelector('.btn-add-child:not([disabled])');
                        if (btn) {
                            btn.addEventListener('click', () => {
                                const b = JSON.parse(btn.dataset.parent.replace(/&apos;/g, "'"));
                                const vv = JSON.parse(btn.dataset.var.replace(/&apos;/g, "'"));
                                addOrIncrementChild(b, vv);
                                disableBtn(btn);
                            });
                        }
                    });
                }

                function bindRowEvents(row) {
                    const qty = row.querySelector('.qty');
                    qty && qty.addEventListener('input', () => {
                        if (row.dataset.hasVariants === '1') {
                            syncParentQty(row);
                        }
                        recalcTotal();
                        updateParentMismatch(row);
                    });
                    const btnToggle = row.querySelector('.btn-toggle-child');
                    if (btnToggle) {
                        btnToggle.addEventListener('click', () => {
                            const parentIdx = row.dataset.itemIndex;
                            els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(c => c.classList
                                .toggle('d-none'));
                        });
                    }
                    const btnRemove = row.querySelector('.btn-remove-parent');
                    if (btnRemove) {
                        btnRemove.addEventListener('click', () => {
                            const parentIdx = row.dataset.itemIndex;
                            els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(c => c.remove());
                            row.remove();
                            recalcTotal();
                            updateAllMismatch();
                        });
                    }
                }

                function addOrCreateParent(barang, hasVar, increment) {
                    const existing = findParentRow(barang.id);
                    if (existing) {
                        if (!hasVar && increment) {
                            const qty = existing.querySelector('.qty');
                            qty.value = fmtInt(qty.value) + 1;
                        }
                        syncParentQty(existing);
                        recalcTotal();
                        moveRowToTop(existing); // ← TAMBAHKAN BARIS INI
                        flashRow(existing);
                        return existing;
                    }
                    const tpl = document.getElementById('tpl-parent-row').innerHTML
                        .replaceAll('__IDX__', idx)
                        .replaceAll('__BARANG_ID__', barang.id)
                        .replaceAll('__BARANG_NAMA__', (barang.nama_barang || '-'))
                        .replaceAll('__KODE__', (barang.kode_barang || '-'))
                        .replaceAll('__SATUAN__', (barang.satuan || '-'))
                        .replaceAll('__HAS_VARIANTS__', hasVar ? '1' : '0');
                    const temp = document.createElement('tbody');
                    temp.innerHTML = tpl.trim();
                    const row = temp.firstElementChild;
                    el('#items-body').appendChild(row);
                    row.dataset.itemIndex = String(idx);
                    const qtyInput = row.querySelector('.qty');
                    if (hasVar) {
                        qtyInput.value = 0;
                        qtyInput.readOnly = true;
                        qtyInput.setAttribute('tabindex', '-1');
                        qtyInput.title = 'Qty ditentukan oleh total varian';
                    } else if (increment) {
                        qtyInput.value = fmtInt(qtyInput.value);
                    }
                    bindRowEvents(row);
                    idx++;
                    syncParentQty(row);
                    recalcTotal();
                    moveRowToTop(row); // ← TAMBAHKAN BARIS INI
                    flashRow(row);
                    return row;
                }

                function bindChildEvents(childRow) {
                    const qty = childRow.querySelector('.qty-child');
                    qty && qty.addEventListener('input', () => {
                        const parent = els(
                            `#items-body tr.parent[data-item-index="${childRow.dataset.parentIndex}"]`)[0];
                        syncParentQty(parent);
                        recalcTotal();
                        updateChildMismatch(childRow);
                        if (parent) updateParentMismatch(parent);
                    });
                    const btnRemove = childRow.querySelector('.btn-remove-child');
                    btnRemove && btnRemove.addEventListener('click', () => {
                        const parentIdx = childRow.dataset.parentIndex;
                        childRow.remove();
                        const parent = els(`#items-body tr.parent[data-item-index="${parentIdx}"]`)[0];
                        if (parent) {
                            const sisa = els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).length;
                            parent.querySelector('.child-count').value = sisa;
                            if (parent.dataset.hasVariants === '1') {
                                if (sisa === 0) {
                                    parent.remove();
                                } else {
                                    syncParentQty(parent);
                                }
                            }
                        }
                        recalcTotal();
                        if (parent) updateParentMismatch(parent);
                    });
                }

                function addOrIncrementChild(barang, varian) {
                    let parent = findParentRow(barang.id);
                    if (!parent) {
                        parent = addOrCreateParent(barang, true, false);
                    }
                    parent.dataset.hasVariants = '1';
                    parent.querySelector('input[name$="[barang_varian_id]"]').value = '';
                    parent.querySelector('.qty').setAttribute('readonly', 'readonly');
                    const parentIdx = parent.dataset.itemIndex;
                    let child = el(`#items-body tr.child[data-parent-index="${parentIdx}"][data-varian-id="${varian.id}"]`);
                    if (child) {
                        const qty = child.querySelector('.qty-child');
                        qty.value = fmtInt(qty.value) + 1;
                        syncParentQty(parent);
                        recalcTotal();
                        moveRowToTop(parent); // ← TAMBAHKAN BARIS INI
                        flashRow(child);
                        return child;
                    }
                    const chIdx = (fmtInt(parent.querySelector('.child-count').value) || 0);
                    const tpl = document.getElementById('tpl-child-row').innerHTML
                        .replaceAll('__PARENT_IDX__', parentIdx)
                        .replaceAll('__CH_IDX__', chIdx)
                        .replaceAll('__BARANG_ID__', barang.id)
                        .replaceAll('__VARIAN_ID__', varian.id)
                        .replaceAll('__BARCODE__', (varian.barcode_varian || '-'))
                        .replaceAll('__VARIAN_LABEL__', (varian.label || '-'))
                        .replaceAll('__SATUAN__', (barang.satuan || '-'));
                    const tmp = document.createElement('tbody');
                    tmp.innerHTML = tpl.trim();
                    child = tmp.firstElementChild;
                    let insertAfter = parent;
                    while (insertAfter.nextElementSibling && insertAfter.nextElementSibling.classList.contains('child') &&
                        insertAfter.nextElementSibling.dataset.parentIndex === parentIdx) {
                        insertAfter = insertAfter.nextElementSibling;
                    }
                    insertAfter.insertAdjacentElement('afterend', child);
                    parent.querySelector('.child-count').value = String(chIdx + 1);
                    bindChildEvents(child);
                    syncParentQty(parent);
                    recalcTotal();
                    moveRowToTop(parent); // ← TAMBAHKAN BARIS INI
                    flashRow(child);
                    return child;
                }

                function syncParentQty(parent) {
                    if (parent.dataset.hasVariants !== '1') {
                        return;
                    }
                    const parentIdx = parent.dataset.itemIndex;
                    let sum = 0;
                    els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(ch => {
                        sum += fmtInt(ch.querySelector('.qty-child').value || 0);
                    });
                    parent.querySelector('.qty').value = sum;
                }

                // Cache barcode -> resolved item/variant to avoid repeat API lookups
                const scannedCache = Object.create(null);

                function cacheVarian(barcode, barang, varian) {
                    if (!barcode || barcode === '-' || typeof barcode !== 'string') return;
                    scannedCache[barcode.trim()] = {
                        type: 'varian',
                        barang: {
                            id: barang.id,
                            nama_barang: barang.nama_barang || '-',
                            kode_barang: barang.kode_barang || '-',
                            satuan: barang.satuan || '-'
                        },
                        varian: {
                            id: varian.id,
                            barcode_varian: varian.barcode_varian || barcode,
                            label: varian.label || '-'
                        }
                    };
                }

                function cacheBarang(barcode, barang) {
                    if (!barcode || typeof barcode !== 'string') return;
                    scannedCache[barcode.trim()] = {
                        type: 'barang',
                        barang: {
                            id: barang.id,
                            nama_barang: barang.nama_barang || '-',
                            kode_barang: barang.kode_barang || '-',
                            satuan: barang.satuan || '-'
                        }
                    };
                }

                // Warm the cache whenever a varian row is added (from any source)
                const __origAddOrIncrementChild = addOrIncrementChild;
                addOrIncrementChild = function(barang, varian) {
                    const row = __origAddOrIncrementChild(barang, varian);
                    try {
                        cacheVarian(varian.barcode_varian, barang, varian);
                    } catch (e) {}
                    return row;
                };

                function incrementExistingVarianByBarcode(barcode) {
                    const code = (barcode || '').trim();
                    if (!code) return false;
                    let hit = false;
                    els('#items-body tr.child').some(child => {
                        const bc = child.querySelector('.barcode');
                        if (bc && bc.textContent.trim() === code) {
                            const qty = child.querySelector('.qty-child');
                            qty.value = fmtInt(qty.value) + 1;
                            const parent = els(
                                `#items-body tr.parent[data-item-index="${child.dataset.parentIndex}"]`)[0];
                            if (parent) {
                                syncParentQty(parent);
                                recalcTotal();
                                moveRowToTop(parent);
                                flashRow(child);
                                // cache for next time
                                const barang = {
                                    id: parseInt(child.dataset.barangId, 10),
                                    nama_barang: (parent.querySelector('.title')?.textContent || '-'),
                                    kode_barang: (parent.querySelector('.kode')?.textContent || '-'),
                                    satuan: (parent.querySelector('.satuan')?.textContent || '-')
                                };
                                const varian = {
                                    id: parseInt(child.dataset.varianId, 10),
                                    barcode_varian: code,
                                    label: (child.querySelector('.small')?.textContent || '-')
                                };
                                cacheVarian(code, barang, varian);
                            }
                            hit = true;
                            return true;
                        }
                        return false;
                    });
                    return hit;
                }

                const scanInput = document.getElementById('scan-barcode');
                scanInput.addEventListener('keydown', async function(e) {
                    if (e.key !== 'Enter') return;
                    e.preventDefault();
                    const code = this.value.trim();
                    if (!code) return;
                    try {
                        // Fast path 1: known scanned barcode → skip API
                        const cached = scannedCache[code];
                        if (cached) {
                            if (cached.type === 'varian' && cached.barang && cached.varian) {
                                // Ensure parent exists, then increment/create child
                                let parent = findParentRow(cached.barang.id);
                                if (!parent) {
                                    parent = addOrCreateParent(cached.barang, true, false);
                                }
                                const child = findChildRow(cached.barang.id, cached.varian.id);
                                if (child) {
                                    const qty = child.querySelector('.qty-child');
                                    qty.value = fmtInt(qty.value) + 1;
                                    syncParentQty(parent);
                                    recalcTotal();
                                    moveRowToTop(parent);
                                    flashRow(child);
                                } else {
                                    addOrIncrementChild(cached.barang, cached.varian);
                                }
                                return;
                            }
                            if (cached.type === 'barang' && cached.barang) {
                                addOrCreateParent(cached.barang, false, true);
                                return;
                            }
                        }

                        // Fast path 2: if a variant row with this barcode already exists in DOM
                        if (incrementExistingVarianByBarcode(code)) {
                            return;
                        }

                        const res = await fetch(
                            `{{ route('ajax.barangs.lookup') }}?barcode=${encodeURIComponent(code)}`, {
                                headers: {
                                    'Accept': 'application/json'
                                }
                            });
                        if (!res.ok) {
                            if (res.status === 404) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Tidak Ditemukan',
                                    text: 'Barcode tidak dikenali.'
                                });
                                this.value = '';
                                return;
                            }
                            throw new Error('Lookup gagal');
                        }
                        const data = await res.json();
                        if (data.type === 'varian' && data.barang && data.varian) {
                            addOrIncrementChild(data.barang, data.varian);
                            cacheVarian(code, data.barang, data.varian);
                        } else if (data.type === 'barang' && data.barang) {
                            let hasVar = !!data.has_variants;
                            if (typeof data.has_variants === 'undefined') {
                                try {
                                    const resp = await fetch(
                                        `/inbound/ajax/barangs/${data.barang.id}/varians`, {
                                            headers: {
                                                'Accept': 'application/json'
                                            }
                                        });
                                    const arr = await resp.json();
                                    hasVar = Array.isArray(arr) && arr.length > 0;
                                } catch {
                                    hasVar = false;
                                }
                            }
                            if (hasVar) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Wajib Scan Varian',
                                    text: 'Barang ini memiliki varian. Silakan scan barcode VARIAN (bukan barcode barang induk).'
                                });
                            } else {
                                addOrCreateParent({
                                    ...data.barang
                                }, false, true);
                                cacheBarang(code, data.barang);
                            }
                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Tidak Dikenali',
                                text: 'Barcode tidak dikenali.'
                            });
                        }
                    } catch (err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: err.message || 'Gagal membaca barcode.'
                        });
                    } finally {
                        this.value = '';
                    }
                });

                function setTfootColspan(visibleOrderCol) {
                    const th = document.getElementById('tfoot-total-label');
                    if (th) th.colSpan = visibleOrderCol ? 4 : 3;
                }

                function toggleOrderQtyColumn(visible) {
                    const show = !!visible;
                    const th = document.querySelector('.th-order-qty');
                    if (th) th.classList.toggle('d-none', !show);
                    els('#items-body td.order-qty').forEach(td => td.classList.toggle('d-none', !show));
                    setTfootColspan(show);
                }

                function updateChildMismatch(childRow) {
                    const inp = childRow.querySelector('.qty-child');
                    const ord = childRow.dataset.orderQty;
                    if (ord === undefined || ord === '') {
                        inp && inp.classList.remove('mismatch');
                        childRow.classList.remove('row-mismatch');
                        return;
                    }
                    const q = fmtInt(inp.value);
                    const o = fmtInt(ord);
                    const mismatch = q !== o;
                    if (inp) inp.classList.toggle('mismatch', mismatch);
                    childRow.classList.toggle('row-mismatch', mismatch);
                }

                function updateParentMismatch(parentRow) {
                    const inp = parentRow.querySelector('.qty');
                    const hasVar = parentRow.dataset.hasVariants === '1';
                    let orderQty = null;
                    if (hasVar) {
                        let sum = 0;
                        let any = false;
                        els(`#items-body tr.child[data-parent-index="${parentRow.dataset.itemIndex}"]`).forEach(ch => {
                            if (ch.dataset.orderQty !== undefined && ch.dataset.orderQty !== '') {
                                sum += fmtInt(ch.dataset.orderQty);
                                any = true;
                            }
                        });
                        orderQty = any ? sum : null;
                        const cell = parentRow.querySelector('.order-qty .order-qty-value');
                        if (cell) cell.textContent = any ? String(sum) : '-';
                        parentRow.dataset.orderQty = any ? String(sum) : '';
                    } else {
                        if (parentRow.dataset.orderQty !== undefined && parentRow.dataset.orderQty !== '') {
                            orderQty = fmtInt(parentRow.dataset.orderQty);
                        }
                        const cell = parentRow.querySelector('.order-qty .order-qty-value');
                        if (cell && orderQty !== null) cell.textContent = String(orderQty);
                    }
                    if (!inp) return;
                    if (orderQty === null) {
                        inp.classList.remove('mismatch');
                        parentRow.classList.remove('row-mismatch');
                        return;
                    }
                    const scanned = fmtInt(inp.value);
                    const mismatch = scanned !== orderQty;
                    inp.classList.toggle('mismatch', mismatch);
                    parentRow.classList.toggle('row-mismatch', mismatch);
                }

                function updateAllMismatch() {
                    els('#items-body tr.child').forEach(updateChildMismatch);
                    els('#items-body tr.parent').forEach(updateParentMismatch);
                }

                function computeOrderTotal() {
                    let total = 0;
                    els('#items-body tr.parent').forEach(parent => {
                        if (parent.dataset.hasVariants === '1') {
                            let sum = 0;
                            let any = false;
                            els(`#items-body tr.child[data-parent-index="${parent.dataset.itemIndex}"]`).forEach(
                                ch => {
                                    if (ch.dataset.orderQty !== undefined && ch.dataset.orderQty !== '') {
                                        sum += fmtInt(ch.dataset.orderQty);
                                        any = true;
                                    }
                                });
                            if (any) total += sum;
                        } else {
                            if (parent.dataset.orderQty !== undefined && parent.dataset.orderQty !== '') {
                                total += fmtInt(parent.dataset.orderQty);
                            }
                        }
                    });
                    return total;
                }

                function updateSummaryBar() {
                    const itemsCount = els('#items-body tr.parent').length;
                    const scannedTotal = els('#items-body tr.parent').reduce((acc, p) => acc + fmtInt(p.querySelector(
                        '.qty').value || 0), 0);
                    const orderTotal = computeOrderTotal();
                    const elItems = document.getElementById('sum-items-count');
                    const elOrder = document.getElementById('sum-order-qty');
                    const elScan = document.getElementById('sum-scanned-qty');
                    if (elItems) elItems.textContent = String(itemsCount);
                    if (elOrder) elOrder.textContent = String(orderTotal);
                    if (elScan) elScan.textContent = String(scannedTotal);
                }

                function recalcTotal() {
                    let totalQty = 0;
                    els('#items-body tr.parent').forEach(parent => {
                        syncParentQty(parent);
                        totalQty += fmtInt(parent.querySelector('.qty').value || 0);
                    });
                    el('#total-qty').textContent = totalQty;
                    updateAllMismatch();
                    updateSummaryBar();
                }

                function flashRow(row) {
                    row.classList.add('table-warning-brief');
                    row.scrollIntoView({
                        behavior: 'smooth',
                        block: 'nearest'
                    });
                    setTimeout(() => row.classList.remove('table-warning-brief'), 1000);
                }

                function moveRowToTop(parentRow) {
                    const itemsBody = el('#items-body');
                    const parentIdx = parentRow.dataset.itemIndex;

                    // Kumpulkan parent dan semua child-nya
                    const rowsToMove = [parentRow];
                    els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(child => {
                        rowsToMove.push(child);
                    });

                    // Pindahkan ke posisi paling atas
                    const firstRow = itemsBody.firstElementChild;
                    rowsToMove.reverse().forEach(row => {
                        if (firstRow) {
                            itemsBody.insertBefore(row, firstRow);
                        } else {
                            itemsBody.appendChild(row);
                        }
                    });

                    // Scroll ke posisi parent row dengan offset untuk header
                    setTimeout(() => {
                        const tableCard = parentRow.closest('.card');
                        if (tableCard) {
                            const rect = parentRow.getBoundingClientRect();
                            const cardRect = tableCard.getBoundingClientRect();
                            const offset = 100; // Offset untuk header

                            if (rect.top < cardRect.top + offset) {
                                parentRow.scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'start'
                                });
                            }
                        }
                    }, 100);
                }


                function disableBtn(btn) {
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-secondary');
                    btn.setAttribute('disabled', 'disabled');
                    btn.textContent = 'Dipilih';
                }

                function hydrateOldItems() {
                    const oldItems = @json(old('items', []));
                    if (!oldItems || Object.keys(oldItems).length === 0) return;
                    el('#items-body').innerHTML = '';
                    idx = 0;
                    const keys = Object.keys(oldItems).sort((a, b) => parseInt(a) - parseInt(b));
                    keys.forEach(k => {
                        const row = oldItems[k] || {};
                        const meta = (row['__meta'] || {});
                        const hasVar = String(meta['has_variants'] || '0') === '1' || (row['varian'] && Object.keys(
                            row['varian']).length > 0);
                        const barang = {
                            id: row['barang_id'],
                            nama_barang: meta['barang_nama'] || '-',
                            kode_barang: meta['kode'] || '-',
                            satuan: meta['satuan'] || (row['satuan'] || '-')
                        };
                        idx = parseInt(k, 10);
                        const parentEl = addOrCreateParent(barang, hasVar, false);
                        if (!hasVar) {
                            const qty = parseInt(row['qty'] || 0, 10);
                            const inp = parentEl.querySelector('.qty');
                            inp.value = isNaN(qty) ? 0 : qty;
                        }
                        const varGroup = row['varian'] || {};
                        const metaVar = row['__meta_var'] || {};
                        Object.keys(varGroup).sort((a, b) => parseInt(a) - parseInt(b)).forEach(ck => {
                            const ch = varGroup[ck] || {};
                            const chMeta = metaVar[ck] || {};
                            const varian = {
                                id: ch['barang_varian_id'],
                                barcode_varian: chMeta['barcode'] || '-',
                                label: chMeta['label'] || '-'
                            };
                            addOrIncrementChild(barang, varian);
                            const parentIdx = parentEl.dataset.itemIndex;
                            const childRow = document.querySelector(
                                `#items-body tr.child[data-parent-index="${parentIdx}"][data-varian-id="${varian.id}"]`
                            );
                            if (childRow) {
                                const q = parseInt(ch['qty'] || 0, 10);
                                childRow.querySelector('.qty-child').value = isNaN(q) ? 0 : q;
                            }
                        });
                        syncParentQty(parentEl);
                    });
                    recalcTotal();
                }
                $(document).ready(function() {
                    hydrateOldItems();
                });

                

                function clearItems() {
                    el('#items-body').innerHTML = '';
                    idx = 0;
                    recalcTotal();
                    // Hide order qty column when items cleared (likely CO changed/cleared)
                    toggleOrderQtyColumn(false);
                }
                
                let prevGudangAsalId = $('#gudang_asal_id').val() || '';
                let revertingGudangAsal = false;

              
                $(document).ready(function() {
                    const preselectedCO = {{ !empty($customerOrder) ? (int) $customerOrder->id : 'null' }};
                    const preselectedGudangAsal =
                        {{ !empty($customerOrder) ? (int) $customerOrder->gudang_asal_id : (old('gudang_asal_id') ? (int) old('gudang_asal_id') : 'null') }};
                    if (preselectedGudangAsal) {
                        $('#gudang_asal_id').val(String(preselectedGudangAsal)).trigger('change');
                        setTimeout(() => {
                            loadCOsForGudangAsal(preselectedGudangAsal, preselectedCO);
                        }, 200);
                        if (preselectedCO) {
                            setTimeout(() => {
                                prefillFromCO(preselectedCO);
                            }, 600);
                        }
                    }
                    // Initial toggle state for order qty column
                    toggleOrderQtyColumn(!!$('#customer_order_id').val());
                });

                window._addOrCreateParent = addOrCreateParent;
                window._addOrIncrementChild = addOrIncrementChild;
                window._syncParentQty = syncParentQty;
                window._recalcTotal = recalcTotal;
            })();

            // =======================
            // AUTO-SAVE SYSTEM (Event-based, NO INTERVAL)
            // =======================
            (function() {
                const STORAGE_KEY = 'pengeluaran_form_draft';

                // Cek apakah ada error validasi yang TAMPIL (bukan container hidden untuk AJAX)
                const hasValidationError = !!document.querySelector('.alert-danger:not(.d-none)');

                /**
                 * Simpan form ke localStorage
                 */
                function saveFormToStorage() {
                    try {
                        const formData = {
                            // Data form utama
                            nomor: document.querySelector('input[name="nomor"]')?.value || '',
                            tanggal: document.querySelector('#tanggal-hidden')?.value || '',
                            gudang_asal_id: document.querySelector('#gudang_asal_id')?.value || '',
                            customer_order_id: document.querySelector('#customer_order_id')?.value || '',
                            gudang_tujuan_id: document.querySelector('#gudang_tujuan_id')?.value || '',
                            catatan: document.querySelector('textarea[name="catatan"]')?.value || '',

                            // Data items
                            items: [],

                            // Timestamp
                            saved_at: new Date().toISOString()
                        };

                        // Simpan semua item yang ada
                        const parentRows = document.querySelectorAll('#items-body tr.parent');
                        parentRows.forEach(parentRow => {
                            const itemIndex = parentRow.dataset.itemIndex;
                            const barangId = parentRow.dataset.barangId;
                            const hasVariants = parentRow.dataset.hasVariants === '1';

                            // Ambil data meta
                            const barangNama = parentRow.querySelector(
                                `input[name="items[${itemIndex}][__meta][barang_nama]"]`)?.value || '';
                            const kode = parentRow.querySelector(`input[name="items[${itemIndex}][__meta][kode]"]`)
                                ?.value || '';
                            const satuan = parentRow.querySelector(
                                `input[name="items[${itemIndex}][__meta][satuan]"]`)?.value || '';
                            const qty = parentRow.querySelector('.qty')?.value || '0';

                            const item = {
                                barang_id: barangId,
                                barang_nama: barangNama,
                                kode: kode,
                                satuan: satuan,
                                qty: qty,
                                has_variants: hasVariants,
                                varians: []
                            };

                            // Jika ada varian, simpan juga
                            if (hasVariants) {
                                const childRows = document.querySelectorAll(
                                    `#items-body tr.child[data-parent-index="${itemIndex}"]`);
                                childRows.forEach(childRow => {
                                    const varianId = childRow.dataset.varianId;
                                    const barcode = childRow.querySelector('.barcode')?.textContent || '';
                                    const label = childRow.querySelector('.small')?.textContent || '';
                                    const qtyChild = childRow.querySelector('.qty-child')?.value || '0';

                                    item.varians.push({
                                        barang_varian_id: varianId,
                                        barcode: barcode,
                                        label: label,
                                        qty: qtyChild
                                    });
                                });
                            }

                            formData.items.push(item);
                        });

                        localStorage.setItem(STORAGE_KEY, JSON.stringify(formData));
                        console.log('✅ Form saved to localStorage at', new Date().toLocaleTimeString());
                    } catch (e) {
                        console.error('❌ Gagal menyimpan ke localStorage:', e);
                    }
                }

                /**
                 * Load form dari localStorage
                 */
                function loadFormFromStorage() {
                    try {
                        const savedData = localStorage.getItem(STORAGE_KEY);
                        if (!savedData) return false;

                        const formData = JSON.parse(savedData);
                        console.log('📦 Data ditemukan di localStorage:', formData);

                        // Tampilkan konfirmasi
                        Swal.fire({
                            icon: 'question',
                            title: 'Data Draft Ditemukan',
                            html: `
                    <p>Ditemukan draft yang tersimpan pada:</p>
                    <p class="font-weight-bold">${new Date(formData.saved_at).toLocaleString('id-ID')}</p>
                    <p>Apakah Anda ingin memulihkan data tersebut?</p>
                `,
                            showCancelButton: true,
                            confirmButtonText: '✓ Ya, Pulihkan',
                            cancelButtonText: '✗ Tidak, Mulai Baru',
                            confirmButtonColor: '#28a745',
                            cancelButtonColor: '#6c757d'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                restoreFormData(formData);
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil!',
                                    text: 'Data berhasil dipulihkan',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            } else {
                                // Hapus data lama jika user pilih mulai baru
                                clearStoredData();
                            }
                        });

                        return true;
                    } catch (e) {
                        console.error('❌ Gagal memuat dari localStorage:', e);
                        return false;
                    }
                }

                /**
                 * Restore data ke form
                 */
                function restoreFormData(formData) {
                    // Restore form fields
                    if (formData.nomor) {
                        document.querySelector('input[name="nomor"]').value = formData.nomor;
                    }

                    if (formData.tanggal) {
                        const tglHidden = document.querySelector('#tanggal-hidden');
                        const tglDisplay = document.querySelector('#tanggal-display');
                        tglHidden.value = formData.tanggal;

                        // Format untuk display (dd-mm-yyyy)
                        const [y, m, d] = formData.tanggal.split('-');
                        tglDisplay.value = `${d}-${m}-${y}`;
                        $('#tanggal-display').datepicker('update', tglDisplay.value);
                    }

                    if (formData.gudang_asal_id) {
                        $('#gudang_asal_id').val(formData.gudang_asal_id).trigger('change');
                    }

                    if (formData.gudang_tujuan_id) {
                        $('#gudang_tujuan_id').val(formData.gudang_tujuan_id).trigger('change');
                    }

                    if (formData.catatan) {
                        document.querySelector('textarea[name="catatan"]').value = formData.catatan;
                    }

                    // Restore items setelah delay untuk memastikan customer sudah ter-load
                    setTimeout(() => {
                        if (formData.customer_order_id) {
                            // Prefill items from CO, then overlay last scanned qty from saved draft
                            const once = (ev) => {
                                try {
                                    document.removeEventListener('co:prefilled', once);
                                } catch (e) {}
                                if (formData.items && formData.items.length > 0) {
                                    overlaySavedScannedQty(formData.items);
                                }
                            };
                            document.addEventListener('co:prefilled', once);
                            $('#customer_order_id').val(formData.customer_order_id).trigger('change');
                        }

                        // Restore items manual jika tidak ada customer order
                        if (!formData.customer_order_id && formData.items.length > 0) {
                            restoreItems(formData.items);
                        }
                    }, 800);
                }

                /**
                 * Restore items ke table
                 */
                function restoreItems(items) {
                    console.log('🔄 Restoring items...', items);

                    // Pastikan fungsi-fungsi dari script utama sudah tersedia
                    if (typeof window._addOrCreateParent !== 'function') {
                        console.error('❌ Function _addOrCreateParent not found! Waiting...');
                        setTimeout(() => restoreItems(items), 500);
                        return;
                    }

                    // Clear existing items first
                    document.querySelector('#items-body').innerHTML = '';

                    items.forEach(item => {
                        const barang = {
                            id: item.barang_id,
                            nama_barang: item.barang_nama,
                            kode_barang: item.kode,
                            satuan: item.satuan
                        };

                        const hasVar = item.has_variants && item.varians.length > 0;

                        // Gunakan fungsi yang sudah di-expose dari script utama
                        const parentEl = window._addOrCreateParent(barang, hasVar, false);

                        if (hasVar) {
                            // Tambahkan varian
                            item.varians.forEach(v => {
                                const varian = {
                                    id: v.barang_varian_id,
                                    barcode_varian: v.barcode,
                                    label: v.label
                                };

                                window._addOrIncrementChild(barang, varian);

                                // Set qty varian
                                const parentIdx = parentEl.dataset.itemIndex;
                                const childRow = document.querySelector(
                                    `#items-body tr.child[data-parent-index="${parentIdx}"][data-varian-id="${v.barang_varian_id}"]`
                                );
                                if (childRow) {
                                    childRow.querySelector('.qty-child').value = parseInt(v.qty || 0);
                                }
                            });

                            // Sync parent qty
                            window._syncParentQty(parentEl);
                        } else {
                            // Set qty untuk non-varian
                            parentEl.querySelector('.qty').value = parseInt(item.qty || 0);
                        }
                    });

                    // Recalculate total
                    window._recalcTotal();

                    console.log('✅ Items restored successfully!');
                }

                /**
                 * Overlay saved scanned qty onto current table (used when CO is selected)
                 */
                function overlaySavedScannedQty(items) {
                    items.forEach(item => {
                        const parent = document.querySelector(
                            `#items-body tr.parent[data-barang-id="${item.barang_id}"]`);
                        if (!parent) return;
                        const hasVar = item.has_variants && (item.varians || []).length > 0;
                        if (hasVar) {
                            const parentIdx = parent.dataset.itemIndex;
                            (item.varians || []).forEach(v => {
                                const childRow = document.querySelector(
                                    `#items-body tr.child[data-parent-index="${parentIdx}"][data-varian-id="${v.barang_varian_id}"]`
                                    );
                                if (childRow) {
                                    const inp = childRow.querySelector('.qty-child');
                                    if (inp) inp.value = parseInt(v.qty || 0);
                                }
                            });
                            window._syncParentQty(parent);
                        } else {
                            const inp = parent.querySelector('.qty');
                            if (inp) inp.value = parseInt(item.qty || 0);
                        }
                    });
                    window._recalcTotal();
                }

                /**
                 * Hapus data dari localStorage
                 */
                function clearStoredData() {
                    localStorage.removeItem(STORAGE_KEY);
                    console.log('🗑️ Draft dihapus dari localStorage');
                }

                /**
                 * Setup event listeners untuk auto-save
                 */
                function setupAutosaveEvents() {
                    const form = document.querySelector('#out-form');

                    // 1. SAVE pada semua TEXT INPUT (nomor, catatan)
                    form.querySelectorAll('input[type="text"], textarea').forEach(input => {
                        // Skip scan-barcode input
                        if (input.id === 'scan-barcode') return;

                        input.addEventListener('input', saveFormToStorage);
                        input.addEventListener('blur', saveFormToStorage);
                    });

                    // 2. SAVE pada DATEPICKER change
                    $('#tanggal-display').on('changeDate', saveFormToStorage);

                    // 3. SAVE pada SELECT2 change (customer, gudang, customer order)
                    $('#gudang_asal_id, #gudang_tujuan_id, #customer_order_id').on('change', function() {
                        setTimeout(saveFormToStorage, 300);
                    });

                    // 4. SAVE pada FILE INPUT (images)
                    const imgInput = document.getElementById('images-input');
                    if (imgInput) {
                        imgInput.addEventListener('change', saveFormToStorage);
                    }

                    // 5. SAVE pada QTY input change (delegated event)
                    document.addEventListener('input', function(e) {
                        if (e.target.matches('.qty, .qty-child')) {
                            saveFormToStorage();
                        }
                    });

                    // 6. SAVE saat ada perubahan di items table (tambah/hapus item)
                    const itemsBody = document.querySelector('#items-body');
                    const observer = new MutationObserver(function(mutations) {
                        // Cek apakah ada perubahan real (bukan hanya attribute)
                        const hasRealChanges = mutations.some(mutation =>
                            mutation.type === 'childList' && (mutation.addedNodes.length > 0 || mutation
                                .removedNodes.length > 0)
                        );

                        if (hasRealChanges) {
                            console.log('🔄 Items changed, saving...');
                            saveFormToStorage();
                        }
                    });

                    observer.observe(itemsBody, {
                        childList: true,
                        subtree: false
                    });

                    // 7. SAVE saat SCAN barcode berhasil (hook ke scan input)
                    const scanInput = document.getElementById('scan-barcode');
                    if (scanInput) {
                        scanInput.addEventListener('keydown', function(e) {
                            if (e.key === 'Enter') {
                                setTimeout(saveFormToStorage, 500);
                            }
                        });
                    }

                    // 8. SAVE saat klik tombol tambah/hapus item
                    document.addEventListener('click', function(e) {
                        const target = e.target.closest('button');
                        if (!target) return;

                        // Tombol yang trigger save
                        if (target.matches(
                                '.btn-add-parent, .btn-add-child, .btn-remove-parent, .btn-remove-child, .btn-toggle-child'
                            )) {
                            setTimeout(saveFormToStorage, 100);
                        }
                    });

                    // 9. SAVE saat modal barang ditutup (kemungkinan ada item baru)
                    $('#barangModal').on('hidden.bs.modal', function() {
                        setTimeout(saveFormToStorage, 100);
                    });

                    console.log('✅ Event-based auto-save listeners attached');
                }

                /**
                 * Intercept submit: kirim via AJAX, clear storage hanya saat sukses
                 */
                function setupFormSubmit() {
                    const form = document.querySelector('#out-form');
                    const submitBtn = document.getElementById('btn-submit');
                    const ajaxErr = document.getElementById('ajax-error');
                    const ajaxOk = document.getElementById('ajax-success');

                    function setSubmitting(state) {
                        if (!submitBtn) return;
                        submitBtn.disabled = !!state;
                        const icon = submitBtn.querySelector('i');
                        const text = submitBtn.querySelector('.btn-text');
                        if (state) {
                            if (icon) icon.className = 'fas fa-spinner fa-spin';
                            if (text) text.textContent = 'Menyimpan...';
                        } else {
                            if (icon) icon.className = 'fas fa-save';
                            if (text) text.textContent = 'Simpan';
                        }
                    }

                    function showAjaxError(message, errors) {
                        if (!ajaxErr) return;
                        let html = '';
                        if (message) html += `<div><strong>${message}</strong></div>`;
                        if (errors && typeof errors === 'object') {
                            html += '<ul class="mb-0 pl-3">';
                            Object.keys(errors).forEach(k => {
                                const arr = Array.isArray(errors[k]) ? errors[k] : [errors[k]];
                                arr.forEach(msg => {
                                    html += `<li>${msg}</li>`;
                                });
                            });
                            html += '</ul>';
                        }
                        ajaxErr.innerHTML = html || 'Terjadi kesalahan.';
                        ajaxErr.classList.remove('d-none');
                        if (ajaxOk) ajaxOk.classList.add('d-none');
                        try {
                            window.scrollTo({
                                top: 0,
                                behavior: 'smooth'
                            });
                        } catch (e) {}
                    }

                    function clearAjaxError() {
                        if (ajaxErr) {
                            ajaxErr.classList.add('d-none');
                            ajaxErr.innerHTML = '';
                        }
                    }

                    async function ajaxSubmit() {
                        clearAjaxError();
                        setSubmitting(true);
                        try {
                            const fd = new FormData(form);
                            const res = await fetch(form.action, {
                                method: 'POST',
                                body: fd,
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json'
                                },
                                credentials: 'same-origin'
                            });
                            const isJson = (res.headers.get('content-type') || '').includes('application/json');
                            let data = null;
                            if (isJson) {
                                try {
                                    data = await res.json();
                                } catch (_) {
                                    data = null;
                                }
                            } else {
                                // Non-JSON response (e.g., session timeout/login page). Treat as error and keep draft.
                                try {
                                    await res.text();
                                } catch (_) {}
                            }

                            if (!res.ok) {
                                if (data && (data.errors || data.message)) {
                                    showAjaxError(data.message || 'Validasi gagal.', data.errors || null);
                                } else {
                                    showAjaxError('Gagal menyimpan. Coba lagi.');
                                }
                                setSubmitting(false);
                                return;
                            }

                            if (data && (data.ok === true || data.success === true)) {
                                // Clear draft immediately on success
                                try {
                                    clearStoredData();
                                } catch (e) {}
                                const redirect = (data.redirect || '{{ route('pengeluaran_antar_gudangs.index') }}');
                                const msg = data.message || 'Data berhasil disimpan.';
                                // Prefer a modal success message before redirect
                                if (window.Swal && typeof Swal.fire === 'function') {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Berhasil',
                                        text: msg,
                                        confirmButtonText: 'OK',
                                        allowOutsideClick: false
                                    }).then(() => {
                                        window.location.href = redirect;
                                    });
                                } else {
                                    if (ajaxOk) {
                                        ajaxOk.textContent = msg;
                                        ajaxOk.classList.remove('d-none');
                                    }
                                    setTimeout(() => {
                                        window.location.href = redirect;
                                    }, 800);
                                }
                                return;
                            }

                            // If 200 OK but no success flag, treat as error
                            showAjaxError('Respons server tidak valid. Coba lagi.');
                            setSubmitting(false);
                        } catch (err) {
                            console.error('AJAX submit error:', err);
                            showAjaxError('Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.');
                            setSubmitting(false);
                        }
                    }

                    // Click handler for explicit AJAX-only submit
                    if (submitBtn) {
                        submitBtn.addEventListener('click', function(e) {
                            e.preventDefault();
                            ajaxSubmit();
                        });
                    }

                    // Still guard against implicit submit (e.g., pressing Enter)
                    form.addEventListener('submit', function(e) {
                        e.preventDefault();
                        ajaxSubmit();
                    });
                }

                /**
                 * Expose functions ke window untuk digunakan script lain
                 */
                window.saveFormToStorage = saveFormToStorage;
                window.clearStoredData = clearStoredData;
                window._restoreItems = restoreItems; // Untuk debugging

                // =======================
                // INIT
                // =======================
                $(document).ready(function() {
                    // Tunggu sampai fungsi utama ready
                    const waitForMainFunctions = setInterval(function() {
                        if (typeof window._addOrCreateParent === 'function') {
                            clearInterval(waitForMainFunctions);

                            // Jika ADA error validasi, JANGAN load dari storage
                            // Biarkan Laravel old() yang handle
                            if (hasValidationError) {
                                console.log('⚠️ Error validasi terdeteksi, skip auto-restore');
                                // Tetap setup autosave untuk error validasi berikutnya
                                setupAutosaveEvents();
                                setupFormSubmit();
                                return;
                            }

                            // Jika TIDAK ada error validasi, cek apakah ada draft
                            loadFormFromStorage();

                            // Setup event-based auto-save
                            setupAutosaveEvents();
                            setupFormSubmit();

                            console.log('✅ Event-based auto-save system initialized');
                        }
                    }, 100);

                    // Timeout after 5 seconds
                    setTimeout(() => clearInterval(waitForMainFunctions), 5000);
                });

                // Clear draft jika user explicitly klik "Kembali"
                document.querySelector('a[href*="pengeluaran_antar_gudangs.index"]')?.addEventListener('click', function(
                e) {
                    if (document.querySelectorAll('#items-body tr').length > 0) {
                        e.preventDefault();
                        Swal.fire({
                            icon: 'warning',
                            title: 'Keluar dari Form?',
                            text: 'Draft akan tetap tersimpan. Anda bisa melanjutkan nanti.',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, Keluar',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = this.href;
                            }
                        });
                    }
                });

            })();
        </script>
    @endpush
@endsection
