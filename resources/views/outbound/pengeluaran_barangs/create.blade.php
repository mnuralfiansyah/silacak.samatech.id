@extends('layouts.app')

@section('title', 'Tambah Sorting Barang')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-dolly text-primary"></i> Tambah Sorting</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('pengeluaran_barangs.index') }}">Sorting
                                    Barang</a></li>
                            <li class="breadcrumb-item active">Tambah</li>
                        </ol>
                    </div>
                </div>

                <div class="row mb-2">

                    <div class="col-md-12">
                        <div class="card card-primary card-outline">
                            <div class="card-body">
                                <div class="chip-wrap">
                                    @foreach ($kategori_barangs as $item)
                                        <div class="chip {{ $item->class ?: 'chip-default' }}"
                                            data-category-id="{{ $item->id }}" role="button" tabindex="0"
                                            aria-pressed="false">
                                            <span class="chip-check d-none"><i class="fas fa-check"></i></span>
                                            <i class="{{ $item->icon ?: 'fas fa-box' }}"></i>
                                            <span
                                                class="chip-name">{{ $item->nama_kategori_barang ?: 'Tanpa Kategori' }}</span>
                                            <span class="chip-count"><strong
                                                    class="chip-remaining-count">0</strong></span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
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
                <form action="{{ route('pengeluaran_barangs.store') }}" method="POST" id="out-form"
                    enctype="multipart/form-data">@csrf
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="card card-primary card-outline">
                                <div class="card-header"><strong>Informasi Sorting</strong></div>
                                <div class="card-body">
                                    @php
                                        $tglOld = old('tanggal', now()->toDateString());
                                        $tglDisp = \Carbon\Carbon::parse($tglOld)->format('d-m-Y');
                                    @endphp
                                    <div class="form-group" style="display: none"><label>Nomor (opsional)</label><input type="text"
                                            name="nomor" class="form-control" placeholder="Otomatis jika dikosongkan"
                                            value="{{ old('nomor') }}"></div>


                                    <div class="form-group hide" style="display: none;"><label>Grand Total</label><input type="text"
                                            name="grand_total" class="form-control rupiah" placeholder=""
                                            value="{{ old('grand_total', 'Rp 0') }}"></div>


                                            <div class="form-group"><label>Jumlah Koli</label><input type="text"
                                            name="jumlah_koli" class="form-control" placeholder=""
                                            value="{{ old('jumlah_koli', '0') }}" required></div>





                                    <div class="form-group"><label>Tanggal <span class="text-danger">*</span></label><input
                                            type="hidden" name="tanggal" id="tanggal-hidden"
                                            value="{{ $tglOld }}"><input type="text" id="tanggal-display"
                                            class="form-control datepicker" value="{{ $tglDisp }}" autocomplete="off"
                                            required></div>
                                    <div class="form-group"><label>Sekolah <span class="text-danger">*</span></label><select
                                            name="customer_id" id="customer_id" class="form-control" required
                                            data-placeholder="-- Pilih Sekolah --" style="width: 100%">
                                            <option value=""></option>
                                            @foreach ($customers as $c)
                                                <option value="{{ $c->id }}"
                                                    {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                                    {{ $c->nama_customer }}
                                                    @if (!empty($c->jenis_sekolah))
                                                        ({{ $c->jenis_sekolah }})
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group"><label>Sekolah Order (opsional)</label><select
                                            id="customer_order_id" name="customer_order_id" class="form-control"
                                            data-placeholder="-- Pilih Sekolah Order --" disabled
                                            data-url-list="{{ url('/outbound/ajax/customer-orders/by-customer') }}"
                                            data-url-items-base="{{ url('/outbound/ajax/customer-orders') }}"
                                            style="width: 100%">
                                            <option value=""></option>
                                        </select><small class="form-text text-muted">Daftar Sekolah Order akan muncul
                                            setelah memilih Sekolah.</small></div>
                                    <div class="form-group"><label>Gudang <span class="text-danger">*</span></label><select
                                            name="gudang_id" id="gudang_id" class="form-control"
                                            data-placeholder="-- Pilih Gudang --" required style="width: 100%">
                                            <option value=""></option>
                                            @foreach ($gudangs as $g)
                                                <option value="{{ $g->id }}"
                                                    {{ old('gudang_id') == $g->id ? 'selected' : '' }}>
                                                    {{ $g->nama_gudang }}
                                                </option>
                                            @endforeach
                                        </select></div>
                                    <div class="form-group mb-0"><label>Catatan</label>
                                        <textarea name="catatan" rows="3" class="form-control" placeholder="(opsional)">{{ old('catatan') }}</textarea>
                                    </div>

                                    <div class="form-group mt-3">
                                        <label class="d-block">Lampiran Gambar (bisa lebih dari 1)</label>
                                        <input type="file" name="images[]" id="images-input" multiple
                                            accept="image/*" class="form-control-file">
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
                                                <small class="text-muted">Sisa Qty Order:</small>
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
                                                    <th style="width:130px;" class="text-right th-order-qty d-none">Sisa
                                                        Qty Order</th>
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
                                <div class="card-footer text-right"><a href="{{ route('pengeluaran_barangs.index') }}"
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
        <!-- Ionicons -->
        <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">


        <link href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker.min.css"
            rel="stylesheet" />
        <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2/css/select2.min.css">
        <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">

        <style>
            .chip-wrap {
                display: flex;
                flex-wrap: wrap;
                gap: 7px;
                padding: 10px 0;
            }

            .chip {
                display: inline-flex;
                align-items: center;
                 gap: 18px;                    /* ← jarak icon & teks */
                padding: 8px 16px 8px 12px;  /* ← padding lebih besar */
                border-radius: 999px;
                border: 0.5px solid;
                white-space: nowrap;
                 font-size: 21px;             /* ← ukuran teks */
                cursor: pointer;
                transition: box-shadow .15s ease, transform .15s ease;
                user-select: none;
            }

            .chip:hover {
                transform: translateY(-1px);
            }

            .chip:focus {
                outline: 0;
                box-shadow: 0 0 0 3px rgba(0, 123, 255, .25);
            }

            .chip.is-selected {
                border-width: 2px;
                box-shadow: 0 0 0 3px rgba(40, 167, 69, .22);
            }

            .chip .chip-check {
                width: 30px;
                height: 30px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex: 0 0 30px;
                border-radius: 50%;
                background: #28a745;
                color: #fff;
            }

            .chip .chip-check i {
                font-size: 16px;
            }

            .chip > i {
                font-size: 35px;             /* ← ukuran icon */
            }

            .chip .chip-name {
                font-weight: bold;
            }

            .chip .chip-count {
                font-weight: 600;
                 font-size: 21px;             /* ← ukuran angka */
                border-radius: 999px;
                padding: 2px 10px;           /* ← padding badge angka */
                margin-left: 2px;
            }

            /* ── Baju — biru ── */
            .chip-default {
                background: #f4f6f9;
                border-color: #adb5bd;
                color: #495057;
            }

            .chip-default .chip-count {
                background: #dee2e6;
                color: #343a40;
            }

            .chip-baju {
                background: #E6F1FB;
                border-color: #85B7EB;
                color: #0C447C;
            }

            .chip-baju i {
                color: #185FA5;
            }

            .chip-baju .chip-count {
                background: #B5D4F4;
                color: #042C53;
            }

            /* ── Celana — teal ── */
            .chip-celana {
                background: #E1F5EE;
                border-color: #5DCAA5;
                color: #085041;
            }

            .chip-celana i {
                color: #0F6E56;
            }

            .chip-celana .chip-count {
                background: #9FE1CB;
                color: #04342C;
            }

            /* ── Rok — pink ── */
            .chip-rok {
                background: #FBEAF0;
                border-color: #ED93B1;
                color: #72243E;
            }

            .chip-rok i {
                color: #993556;
            }

            .chip-rok .chip-count {
                background: #F4C0D1;
                color: #4B1528;
            }

            /* ── Sepatu — amber ── */
            .chip-sepatu {
                background: #FAEEDA;
                border-color: #EF9F27;
                color: #633806;
            }

            .chip-sepatu i {
                color: #854F0B;
            }

            .chip-sepatu .chip-count {
                background: #FAC775;
                color: #412402;
            }

            /* ── Tas — ungu ── */
            .chip-tas {
                background: #EEEDFE;
                border-color: #AFA9EC;
                color: #3C3489;
            }

            .chip-tas i {
                color: #534AB7;
            }

            .chip-tas .chip-count {
                background: #CECBF6;
                color: #26215C;
            }

            /* ── Baju Olahraga — oranye ── */
            .chip-baju-olahraga {
                background: #FDEDE2;
                border-color: #F5A46B;
                color: #7A2E06;
            }

            .chip-baju-olahraga i {
                color: #C2410C;
            }

            .chip-baju-olahraga .chip-count {
                background: #F9C9A4;
                color: #4A1B03;
            }

            /* ── Celana Olahraga — hijau ── */
            .chip-celana-olahraga {
                background: #EEF6DF;
                border-color: #9BCB5A;
                color: #3A5A0E;
            }

            .chip-celana-olahraga i {
                color: #4D7C0F;
            }

            .chip-celana-olahraga .chip-count {
                background: #CDE6A6;
                color: #26400A;
            }

            /* ── Batik — cokelat ── */
            .chip-batik {
                background: #F5ECE3;
                border-color: #C9A27C;
                color: #5C3714;
            }

            .chip-batik i {
                color: #7C4A1E;
            }

            .chip-batik .chip-count {
                background: #E6CFB6;
                color: #3B220B;
            }

            /* ── Rompi — abu kebiruan ── */
            .chip-rompi {
                background: #ECEFF6;
                border-color: #A3AFCC;
                color: #2F3A5C;
            }

            .chip-rompi i {
                color: #3C4B77;
            }

            .chip-rompi .chip-count {
                background: #CDD4E6;
                color: #1E2640;
            }

            /* ── Group label ── */
            .chip-group-label {
                width: 100%;
                font-size: 11px;
                font-weight: 500;
                color: #6c757d;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                margin: 10px 0 2px;
            }

            .chip-group-label:first-child {
                margin-top: 0;
            }

            .chip-group-label i {
                font-size: 13px;
                vertical-align: -1px;
                margin-right: 4px;
            }
        </style>

        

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
                color: #212529 !important;
            }

            .item-row.row-mismatch>td {
                background-color: #f8d7da !important;
                color: #491217 !important;
            }

            .item-row.row-mismatch>td .text-muted,
            .item-row.row-mismatch>td .order-qty-value {
                color: #6b1d27 !important;
            }

            .item-row.row-mismatch>td input {
                background-color: #fff !important;
                color: #212529 !important;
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
                const barangCategoryMap = @json($barangs->pluck('kategori_barang_id', 'id'));
                const categoryNameMap = @json($kategori_barangs->pluck('nama_kategori_barang', 'id'));
                let activeOrderId = '';
                let activeOrderTotal = 0;
                let activeOrderCatalog = Object.create(null);
                let activeCategoryRemainingTotals = Object.create(null);
                let activeCategoryNames = Object.create(null);
                const selectedOrderCategories = new Set();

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
                    $('#customer_id').select2({
                        theme: 'bootstrap4',
                        placeholder: '-- Pilih Sekolah --',
                        allowClear: true
                    });
                    $('#gudang_id').select2({
                        theme: 'bootstrap4',
                        placeholder: '-- Pilih Gudang --',
                        allowClear: true
                    });
                    $('#customer_order_id').select2({
                        theme: 'bootstrap4',
                        placeholder: '-- Pilih Sekolah Order --',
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

                function categoryKey(categoryId) {
                    return categoryId === null || categoryId === undefined || categoryId === '' ?
                        'uncategorized' :
                        String(categoryId);
                }

                function ensureCategoryChip(categoryId, categoryName = null) {
                    const key = categoryKey(categoryId);
                    let chip = el(`.chip-wrap .chip[data-category-id="${key}"]`);
                    if (chip) return chip;

                    chip = document.createElement('div');
                    chip.className = 'chip chip-default';
                    chip.dataset.categoryId = key;
                    chip.setAttribute('role', 'button');
                    chip.setAttribute('tabindex', '0');
                    chip.setAttribute('aria-pressed', 'false');

                    const check = document.createElement('span');
                    check.className = 'chip-check d-none';
                    check.innerHTML = '<i class="fas fa-check"></i>';
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-box';
                    const name = document.createElement('span');
                    name.className = 'chip-name';
                    name.textContent = categoryName || categoryNameMap[key] || 'Tanpa Kategori';
                    const remaining = document.createElement('span');
                    remaining.className = 'chip-count';
                    remaining.innerHTML = '<strong class="chip-remaining-count">0</strong>';

                    chip.append(check, icon, name, remaining);
                    el('.chip-wrap').appendChild(chip);
                    return chip;
                }

                function setCategoryChipSelected(chip, selected) {
                    if (!chip) return;
                    const key = categoryKey(chip.dataset.categoryId);
                    chip.classList.toggle('is-selected', selected);
                    chip.setAttribute('aria-pressed', selected ? 'true' : 'false');
                    chip.querySelector('.chip-check')?.classList.toggle('d-none', !selected);
                    if (selected) {
                        selectedOrderCategories.add(key);
                    } else {
                        selectedOrderCategories.delete(key);
                    }
                }

                function resetCategoryChipSelections() {
                    selectedOrderCategories.clear();
                    els('.chip-wrap .chip').forEach(chip => setCategoryChipSelected(chip, false));
                }

                function restoreCategoryChipSelections(categoryIds = null) {
                    resetCategoryChipSelections();
                    if (!activeOrderId) return;

                    let keys = Array.isArray(categoryIds) ?
                        categoryIds.map(categoryKey) :
                        els('#items-body tr.parent').map(row => categoryKey(row.dataset.categoryId));

                    const availableKeys = new Set(
                        Object.values(activeOrderCatalog).map(item =>
                            categoryKey(item?.barang?.kategori_barang_id)
                        )
                    );

                    [...new Set(keys)].forEach(key => {
                        if (!availableKeys.has(key)) return;
                        const chip = ensureCategoryChip(
                            key === 'uncategorized' ? null : key,
                            activeCategoryNames[key] || categoryNameMap[key]
                        );
                        setCategoryChipSelected(chip, true);
                    });
                }

                function getOrderItem(barangId) {
                    return activeOrderCatalog[String(barangId)] || null;
                }

                function applyOrderMetadataToParent(parentRow) {
                    if (!parentRow) return;
                    const barangId = String(parentRow.dataset.barangId || '');
                    const orderItem = getOrderItem(barangId);
                    const categoryId = orderItem?.barang?.kategori_barang_id ?? barangCategoryMap[barangId] ?? null;
                    parentRow.dataset.categoryId = categoryKey(categoryId);

                    const orderQty = activeOrderId && orderItem ?
                        fmtInt(orderItem.remaining_qty || 0) :
                        null;
                    parentRow.dataset.orderQty = orderQty === null ? '' : String(orderQty);
                    const orderCellWrapper = parentRow.querySelector('td.order-qty');
                    if (orderCellWrapper) {
                        orderCellWrapper.classList.toggle('d-none', !activeOrderId);
                    }
                    const orderCell = parentRow.querySelector('.order-qty .order-qty-value');
                    if (orderCell) orderCell.textContent = orderQty === null ? '-' : String(orderQty);
                    const qtyInput = parentRow.querySelector('.qty');
                    if (qtyInput) {
                        if (orderQty === null) {
                            qtyInput.removeAttribute('max');
                        } else {
                            qtyInput.max = String(orderQty);
                        }
                    }

                    const cobInput = parentRow.querySelector('.cob-id-parent');
                    if (cobInput) cobInput.value = activeOrderId ? (orderItem?.cob_id || '') : '';
                }

                function applyOrderMetadataToChild(childRow) {
                    if (!childRow) return;
                    const orderItem = getOrderItem(childRow.dataset.barangId);
                    const orderVariant = orderItem?.variansById?.[String(childRow.dataset.varianId)] || null;
                    const orderQty = activeOrderId && orderVariant ?
                        fmtInt(orderVariant.remaining_qty || 0) :
                        null;
                    childRow.dataset.orderQty = orderQty === null ? '' : String(orderQty);

                    const orderCellWrapper = childRow.querySelector('td.order-qty');
                    if (orderCellWrapper) {
                        orderCellWrapper.classList.toggle('d-none', !activeOrderId);
                    }
                    const orderCell = childRow.querySelector('.order-qty .order-qty-value');
                    if (orderCell) orderCell.textContent = orderQty === null ? '-' : String(orderQty);
                    const qtyInput = childRow.querySelector('.qty-child');
                    if (qtyInput) {
                        if (orderQty === null) {
                            qtyInput.removeAttribute('max');
                        } else {
                            qtyInput.max = String(orderQty);
                        }
                    }
                    const cobInput = childRow.querySelector('.cob-id-child');
                    if (cobInput) cobInput.value = activeOrderId ? (orderVariant?.cob_id || '') : '';
                }

                function refreshAllOrderMetadata() {
                    els('#items-body tr.parent').forEach(applyOrderMetadataToParent);
                    els('#items-body tr.child').forEach(applyOrderMetadataToChild);
                    recalcTotal();
                }

                function resetOrderContext() {
                    activeOrderId = '';
                    activeOrderTotal = 0;
                    activeOrderCatalog = Object.create(null);
                    activeCategoryRemainingTotals = Object.create(null);
                    activeCategoryNames = Object.create(null);
                    resetCategoryChipSelections();
                    refreshAllOrderMetadata();
                }

                function setOrderContext(payload) {
                    resetCategoryChipSelections();
                    activeOrderId = String(payload.co_id || '');
                    activeOrderTotal = fmtInt(payload.remaining_qty || 0);
                    activeOrderCatalog = Object.create(null);
                    activeCategoryRemainingTotals = Object.create(null);
                    activeCategoryNames = Object.create(null);

                    (payload.categories || []).forEach(category => {
                        const key = categoryKey(category.id);
                        activeCategoryRemainingTotals[key] = fmtInt(category.remaining_qty || 0);
                        activeCategoryNames[key] = category.nama_kategori_barang || 'Tanpa Kategori';
                        ensureCategoryChip(category.id, activeCategoryNames[key]);
                    });

                    (payload.items || []).forEach(item => {
                        const barangId = String(item.barang.id);
                        const variansById = Object.create(null);
                        (item.varians || []).forEach(variant => {
                            variansById[String(variant.barang_varian_id)] = variant;
                        });
                        activeOrderCatalog[barangId] = {
                            ...item,
                            variansById
                        };
                        if (item.barang.kategori_barang_id !== null && item.barang.kategori_barang_id !==
                            undefined) {
                            barangCategoryMap[barangId] = item.barang.kategori_barang_id;
                        }
                    });

                    refreshAllOrderMetadata();
                }

                function orderItemsByCategory(categoryId) {
                    const key = categoryKey(categoryId);
                    return Object.values(activeOrderCatalog).filter(item => {
                        return categoryKey(item?.barang?.kategori_barang_id) === key &&
                            fmtInt(item?.remaining_qty || 0) > 0;
                    });
                }

                function addOrderCategoryItems(categoryId) {
                    orderItemsByCategory(categoryId).forEach(item => {
                        const barang = item.barang;
                        const hasVariants = String(item.has_variants) === '1';
                        const existingParent = findParentRow(barang.id);
                        const parent = addOrCreateParent(barang, hasVariants, false);

                        if (!hasVariants) {
                            if (!existingParent) {
                                parent.querySelector('.qty').value = 0;
                            }
                            applyOrderMetadataToParent(parent);
                            return;
                        }

                        (item.varians || []).filter(variant => fmtInt(variant.remaining_qty || 0) > 0)
                        .forEach(variant => {
                            const existingChild = findChildRow(barang.id, variant.barang_varian_id);
                            if (existingChild) {
                                applyOrderMetadataToChild(existingChild);
                                return;
                            }

                            const child = addOrIncrementChild(barang, {
                                id: variant.barang_varian_id,
                                barcode_varian: variant.barcode_varian,
                                label: variant.label
                            });
                            child.querySelector('.qty-child').value = 0;
                            applyOrderMetadataToChild(child);
                        });
                        syncParentQty(parent);
                    });
                    recalcTotal();
                    updateAllMismatch();
                }

                function removeZeroQtyCategoryItems(categoryId) {
                    const key = categoryKey(categoryId);
                    let retainedQtyItems = 0;

                    els(`#items-body tr.parent[data-category-id="${key}"]`).forEach(parent => {
                        const parentIdx = parent.dataset.itemIndex;
                        if (parent.dataset.hasVariants === '1') {
                            els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(child => {
                                if (fmtInt(child.querySelector('.qty-child')?.value || 0) > 0) {
                                    retainedQtyItems++;
                                } else {
                                    child.remove();
                                }
                            });

                            const remainingChildren = els(
                                `#items-body tr.child[data-parent-index="${parentIdx}"]`);
                            if (remainingChildren.length === 0) {
                                parent.remove();
                            } else {
                                syncParentQty(parent);
                            }
                            return;
                        }

                        if (fmtInt(parent.querySelector('.qty')?.value || 0) > 0) {
                            retainedQtyItems++;
                        } else {
                            parent.remove();
                        }
                    });

                    recalcTotal();
                    updateAllMismatch();
                    return retainedQtyItems;
                }

                function toggleCategoryChip(chip) {
                    if (!activeOrderId) {
                        Swal.fire({
                            icon: 'info',
                            title: 'Pilih Sekolah Order',
                            text: 'Pilih Sekolah Order terlebih dahulu sebelum memilih kategori barang.'
                        });
                        return;
                    }

                    const categoryId = categoryKey(chip.dataset.categoryId);
                    if (fmtInt(activeCategoryRemainingTotals[categoryId] || 0) <= 0) {
                        Swal.fire({
                            icon: 'info',
                            title: 'Kategori Sudah Selesai',
                            text: 'Semua barang pada kategori ini sudah dikeluarkan sesuai order.'
                        });
                        return;
                    }
                    const willSelect = !selectedOrderCategories.has(categoryId);
                    setCategoryChipSelected(chip, willSelect);

                    if (willSelect) {
                        addOrderCategoryItems(categoryId);
                        return;
                    }

                    const retainedQtyItems = removeZeroQtyCategoryItems(categoryId);
                    if (retainedQtyItems > 0) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Barang Tetap Dipertahankan',
                            text: `${retainedQtyItems} barang dengan Qty lebih dari 0 tetap ada di tabel.`,
                            confirmButtonText: 'Lanjut'
                        });
                    }
                }

                el('.chip-wrap').addEventListener('click', event => {
                    const chip = event.target.closest('.chip');
                    if (chip) toggleCategoryChip(chip);
                });

                el('.chip-wrap').addEventListener('keydown', event => {
                    if (event.key !== 'Enter' && event.key !== ' ') return;
                    const chip = event.target.closest('.chip');
                    if (!chip) return;
                    event.preventDefault();
                    toggleCategoryChip(chip);
                });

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
                        applyOrderMetadataToParent(existing);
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
                    applyOrderMetadataToParent(row);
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
                        applyOrderMetadataToChild(child);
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
                    applyOrderMetadataToChild(child);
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
                    if (!inp) return;
                    const hasOrderQty = activeOrderId && childRow.dataset.orderQty !== '';
                    const isMismatch = !!hasOrderQty &&
                        fmtInt(inp.value || 0) !== fmtInt(childRow.dataset.orderQty || 0);
                    inp.classList.toggle('mismatch', isMismatch);
                    childRow.classList.toggle('row-mismatch', isMismatch);
                }

                function updateParentMismatch(parentRow) {
                    const inp = parentRow.querySelector('.qty');
                    if (!inp) return;
                    const hasOrderQty = activeOrderId && parentRow.dataset.orderQty !== '';
                    const isMismatch = !!hasOrderQty &&
                        fmtInt(inp.value || 0) !== fmtInt(parentRow.dataset.orderQty || 0);
                    inp.classList.toggle('mismatch', isMismatch);
                    parentRow.classList.toggle('row-mismatch', isMismatch);
                }

                function updateAllMismatch() {
                    els('#items-body tr.child').forEach(updateChildMismatch);
                    els('#items-body tr.parent').forEach(updateParentMismatch);
                }

                function computeOrderTotal() {
                    return activeOrderId ? activeOrderTotal : 0;
                }

                function updateCategorySummary() {
                    els('.chip-wrap .chip').forEach(chip => {
                        const key = categoryKey(chip.dataset.categoryId);
                        const remainingCount = chip.querySelector('.chip-remaining-count');
                        if (remainingCount) remainingCount.textContent = '0';
                        chip.classList.toggle(
                            'd-none',
                            !!activeOrderId && fmtInt(activeCategoryRemainingTotals[key] || 0) <= 0
                        );
                    });

                    Object.keys(activeCategoryRemainingTotals).forEach(key => {
                        const chip = ensureCategoryChip(key === 'uncategorized' ? null : key,
                            activeCategoryNames[key]);
                        const remainingCount = chip.querySelector('.chip-remaining-count');
                        if (remainingCount) {
                            remainingCount.textContent = String(activeCategoryRemainingTotals[key]);
                        }
                    });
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
                    updateCategorySummary();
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

                const coSelect = $('#customer_order_id');
                let prevCOId = coSelect.val() || '';
                let revertingCO = false;
                let suppressCOConfirm = false;
                async function loadCOsForCustomer(customerId, preselectId = null) {
                    const url = coSelect.data('url-list');
                    coSelect.prop('disabled', true).empty().append('<option value=""></option>').trigger('change');
                    if (!customerId) return;
                    try {
                        const res = await fetch(`${url}?customer_id=${encodeURIComponent(customerId)}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) throw new Error('Gagal memuat Customer Order untuk customer ini.');
                        const data = await res.json();
                        const opts = ['<option value=""></option>'];
                        (data || []).forEach(co => {
                            const text = `${co.nomor} — ${co.tanggal||''} — Qty: ${co.jumlah_qty??0}`;
                            opts.push(`<option value="${co.id}">${text}</option>`);
                        });
                        coSelect.html(opts.join(''));
                        coSelect.prop('disabled', false).trigger('change.select2');
                        if (preselectId) {
                            coSelect.val(String(preselectId)).trigger('change');
                        }
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: e.message || 'Gagal memuat daftar Customer Order.'
                        });
                    }
                }

                function clearItems() {
                    el('#items-body').innerHTML = '';
                    idx = 0;
                    recalcTotal();
                    // Hide order qty column when items cleared (likely CO changed/cleared)
                    toggleOrderQtyColumn(false);
                }
                async function prefillFromCO(coId) {
                    if (!coId) return;
                    const base = coSelect.data('url-items-base');
                    try {
                        const res = await fetch(`${base}/${coId}/items`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) throw new Error('Gagal mengambil detail Customer Order.');
                        const payload = await res.json();
                        clearItems();
                        setOrderContext(payload);
                        toggleOrderQtyColumn(true);
                        recalcTotal();
                        try {
                            document.dispatchEvent(new CustomEvent('co:prefilled'));
                        } catch (e) {}
                    } catch (e) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: e.message || 'Gagal memuat detail Customer Order.'
                        });
                    }
                }
                let prevCustomerId = $('#customer_id').val() || '';
                let revertingCustomer = false;
                $('#customer_id').on('change', function() {
                    if (revertingCustomer) {
                        revertingCustomer = false;
                        prevCustomerId = this.value;
                        return;
                    }
                    const customerId = this.value;
                    const hasExisting = els('#items-body tr').length > 0;
                    const hasCO = !!coSelect.val();
                    const proceed = () => {
                        suppressCOConfirm = true;
                        coSelect.val(null).trigger('change');
                        prevCOId = '';
                        setTimeout(() => {
                            suppressCOConfirm = false;
                        }, 0);
                        clearItems();
                        resetOrderContext();
                        loadCOsForCustomer(customerId);
                        prevCustomerId = customerId;
                    };
                    if (hasExisting || hasCO) {
                        Swal.fire({
                            icon: 'question',
                            title: 'Ganti Customer?',
                            text: 'Mengganti customer akan mengosongkan item dan pilihan Customer Order saat ini. Lanjutkan?',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, lanjut',
                            cancelButtonText: 'Batal'
                        }).then(res => {
                            if (res.isConfirmed) {
                                proceed();
                            } else {
                                revertingCustomer = true;
                                $('#customer_id').val(prevCustomerId).trigger('change.select2');
                            }
                        });
                    } else {
                        proceed();
                    }
                });
                // Extra guard: confirm on Select2 clear button as well
                coSelect.on('select2:clear', function(e) {
                    if (suppressCOConfirm) return;
                    if (revertingCO) {
                        revertingCO = false;
                        return;
                    }
                    // Re-apply previous value until user confirms
                    e.preventDefault();
                    Swal.fire({
                        icon: 'question',
                        title: 'Hapus Customer Order?',
                        text: 'Menghapus Customer Order akan mengosongkan item di tabel. Lanjutkan?',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, hapus',
                        cancelButtonText: 'Batal'
                    }).then(res => {
                        if (res.isConfirmed) {
                            suppressCOConfirm = true;
                            coSelect.val(null).trigger('change.select2');
                            setTimeout(() => {
                                suppressCOConfirm = false;
                            }, 0);
                            clearItems();
                            resetOrderContext();
                            prevCOId = '';
                        } else {
                            revertingCO = true;
                            coSelect.val(prevCOId).trigger('change.select2');
                        }
                    });
                });

                coSelect.on('change', function() {
                    const coId = this.value;
                    // Programmatic changes: respect but don't prompt
                    if (suppressCOConfirm) {
                        toggleOrderQtyColumn(!!coId);
                        prevCOId = coId || '';
                        return;
                    }

                    // Handle revert loop
                    if (revertingCO) {
                        revertingCO = false;
                        toggleOrderQtyColumn(!!(prevCOId));
                        return;
                    }

                    // If cleared by user, confirm removal
                    if (!coId) {
                        Swal.fire({
                            icon: 'question',
                            title: 'Hapus Customer Order?',
                            text: 'Menghapus Customer Order akan mengosongkan item di tabel. Lanjutkan?',
                            showCancelButton: true,
                            confirmButtonText: 'Ya, hapus',
                            cancelButtonText: 'Batal'
                        }).then(res => {
                            if (res.isConfirmed) {
                                suppressCOConfirm = true;
                                // ensure select is actually cleared (in case value changed via keyboard)
                                coSelect.val(null).trigger('change.select2');
                                setTimeout(() => {
                                    suppressCOConfirm = false;
                                }, 0);
                                clearItems();
                                resetOrderContext();
                                prevCOId = '';
                            } else {
                                revertingCO = true;
                                coSelect.val(prevCOId).trigger('change.select2');
                            }
                        });
                        return;
                    }

                    // Toggle order qty column visibility based on selection
                    toggleOrderQtyColumn(true);
                    const hasExisting = els('#items-body tr').length > 0;
                    if (hasExisting) {
                        Swal.fire({
                            icon: 'question',
                            title: 'Ganti Customer Order?',
                            text: 'Item hasil scan saat ini akan dikosongkan dan informasi order akan diganti. Lanjutkan?',
                            showCancelButton: true,
                            confirmButtonText: 'Lanjut',
                            cancelButtonText: 'Batal'
                        }).then(res => {
                            if (res.isConfirmed) {
                                prefillFromCO(coId);
                                prevCOId = coId;
                            } else {
                                revertingCO = true;
                                coSelect.val(prevCOId).trigger('change.select2');
                            }
                        });
                    } else {
                        prefillFromCO(coId);
                        prevCOId = coId;
                    }
                });
                $(document).ready(function() {
                    const preselectedCO = {{ !empty($customerOrder) ? (int) $customerOrder->id : 'null' }};
                    const preselectedCustomer =
                        {{ !empty($customerOrder) ? (int) $customerOrder->customer_id : (old('customer_id') ? (int) old('customer_id') : 'null') }};
                    if (preselectedCustomer) {
                        $('#customer_id').val(String(preselectedCustomer)).trigger('change');
                        setTimeout(() => {
                            loadCOsForCustomer(preselectedCustomer, preselectedCO);
                        }, 200);
                    }
                    // Initial toggle state for order qty column
                    toggleOrderQtyColumn(!!$('#customer_order_id').val());
                });

                window._addOrCreateParent = addOrCreateParent;
                window._addOrIncrementChild = addOrIncrementChild;
                window._syncParentQty = syncParentQty;
                window._recalcTotal = recalcTotal;
                window._restoreCategoryChipSelections = restoreCategoryChipSelections;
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
                            customer_id: document.querySelector('#customer_id')?.value || '',
                            customer_order_id: document.querySelector('#customer_order_id')?.value || '',
                            gudang_id: document.querySelector('#gudang_id')?.value || '',
                            catatan: document.querySelector('textarea[name="catatan"]')?.value || '',
                            selected_category_ids: Array.from(
                                document.querySelectorAll('.chip-wrap .chip.is-selected')
                            ).map(chip => chip.dataset.categoryId),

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
                                category_id: parentRow.dataset.categoryId || '',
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

                    if (formData.customer_id) {
                        $('#customer_id').val(formData.customer_id).trigger('change');
                    }

                    if (formData.gudang_id) {
                        $('#gudang_id').val(formData.gudang_id).trigger('change');
                    }

                    if (formData.catatan) {
                        document.querySelector('textarea[name="catatan"]').value = formData.catatan;
                    }

                    // Restore items setelah delay untuk memastikan customer sudah ter-load
                    setTimeout(() => {
                        if (formData.customer_order_id) {
                            // Load katalog order, lalu pulihkan hanya barang yang sebelumnya sudah discan.
                            const once = (ev) => {
                                try {
                                    document.removeEventListener('co:prefilled', once);
                                } catch (e) {}
                                if (formData.items && formData.items.length > 0) {
                                    restoreItems(formData.items);
                                }
                                if (typeof window._restoreCategoryChipSelections === 'function') {
                                    window._restoreCategoryChipSelections(
                                        Array.isArray(formData.selected_category_ids) ?
                                        formData.selected_category_ids :
                                        null
                                    );
                                }
                                saveFormToStorage();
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
                            satuan: item.satuan,
                            kategori_barang_id: item.category_id || null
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
                    $('#customer_id, #gudang_id, #customer_order_id').on('change', function() {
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
                        const chip = e.target.closest('.chip-wrap .chip');
                        if (chip) {
                            setTimeout(saveFormToStorage, 100);
                        }

                        const target = e.target.closest('button');
                        if (!target) return;

                        // Tombol yang trigger save
                        if (target.matches(
                                '.btn-add-parent, .btn-add-child, .btn-remove-parent, .btn-remove-child, .btn-toggle-child'
                            )) {
                            setTimeout(saveFormToStorage, 100);
                        }
                    });

                    // 9. SAVE saat chip dipilih melalui keyboard
                    document.addEventListener('keydown', function(e) {
                        if ((e.key === 'Enter' || e.key === ' ') && e.target.closest('.chip-wrap .chip')) {
                            setTimeout(saveFormToStorage, 100);
                        }
                    });

                    // 10. SAVE saat modal barang ditutup (kemungkinan ada item baru)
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
                        if (form && !form.reportValidity()) {
                            setSubmitting(false);
                            return;
                        }

                        const printTab = window.open('', '_blank');
                        if (!printTab) {
                            showAjaxError('Popup diblokir. Izinkan popup untuk membuka halaman cetak label koli.');
                            setSubmitting(false);
                            return;
                        }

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
                                printTab.close();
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
                                const printUrl = data.print_url || data.label_url;
                                const indexUrl = data.index_url || data.redirect || '{{ route('pengeluaran_barangs.index') }}';

                                if (!printUrl) {
                                    printTab.close();
                                    showAjaxError('URL cetak label koli tidak ditemukan.');
                                    setSubmitting(false);
                                    return;
                                }

                                printTab.location.href = printUrl;
                                window.location.href = indexUrl;
                                return;
                            }

                            // If 200 OK but no success flag, treat as error
                            printTab.close();
                            showAjaxError('Respons server tidak valid. Coba lagi.');
                            setSubmitting(false);
                        } catch (err) {
                            printTab.close();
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
                document.querySelector('a[href*="pengeluaran_barangs.index"]')?.addEventListener('click', function(e) {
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


        <script>
            // Format angka ke Rupiah (Rp 1.234.567,89)
            function toRupiah(str, withPrefix = true) {
                // izinkan angka & koma desimal
                const cleaned = (str || '').replace(/[^\d,]/g, '');
                if (!cleaned) return '';

                const parts = cleaned.split(',');
                let intPart = parts[0];
                const decPart = parts[1] !== undefined ? ',' + parts[1].slice(0, 2) : '';

                const sisa = intPart.length % 3;
                let rupiah = intPart.substr(0, sisa);
                const ribuan = intPart.substr(sisa).match(/\d{3}/g);
                if (ribuan) {
                    rupiah += (sisa ? '.' : '') + ribuan.join('.');
                }
                rupiah += decPart;

                return withPrefix ? 'Rp ' + rupiah : rupiah;
            }

            // Hilangkan format ke angka desimal (untuk submit)
            function fromRupiah(str) {
                if (!str) return '';
                // ubah "1.234,56" -> "1234.56"
                return str.replace(/[^\d,]/g, '').replace(/\./g, '').replace(',', '.');
            }

            $(document).on('input', '.rupiah', function() {
                const caret = this.selectionStart;
                const before = this.value;
                this.value = toRupiah(this.value, true);

                // Usaha sederhana menjaga posisi kursor
                const diff = this.value.length - before.length;
                this.setSelectionRange(Math.max(0, caret + diff), Math.max(0, caret + diff));
            });

            // Opsional: rapikan saat blur (hapus koma menggantung)
            $(document).on('blur', '.rupiah', function() {
                const val = this.value;
                if (!val) return;
                // jika berakhir dengan koma, buang koma
                this.value = val.replace(/,$/, '');
            });

            // Saat submit form, kirim nilai numerik tanpa format
            $(document).on('submit', 'form', function() {
                $(this).find('.rupiah').each(function() {
                    const raw = fromRupiah(this.value);
                    this.value = raw;
                });
            });
        </script>
    @endpush
@endsection
