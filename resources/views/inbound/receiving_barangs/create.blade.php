@extends('layouts.app')

@section('title', 'Tambah Terima Barang')

@section('content')
<div class="content-wrapper">
    <!-- Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-dolly text-primary"></i> Tambah Terima Barang
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('receiving_barangs.index') }}">Terima Barang</a></li>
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
            <form action="{{ route('receiving_barangs.store') }}" method="POST" id="rcv-form">
                @csrf

                <div class="row">
                    <div class="col-lg-4">
                        <div class="card card-primary card-outline">
                            <div class="card-header"><strong>Informasi Receiving</strong></div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label>Nomor (opsional)</label>
                                    <input type="text" name="nomor" class="form-control" placeholder="Otomatis jika dikosongkan" value="{{ old('nomor') }}">
                                </div>

                                {{-- Tanggal (d-m-Y tampilan, Y-m-d yang dikirim) --}}
                                @php
                                    $tglOld = old('tanggal', now()->toDateString()); // Y-m-d
                                    $tglDisp = \Carbon\Carbon::parse($tglOld)->format('d-m-Y');
                                @endphp
                                <div class="form-group">
                                    <label>Tanggal <span class="text-danger">*</span></label>
                                    <input type="hidden" name="tanggal" id="tanggal-hidden" value="{{ $tglOld }}">
                                    <input type="text" id="tanggal-display" class="form-control datepicker" value="{{ $tglDisp }}" autocomplete="off" required>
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

                                <div class="form-group">
                                    <label>Purchase Order (opsional)</label>
                                    <select id="purchase_order_id" name="purchase_order_id" class="form-control" data-placeholder="-- Pilih Purchase Order --" disabled
                                        data-url-list="{{ url('/inbound/ajax/purchase-orders/by-vendor') }}"
                                        data-url-items-base="{{ url('/inbound/ajax/purchase-orders') }}">
                                        <option value=""></option>
                                    </select>
                                    <small class="form-text text-muted">Daftar PO akan muncul setelah memilih vendor. Hanya PO yang sudah diverifikasi dan belum selesai.</small>
                                </div>

                                <div class="form-group">
                                    <label>Ekspedisi</label>
                                    <select name="ekspedisi_id" id="ekspedisi_id" class="form-control" data-placeholder="-- Pilih Ekspedisi --">
                                        <option value=""></option>
                                        @foreach ($ekspedisis as $e)
                                            <option value="{{ $e->id }}" {{ old('ekspedisi_id')==$e->id?'selected':'' }}>
                                                {{ $e->nama_ekspedisi }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Gudang <span class="text-danger">*</span></label>
                                    <select name="gudang_id" id="gudang_id" class="form-control" data-placeholder="-- Pilih Gudang --" required>
                                        <option value=""></option>
                                        @foreach ($gudangs as $g)
                                            <option value="{{ $g->id }}" {{ old('gudang_id')==$g->id?'selected':'' }}>
                                                {{ $g->nama_gudang }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Biaya Ekspedisi</label>
                                    <input type="number" name="biaya_ekspedisi" class="form-control" value="{{ old('biaya_ekspedisi', 0) }}" min="0" step="1" placeholder="0">
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="is_lunas" name="is_biaya_ekspedisi_lunas" value="1" {{ old('is_biaya_ekspedisi_lunas') ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_lunas">Biaya Ekspedisi Lunas?</label>
                                    </div>
                                </div>

                                @php
                                    $tglLunasOld = old('tanggal_lunas_biaya');
                                    $tglLunasDisp = $tglLunasOld ? \Carbon\Carbon::parse($tglLunasOld)->format('d-m-Y') : '';
                                @endphp
                                <div class="form-group">
                                    <label>Tanggal Lunas</label>
                                    <input type="hidden" name="tanggal_lunas_biaya" id="lunas-hidden" value="{{ $tglLunasOld }}">
                                    <input type="text" id="lunas-display" class="form-control datepicker" value="{{ $tglLunasDisp }}" autocomplete="off" placeholder="dd-mm-yyyy" {{ old('is_biaya_ekspedisi_lunas') ? '' : 'disabled' }}>
                                </div>

                                {{-- Optional: Link ke PO jika create via PO --}}
                                @if(!empty($purchaseOrder))
                                    <div class="alert alert-info py-2">
                                        <i class="fas fa-link"></i> Sumber PO: <strong>{{ $purchaseOrder->nomor }}</strong>
                                    </div>
                                @endif

                                

                                <div class="form-group mb-0">
                                    <label>Catatan</label>
                                    <textarea name="catatan" rows="3" class="form-control" placeholder="(opsional)">{{ old('catatan') }}</textarea>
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
                                                <th>Nama Barang</th>
                                                <th style="width:110px;">Satuan</th>
                                                <th style="width:120px;" class="text-right">Qty PO</th>
                                                <th style="width:120px;" class="text-right">Qty Sisa</th>
                                                <th style="width:130px;" class="text-right">Qty Terima</th>
                                                <th style="width:80px;" class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="items-body">
                                            <!-- baris parent & child via JS atau dari old() -->
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="5" class="text-right">Total Qty Terima</th>
                                                <th class="text-right" id="total-qty">0</th>
                                                <th></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer text-right">
                                <a href="{{ route('receiving_barangs.index') }}" class="btn btn-secondary">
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
        <div class="d-flex align-items-center mb-3">
            <div class="mr-3">
                <label class="mb-0 small">Baris Per Halaman</label>
                <select id="modal-per-page" class="form-control form-control-sm select2-modal" style="width:120px;">
                    <option>10</option><option>25</option><option>50</option>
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
        <input type="hidden" name="items[__IDX__][purchase_order_barang_id]" class="pob-id-parent" value="">
        <input type="hidden" class="child-count" value="0">

        {{-- META untuk rehydrate saat validasi gagal --}}
        <input type="hidden" name="items[__IDX__][__meta][barang_nama]" value="__BARANG_NAMA__">
        <input type="hidden" name="items[__IDX__][__meta][kode]" value="__KODE__">
        <input type="hidden" name="items[__IDX__][__meta][satuan]" value="__SATUAN__">
        <input type="hidden" name="items[__IDX__][__meta][has_variants]" value="__HAS_VARIANTS__">
    </td>
    <td class="align-middle satuan">__SATUAN__</td>
    <td class="align-middle text-right qty-po"><span class="qty-po-value">-</span></td>
    <td class="align-middle text-right qty-sisa"><span class="qty-sisa-value">-</span></td>
    <td class="align-middle text-right">
        <input type="number" class="form-control form-control-sm text-right qty" name="items[__IDX__][qty]" value="0" min="0" step="1">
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
        <input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][purchase_order_barang_id]" class="pob-id-child" value="">

        {{-- META varian untuk rehydrate --}}
        <input type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][barcode]" value="__BARCODE__">
        <input type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][label]" value="__VARIAN_LABEL__">
    </td>
    <td class="align-middle satuan">__SATUAN__</td>
    <td class="align-middle text-right qty-po"><span class="qty-po-value">-</span></td>
    <td class="align-middle text-right qty-sisa"><span class="qty-sisa-value">-</span></td>
    <td class="align-middle text-right">
        <input type="number" class="form-control form-control-sm text-right qty-child"
               name="items[__PARENT_IDX__][varian][__CH_IDX__][qty]"
               value="0" min="0" step="1">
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
    /* Child row styling */
    .item-row.child { background-color: #f8f9fa; }

    @keyframes flash-row { 0% { background-color: #fff3cd; } 100% { background-color: transparent; } }
    .table-warning-brief { animation: flash-row 0.65s ease-out; }

    .qty[readonly] { background-color: #e9ecef; cursor: not-allowed; }
    .item-row.row-mismatch > td { background-color: #f8d7da !important; }
    .item-row.row-mismatch > td .text-muted { color: #842029 !important; }
    .item-row.row-mismatch > td input { background-color: #fff !important; }
    .qty-po-value, .qty-sisa-value { font-weight: 600; }

    .modal-variant-row { background-color: #f8f9fa; }
    .modal-variant-header { background-color: #e9ecef; }
</style>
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

    $('#lunas-display').datepicker({
        language: 'id',
        autoclose: true,
        todayHighlight: true,
        clearBtn: true,
        format: 'dd-mm-yyyy',
        orientation: 'bottom auto'
    }).on('changeDate', function(){
        const val = $(this).val();
        $('#lunas-hidden').val(val ? dmY_to_Ymd(val) : '');
    });

    // Toggle enable tanggal lunas by switch
    $('#is_lunas').on('change', function(){
        const on = this.checked;
        $('#lunas-display').prop('disabled', !on);
        if(!on){
            $('#lunas-display').val('');
            $('#lunas-hidden').val('');
        }
    });

    // Saat submit pastikan hidden sinkron
    $('#rcv-form').on('submit', function(){
        const tDisp = $('#tanggal-display').val();
        const lDisp = $('#lunas-display').val();
        if(tDisp) $('#tanggal-hidden').val(dmY_to_Ymd(tDisp));
        if(lDisp) $('#lunas-hidden').val(dmY_to_Ymd(lDisp));
    });

    // ====== SELECT2 ======
    $(document).ready(function(){
        $('#vendor_id').select2({ theme: 'bootstrap4', placeholder: '-- Pilih Vendor --', allowClear: true });
        $('#ekspedisi_id').select2({ theme: 'bootstrap4', placeholder: '-- Pilih Ekspedisi --', allowClear: true });
        $('#gudang_id').select2({ theme: 'bootstrap4', placeholder: '-- Pilih Gudang --', allowClear: true });
        $('#purchase_order_id').select2({ theme: 'bootstrap4', placeholder: '-- Pilih Purchase Order --', allowClear: true });
        $('#modal-per-page').select2({ theme: 'bootstrap4', dropdownParent: $('#barangModal'), minimumResultsForSearch: -1 });
    });

    // ================== CEK DUPLIKAT ==================
    function findParentRow(barangId){ return el(`#items-body tr.parent[data-barang-id="${barangId}"]`); }
    function findChildRow(barangId, varianId){ return el(`#items-body tr.child[data-barang-id="${barangId}"][data-varian-id="${varianId}"]`); }
    function isParentSelected(barangId){ return !!findParentRow(barangId); }
    function isVariantSelected(barangId, varianId){ return !!findChildRow(barangId, varianId); }

    // ================== MODAL ==================
    el('#btn-open-modal').addEventListener('click', () => { loadModalParents(); modal.modal('show'); });
    el('#btn-search').addEventListener('click', function(e){ e.preventDefault(); loadModalParents(); });
    el('#modal-per-page').addEventListener('change', loadModalParents);
    el('#btn-filter').addEventListener('click', loadModalParents);
    el('#modal-search').addEventListener('keyup', function(e){ if (e.key === 'Enter') loadModalParents(); });

    async function loadModalParents(page=1){
        const url = document.getElementById('barangModal').dataset.url;
        const q = el('#modal-search').value || '';
        const per_page = el('#modal-per-page').value || 10;
        try{
            const res = await fetch(`${url}?q=${encodeURIComponent(q)}&per_page=${per_page}&page=${page}`, {headers:{'Accept':'application/json'}});
            if(!res.ok) throw new Error('Gagal memuat data barang.');
            const payload = await res.json().catch(()=>({data:[]}));
            let rows = (payload.data || payload || []).map(r => ({...r, has_variants: Array.isArray(r.varians) && r.varians.length > 0}));

            if (activePOId) {
                rows = rows
                    .filter(row => !!getPOItem(row.id))
                    .map(row => {
                        const poItem = getPOItem(row.id);
                        const poVarians = (poItem?.varians || []).map(v => ({
                            id: v.barang_varian_id,
                            barcode_varian: v.barcode_varian,
                            label: v.label,
                            remaining_qty: poRemainingQty(v),
                        }));

                        return {
                            ...row,
                            has_variants: String(poItem?.has_variants || '0') === '1',
                            varians: poVarians,
                        };
                    });
            }

            renderModalParents(rows);
            setTimeout(() => {
                $('.select2-modal').select2({ theme: 'bootstrap4', width: '100%', dropdownParent: $('#barangModal'), minimumResultsForSearch: 10 });
            }, 100);
        }catch(e){
            Swal.fire({icon:'error', title:'Gagal', text:e.message || 'Gagal memuat data.'});
        }
    }

    function renderModalParents(rows){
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

            const btnAddParent = row.has_variants ? `` :
                `<button class="btn btn-sm ${selected ? 'btn-secondary' : 'btn-success'} btn-add-parent" ${selected ? 'disabled' : ''}>
                    ${selected ? 'Dipilih' : '+ Tambah'}
                </button>`;

            const btnVariants = row.has_variants ? `<button class="btn btn-sm btn-info btn-variants" data-loaded="0">Varian</button>` : ``;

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
                addOrCreateParent(barang, false, false);
                disableBtn(e.currentTarget);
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
                    disableBtn(btn);
                });
            }
        });
    }

    // ================== TABEL UTAMA ==================
    function addOrCreateParent(barang, hasVar, increment){
        const poItem = activePOId ? getPOItem(barang.id) : null;
        if (activePOId && !poItem) {
            warnNotInPO();
            return null;
        }

        const existing = findParentRow(barang.id);
        if (existing){
            if (!hasVar && increment){
                const qty = existing.querySelector('.qty');
                qty.value = fmtInt(qty.value) + 1;
            }
            applyPOMetadataToParent(existing);
            syncParentQty(existing);
            recalcTotal();
            flashRow(existing);
            return existing;
        }

        const tpl = document.getElementById('tpl-parent-row').innerHTML
            .replaceAll('__IDX__', idx)
            .replaceAll('__BARANG_ID__', barang.id)
            .replaceAll('__BARANG_NAMA__', (barang.nama_barang||'-'))
            .replaceAll('__KODE__', (barang.kode_barang||'-'))
            .replaceAll('__SATUAN__', (barang.satuan||'-'))
            .replaceAll('__HAS_VARIANTS__', (poItem ? String(poItem.has_variants) === '1' : hasVar) ? '1' : '0');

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
            qtyInput.value = fmtInt(qtyInput.value) + 1;
        }

        bindRowEvents(row);
        applyPOMetadataToParent(row);
        idx++;
        syncParentQty(row);
        recalcTotal();
        return row;
    }

    function ensureParentFor(barang){
        let parent = findParentRow(barang.id);
        if (!parent){
            parent = addOrCreateParent(barang, true, false);
        }
        return parent;
    }

    function addOrIncrementChild(barang, varian, increment=false){
        const poItem = activePOId ? getPOItem(barang.id) : null;
        const poVariant = poItem?.variansById?.[String(varian.id)] || null;
        if (activePOId && (!poItem || !poVariant)) {
            warnNotInPO();
            return null;
        }

        const dup = findChildRow(barang.id, varian.id);
        if (dup){
            const qty = dup.querySelector('.qty-child');
            if (increment) {
                qty.value = fmtInt(qty.value) + 1;
            }
            applyPOMetadataToChild(dup);
            const parent = findParentRow(barang.id);
            syncParentQty(parent);
            recalcTotal();
            flashRow(dup);
            return dup;
        }

        const parent = ensureParentFor(barang);
        if (!parent) return null;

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
        if (increment) {
            child.querySelector('.qty-child').value = 1;
        }
        applyPOMetadataToChild(child);

        syncParentQty(parent);
        recalcTotal();
        flashRow(child);
        return child;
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
                addOrIncrementChild(data.barang, data.varian, true);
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
                    addOrCreateParent({...data.barang}, false, true);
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
        updateAllMismatch();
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

        document.querySelector('#items-body').innerHTML = '';
        idx = 0;

        const keys = Object.keys(oldItems).sort((a,b)=>parseInt(a)-parseInt(b));

        keys.forEach((k) => {
            const row = oldItems[k] || {};
            const meta = (row['__meta'] || {});
            const hasVar = String(meta['has_variants'] || '0') === '1' || (row['varian'] && Object.keys(row['varian']).length > 0);

            const barang = {
                id: row['barang_id'],
                nama_barang: meta['barang_nama'] || '-',
                kode_barang: meta['kode'] || '-',
                satuan: meta['satuan'] || (row['satuan'] || '-'),
            };

            idx = parseInt(k, 10);
            const parentEl = addOrCreateParent(barang, hasVar, false);

            if (!hasVar) {
                const qty = parseInt(row['qty'] || 0, 10);
                const inp = parentEl.querySelector('.qty');
                inp.value = isNaN(qty) ? 0 : qty;
            }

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

                addOrIncrementChild(barang, varian);

                const parentIdx = parentEl.dataset.itemIndex;
                const childRow = document.querySelector(`#items-body tr.child[data-parent-index="${parentIdx}"][data-varian-id="${varian.id}"]`);
                if (childRow) {
                    const q = parseInt(ch['qty'] || 0, 10);
                    childRow.querySelector('.qty-child').value = isNaN(q) ? 0 : q;
                }
            });

            syncParentQty(parentEl);
        });

        recalcTotal();
    }

    $(document).ready(function(){
        hydrateOldItems();
    });

    // ================== PURCHASE ORDER INTEGRATION ==================
    const poSelect = $('#purchase_order_id');
    let activePOId = '';
    let activePOCatalog = Object.create(null);

    function poRemainingQty(item){
        return fmtInt(item?.remaining_qty ?? item?.qty_remaining ?? item?.qty ?? 0);
    }

    function poOrderQty(item){
        return fmtInt(item?.order_qty ?? item?.qty_po ?? item?.qty ?? 0);
    }

    function resetPOContext(){
        activePOId = '';
        activePOCatalog = Object.create(null);
    }

    function setPOContext(payload){
        resetPOContext();
        activePOId = String(payload.po_id || '');

        (payload.items || []).forEach(item => {
            const barangId = String(item.barang?.id || '');
            if (!barangId) return;

            const variansById = Object.create(null);
            (item.varians || []).forEach(variant => {
                variansById[String(variant.barang_varian_id)] = variant;
            });

            activePOCatalog[barangId] = {
                ...item,
                variansById
            };
        });
    }

    function getPOItem(barangId){
        return activePOCatalog[String(barangId)] || null;
    }

    function warnNotInPO(){
        Swal.fire({
            icon: 'warning',
            title: 'Barang Tidak Sesuai PO',
            text: 'Barang ini tidak ada di Purchase Order yang dipilih.'
        });
    }

    function setQtyCell(row, selector, value){
        const cell = row.querySelector(selector);
        if (cell) cell.textContent = value === null ? '-' : String(value);
    }

    function clearPOMetadata(row){
        row.dataset.orderQty = '';
        row.dataset.remainingQty = '';
        setQtyCell(row, '.qty-po-value', null);
        setQtyCell(row, '.qty-sisa-value', null);
        row.classList.remove('row-mismatch');
    }

    function setPOMetadata(row, orderQty, remainingQty){
        row.dataset.orderQty = String(orderQty);
        row.dataset.remainingQty = String(remainingQty);
        setQtyCell(row, '.qty-po-value', orderQty);
        setQtyCell(row, '.qty-sisa-value', remainingQty);
    }

    // Catatan: Qty PO / Qty Sisa hanya referensi informatif — qty yang diterima
    // boleh melebihi (atau kurang dari) sisa PO. Warna merah di bawah ini murni
    // visual (penanda "tidak sama dengan sisa"), bukan validasi yang memblokir submit.
    function updateParentMismatch(parentRow){
        if (!parentRow) return;
        const qtyInput = parentRow.querySelector('.qty');
        const expectedRaw = parentRow.dataset.remainingQty;
        const isMismatch = activePOId && expectedRaw !== '' && qtyInput && fmtInt(qtyInput.value) !== fmtInt(expectedRaw);
        parentRow.classList.toggle('row-mismatch', !!isMismatch);
    }

    function updateChildMismatch(childRow){
        if (!childRow) return;
        const qtyInput = childRow.querySelector('.qty-child');
        const expectedRaw = childRow.dataset.remainingQty;
        const isMismatch = activePOId && expectedRaw !== '' && qtyInput && fmtInt(qtyInput.value) !== fmtInt(expectedRaw);
        childRow.classList.toggle('row-mismatch', !!isMismatch);
    }

    function updateAllMismatch(){
        els('#items-body tr.child').forEach(updateChildMismatch);
        els('#items-body tr.parent').forEach(updateParentMismatch);
    }

    function applyPOMetadataToParent(parentRow){
        if (!parentRow) return;

        const poItem = activePOId ? getPOItem(parentRow.dataset.barangId) : null;
        const parentPOB = parentRow.querySelector('.pob-id-parent');

        if (!activePOId || !poItem) {
            if (parentPOB) parentPOB.value = '';
            clearPOMetadata(parentRow);
            return;
        }

        setPOMetadata(parentRow, poOrderQty(poItem), poRemainingQty(poItem));
        if (parentPOB) parentPOB.value = poItem.pob_id || '';
        updateParentMismatch(parentRow);
    }

    function applyPOMetadataToChild(childRow){
        if (!childRow) return;

        const poItem = activePOId ? getPOItem(childRow.dataset.barangId) : null;
        const poVariant = poItem?.variansById?.[String(childRow.dataset.varianId)] || null;
        const childPOB = childRow.querySelector('.pob-id-child');

        if (!activePOId || !poVariant) {
            if (childPOB) childPOB.value = '';
            clearPOMetadata(childRow);
            return;
        }

        setPOMetadata(childRow, poOrderQty(poVariant), poRemainingQty(poVariant));
        if (childPOB) childPOB.value = poVariant.pob_id || '';
        updateChildMismatch(childRow);
    }

    async function loadPOsForVendor(vendorId, preselectId=null){
        const url = poSelect.data('url-list');
        poSelect.prop('disabled', true).empty().append('<option value=""></option>').trigger('change');
        if (!vendorId){ return; }
        try{
            const res = await fetch(`${url}?vendor_id=${encodeURIComponent(vendorId)}`, {headers:{'Accept':'application/json'}});
            if(!res.ok) throw new Error('Gagal memuat PO vendor ini.');
            const data = await res.json();

            const opts = ['<option value=""></option>'];
            (data||[]).forEach(po=>{
                const sisa = po.sisa_qty ?? po.jumlah_qty ?? 0;
                const total = po.jumlah_qty ?? 0;
                const text = `${po.nomor} - ${po.tanggal || ''} - Sisa: ${sisa} / PO: ${total}`;
                opts.push(`<option value="${po.id}">${text}</option>`);
            });
            poSelect.html(opts.join(''));
            poSelect.prop('disabled', false).trigger('change.select2');

            if (preselectId){
                poSelect.val(String(preselectId)).trigger('change');
            }
        }catch(e){
            Swal.fire({icon:'error', title:'Gagal', text:e.message || 'Gagal memuat daftar PO.'});
        }
    }

    function clearItems(){
        el('#items-body').innerHTML = '';
        idx = 0;
        recalcTotal();
    }

    async function prefillFromPO(poId){
        if (!poId) return;
        const base = poSelect.data('url-items-base');
        try{
            const res = await fetch(`${base}/${poId}/items`, {headers:{'Accept':'application/json'}});
            if(!res.ok) throw new Error('Gagal mengambil detail PO.');
            const payload = await res.json();

            clearItems();
            setPOContext(payload);

            if (!payload.items || payload.items.length === 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'PO Sudah Terpenuhi',
                    text: 'Tidak ada barang dengan sisa qty pada Purchase Order ini.'
                });
                return;
            }

            (payload.items || []).forEach(item => {
                const barang = {
                    id: item.barang.id,
                    kode_barang: item.barang.kode_barang,
                    nama_barang: item.barang.nama_barang,
                    satuan: item.barang.satuan,
                };

                const hasVar = Array.isArray(item.varians) && item.varians.length > 0;
                const parentEl = addOrCreateParent(barang, hasVar, false);
                if (!parentEl) return;

                // Set POB id on parent
                const parentIdx = parentEl.dataset.itemIndex;
                const parentPOB = parentEl.querySelector(`input[name="items[${parentIdx}][purchase_order_barang_id]"]`);
                if (parentPOB) parentPOB.value = item.pob_id || '';
                applyPOMetadataToParent(parentEl);

                if (hasVar){
                    item.varians.forEach((v) => {
                        addOrIncrementChild(barang, {
                            id: v.barang_varian_id,
                            barcode_varian: v.barcode_varian,
                            label: v.label,
                        });
                        const childRow = el(`#items-body tr.child[data-parent-index="${parentIdx}"][data-varian-id="${v.barang_varian_id}"]`);
                        if (childRow){
                            childRow.querySelector('.qty-child').value = 0;
                            const childPOB = childRow.querySelector('input.pob-id-child');
                            if (childPOB) childPOB.value = v.pob_id || '';
                            applyPOMetadataToChild(childRow);
                        }
                    });
                    syncParentQty(parentEl);
                } else {
                    const qtyInput = parentEl.querySelector('.qty');
                    if (qtyInput){ qtyInput.value = 0; }
                }
            });

            recalcTotal();
        }catch(e){
            Swal.fire({icon:'error', title:'Gagal', text:e.message || 'Gagal memuat detail PO.'});
        }
    }

    // When vendor changes, confirm if there are existing items/PO then reload PO list
    let prevVendorId = $('#vendor_id').val() || '';
    let revertingVendor = false;
    $('#vendor_id').on('change', function(){
        if (revertingVendor) {
            revertingVendor = false;
            prevVendorId = this.value;
            return;
        }

        const vendorId = this.value;
        const hasExistingRows = els('#items-body tr').length > 0;
        const hasSelectedPO = !!poSelect.val();

        const proceed = () => {
            poSelect.val(null).trigger('change');
            clearItems();
            resetPOContext();
            loadPOsForVendor(vendorId);
            prevVendorId = vendorId;
        };

        if (hasExistingRows || hasSelectedPO){
            Swal.fire({
                icon: 'question',
                title: 'Ganti Vendor?',
                text: 'Mengganti vendor akan mengosongkan item dan pilihan PO saat ini. Lanjutkan?',
                showCancelButton: true,
                confirmButtonText: 'Ya, lanjut',
                cancelButtonText: 'Batal'
            }).then(res => {
                if (res.isConfirmed) {
                    proceed();
                } else {
                    revertingVendor = true;
                    $('#vendor_id').val(prevVendorId).trigger('change.select2');
                }
            });
        } else {
            proceed();
        }
    });

    // When PO changes, confirm and prefill items
    poSelect.on('change', function(){
        const poId = this.value;
        if (!poId){
            resetPOContext();
            return;
        }
        const hasExisting = els('#items-body tr').length > 0;
        if (hasExisting){
            Swal.fire({
                icon:'question', title:'Ganti Purchase Order?',
                text: 'Semua item saat ini akan diganti sesuai PO terpilih. Lanjutkan?',
                showCancelButton:true, confirmButtonText:'Lanjut', cancelButtonText:'Batal'
            }).then(res=>{ if(res.isConfirmed){ prefillFromPO(poId); } else { poSelect.val(null).trigger('change'); } });
        } else {
            prefillFromPO(poId);
        }
    });

    // Prefill if $purchaseOrder is provided from server
    $(document).ready(function(){
        const preselectedPO = {{ !empty($purchaseOrder) ? (int)$purchaseOrder->id : 'null' }};
        const preselectedVendor = {{ !empty($purchaseOrder) ? (int)$purchaseOrder->vendor_id : (old('vendor_id') ? (int)old('vendor_id') : 'null') }};
        if (preselectedVendor){
            $('#vendor_id').val(String(preselectedVendor)).trigger('change');
            // After loading list, select the PO and prefill
            setTimeout(()=>{ loadPOsForVendor(preselectedVendor, preselectedPO); }, 200);
            if (preselectedPO){
                // prefill items slightly later to ensure options loaded
                setTimeout(()=>{ prefillFromPO(preselectedPO); }, 600);
            }
        }
    });
})();
</script>
@endpush
