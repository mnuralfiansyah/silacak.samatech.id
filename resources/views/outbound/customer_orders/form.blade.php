@php
    $isEdit = $isEdit ?? isset($co);
    $initialItems = old('items', $isEdit ? ($prefillItems ?? []) : []);
    $jumlahPria = (int) old('jumlah_pria', $isEdit ? ($co->jumlah_pria ?? 0) : 0);
    $jumlahWanita = (int) old('jumlah_wanita', $isEdit ? ($co->jumlah_wanita ?? 0) : 0);
    $jumlahSiswa = $jumlahPria + $jumlahWanita;
@endphp

@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Order Sekolah' : 'Tambah Order Sekolah')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-file-invoice text-primary"></i>
                            {{ $isEdit ? 'Ubah' : 'Tambah' }} Order Sekolah</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('customer_orders.index') }}">Order Sekolah</a>
                            </li>
                            <li class="breadcrumb-item active">{{ $isEdit ? 'Ubah' : 'Tambah' }}</li>
                        </ol>
                    </div>
                </div>
                @if (session('error'))
                    <div class="alert alert-danger my-2">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger my-2"><strong>Validasi gagal.</strong>
                        <ul class="mb-0 pl-3">
                            @foreach ($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <form
                    action="{{ $isEdit ? route('customer_orders.update', $co->id) : route('customer_orders.store') }}"
                    method="POST" id="co-form">@csrf
                    @if ($isEdit)
                        @method('PUT')
                    @endif
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="card card-primary card-outline">
                                <div class="card-header"><strong>Informasi Order</strong></div>
                                <div class="card-body">
                                    <div class="form-group"><label>Nomor (opsional)</label><input type="text"
                                            name="nomor" class="form-control" placeholder="Otomatis jika dikosongkan"
                                            value="{{ old('nomor', $isEdit ? $co->nomor : null) }}"></div>
                                    @php
                                        $tglOld = old(
                                            'tanggal',
                                            $isEdit ? optional($co->tanggal)->toDateString() : now()->toDateString(),
                                        );
                                        $tglDisp = $tglOld ? \Carbon\Carbon::parse($tglOld)->format('d-m-Y') : '';
                                        $dueOld = old(
                                            'tanggal_deadline',
                                            $isEdit ? optional($co->tanggal_deadline)->toDateString() : null,
                                        );
                                        $dueDisp = $dueOld ? \Carbon\Carbon::parse($dueOld)->format('d-m-Y') : '';
                                    @endphp
                                    <div class="form-group"><label>Tanggal <span class="text-danger">*</span></label><input
                                            type="hidden" name="tanggal" id="tanggal-hidden"
                                            value="{{ $tglOld }}"><input type="text" id="tanggal-display"
                                            class="form-control datepicker" value="{{ $tglDisp }}" autocomplete="off"
                                            required></div>
                                    <div class="form-group"><label>Deadline</label><input type="hidden"
                                            name="tanggal_deadline" id="deadline-hidden" value="{{ $dueOld }}"><input
                                            type="text" id="deadline-display" class="form-control datepicker"
                                            value="{{ $dueDisp }}" autocomplete="off" placeholder="dd-mm-yyyy"></div>
                                    <div class="form-group"><label>Sekolah <span
                                                class="text-danger">*</span></label><select name="customer_id"
                                            id="customer_id" class="form-control" required
                                            data-placeholder="-- Pilih Sekolah --" style="width: 100%">
                                            <option value=""></option>
                                            @foreach ($customers as $c)
                                                <option value="{{ $c->id }}"
                                                    {{ (string) old('customer_id', $isEdit ? $co->customer_id : null) === (string) $c->id ? 'selected' : '' }}>{{ $c->nama_customer }}
                                                </option>
                                            @endforeach
                                        </select></div>
                                    <div class="row">
                                        <div class="col-sm-6">
                                            <div class="form-group"><label>Jumlah Pria</label><input type="number"
                                                    name="jumlah_pria" id="jumlah-pria" class="form-control"
                                                    value="{{ $jumlahPria }}" min="0" step="1"></div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="form-group"><label>Jumlah Wanita</label><input type="number"
                                                    name="jumlah_wanita" id="jumlah-wanita" class="form-control"
                                                    value="{{ $jumlahWanita }}" min="0" step="1"></div>
                                        </div>
                                    </div>
                                    <div class="form-group"><label>Jumlah Siswa</label><input type="number"
                                            name="jumlah_siswa" id="jumlah-siswa" class="form-control"
                                            value="{{ $jumlahSiswa }}" min="0" step="1" readonly></div>
                                    <div class="form-group mb-0"><label>Catatan</label>
                                        <textarea name="catatan" rows="3" class="form-control" placeholder="(opsional)">{{ old('catatan', $isEdit ? $co->catatan : null) }}</textarea>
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
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped mb-0" id="items-table">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th style="width:40px;"></th>
                                                    <th>Barang / Varian</th>
                                                    <th style="width:110px;">Satuan</th>
                                                    <th style="width:130px;" class="text-right">Qty</th>
                                                    <th style="width:80px;" class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody id="items-body"></tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="3" class="text-right">Total Qty</th>
                                                    <th class="text-right" id="total-qty">0</th>
                                                    <th></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer text-right"><a href="{{ route('customer_orders.index') }}"
                                        class="btn btn-secondary mr-2"><i class="fas fa-arrow-left"></i> Kembali</a><button
                                        type="submit" class="btn btn-primary"><i class="fas fa-save"></i>
                                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}</button></div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <div class="modal fade" id="barangModal" tabindex="-1" role="dialog" aria-hidden="true"
        data-url="{{ route('ajax.barangs.modal') }}">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-box-open"></i> Tambah Barang</h5><button type="button"
                        class="close" data-dismiss="modal" aria-label="Tutup"><span
                            aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="mr-3"><label class="mb-0 small">Baris Per Halaman</label><select
                                id="modal-per-page" class="form-control form-control-sm select2-modal"
                                style="width: 100%">
                                <option>10</option>
                                <option>25</option>
                                <option>50</option>
                            </select></div><button type="button" class="btn btn-sm btn-primary mr-2" id="btn-filter"><i
                                class="fas fa-filter"></i> Filter</button>
                        <div class="input-group input-group-sm" style="max-width:320px;"><input type="text"
                                id="modal-search" class="form-control" placeholder="Pencarian">
                            <div class="input-group-append"><button class="btn btn-primary" id="btn-search"><i
                                        class="fas fa-search"></i></button></div>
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
                            <tbody id="modal-tbody"></tbody>
                        </table>
                        <div id="modal-empty" class="text-center text-muted py-4 d-none"><i
                                class="fas fa-inbox fa-2x mb-2 d-block"></i>Data masih kosong</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap mt-2" id="modal-pagination-wrap">
                        <small class="text-muted mb-2 mb-md-0" id="modal-pagination-info"></small>
                        <nav aria-label="Pagination barang">
                            <ul class="pagination pagination-sm mb-0" id="modal-pagination"></ul>
                        </nav>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary"
                        data-dismiss="modal">Tutup</button></div>
            </div>
        </div>
    </div>

    <template id="tpl-parent-row">
        <tr class="item-row parent" data-item-index="__IDX__" data-barang-id="__BARANG_ID__"
            data-has-variants="__HAS_VARIANTS__">
            <td class="text-center align-middle"><button type="button" class="btn btn-xs btn-light btn-toggle-child"><i
                        class="fas fa-angle-down"></i></button></td>
            <td class="align-middle"><strong class="title">__BARANG_NAMA__</strong>
                <div class="text-muted small">Kode: <span class="kode">__KODE__</span></div><input type="hidden"
                    name="items[__IDX__][barang_id]" value="__BARANG_ID__"><input type="hidden"
                    name="items[__IDX__][barang_varian_id]" value=""><input type="hidden"
                    name="items[__IDX__][satuan]" value="__SATUAN__"><input type="hidden" class="child-count"
                    value="0"><input type="hidden" name="items[__IDX__][__meta][barang_nama]"
                    value="__BARANG_NAMA__"><input type="hidden" name="items[__IDX__][__meta][kode]"
                    value="__KODE__"><input type="hidden" name="items[__IDX__][__meta][barcode]"
                    value="__BARCODE__"><input type="hidden" name="items[__IDX__][__meta][satuan]"
                    value="__SATUAN__"><input type="hidden" name="items[__IDX__][__meta][has_variants]"
                    value="__HAS_VARIANTS__">
            </td>
            <td class="align-middle satuan">__SATUAN__</td>
            <td class="align-middle text-right"><input type="number" class="form-control form-control-sm text-right qty"
                    name="items[__IDX__][qty]" value="1" min="0" step="1"></td>
            <td class="text-center align-middle">
                <div class="btn-group btn-group-sm"><button type="button" class="btn btn-danger btn-remove-parent"><i
                            class="fas fa-trash"></i></button></div>
            </td>
        </tr>
    </template>

    <template id="tpl-child-row">
        <tr class="item-row child" data-parent-index="__PARENT_IDX__" data-barang-id="__BARANG_ID__"
            data-varian-id="__VARIAN_ID__">
            <td class="text-center align-middle"><i class="fas fa-level-up-alt fa-rotate-90 text-secondary"></i></td>
            <td class="align-middle"><span class="text-muted small d-block">Kode Barcode</span><strong
                    class="title barcode">__BARCODE__</strong>
                <div class="small">__VARIAN_LABEL__</div><input type="hidden"
                    name="items[__PARENT_IDX__][varian][__CH_IDX__][barang_id]" value="__BARANG_ID__"><input
                    type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][barang_varian_id]"
                    value="__VARIAN_ID__"><input type="hidden" name="items[__PARENT_IDX__][varian][__CH_IDX__][satuan]"
                    value="__SATUAN__"><input type="hidden"
                    name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][barcode]" value="__BARCODE__"><input
                    type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][label]"
                    value="__VARIAN_LABEL__">
            </td>
            <td class="align-middle satuan">__SATUAN__</td>
            <td class="align-middle text-right"><input type="number"
                    class="form-control form-control-sm text-right qty-child"
                    name="items[__PARENT_IDX__][varian][__CH_IDX__][qty]" value="1" min="0" step="1">
            </td>
            <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-danger btn-remove-child"><i
                        class="fas fa-trash"></i></button></td>
        </tr>
    </template>
@endsection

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
            background: #e9ecef;
            cursor: not-allowed
        }

        .modal-variant-row {
            background: #f8f9fa
        }

        .modal-variant-header {
            background: #e9ecef
        }
    </style>
@endpush

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/js/bootstrap-datepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/locales/bootstrap-datepicker.id.min.js">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function() {
            const el = q => document.querySelector(q),
                els = q => Array.from(document.querySelectorAll(q));
            const fmtInt = n => parseInt(n || 0, 10);
            const initialItems = @json($initialItems);
            const barcodeIndex = new Map();
            const pendingBarcodeLookups = new Map();
            const parentRows = new Map();
            const childRows = new Map();
            let isHydrating = false;
            let idx = 0;
            let modalPage = 1;
            const modal = $('#barangModal');

            function normalizeBarcode(value) {
                return String(value || '').trim().toUpperCase();
            }

            function setBarcodeIndex(barcode, payload) {
                const key = normalizeBarcode(barcode);
                if (key && key !== '-') barcodeIndex.set(key, payload);
            }

            function cacheLookupPayload(payload) {
                if (!payload || !payload.type || !payload.barang) return;

                const barang = payload.barang;
                const hasVariants = payload.type === 'varian' || !!payload.has_variants;
                const parentPayload = {
                    type: 'barang',
                    barang,
                    has_variants: hasVariants
                };

                setBarcodeIndex(barang.barcode_barang, parentPayload);
                setBarcodeIndex(barang.kode_barang, parentPayload);

                if (payload.type === 'varian' && payload.varian) {
                    setBarcodeIndex(payload.varian.barcode_varian, payload);
                }
            }

            function indexLocalBarang(rawBarang) {
                if (!rawBarang || !rawBarang.id) return;

                const barang = {
                    id: rawBarang.id,
                    kode_barang: rawBarang.kode_barang || '',
                    barcode_barang: rawBarang.barcode_barang || '',
                    nama_barang: rawBarang.nama_barang || '-',
                    satuan: rawBarang.satuan || '-',
                    harga_beli: rawBarang.harga_beli || 0
                };
                const variants = Array.isArray(rawBarang.varians) ? rawBarang.varians : [];

                cacheLookupPayload({
                    type: 'barang',
                    barang,
                    has_variants: variants.length > 0
                });

                variants.forEach(rawVariant => {
                    cacheLookupPayload({
                        type: 'varian',
                        barang,
                        varian: {
                            id: rawVariant.id,
                            barcode_varian: rawVariant.barcode_varian || '',
                            label: rawVariant.label || rawVariant.nama_varian || '-'
                        }
                    });
                });
            }

            function lookupBarcodeLocally(barcode) {
                return barcodeIndex.get(normalizeBarcode(barcode)) || null;
            }

            function recalcJumlahSiswa() {
                const pria = el('#jumlah-pria');
                const wanita = el('#jumlah-wanita');
                const siswa = el('#jumlah-siswa');
                if (!pria || !wanita || !siswa) return;
                siswa.value = Math.max(fmtInt(pria.value), 0) + Math.max(fmtInt(wanita.value), 0);
            }

            ['#jumlah-pria', '#jumlah-wanita'].forEach(selector => {
                const input = el(selector);
                if (input) input.addEventListener('input', recalcJumlahSiswa);
            });
            recalcJumlahSiswa();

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
            $('#deadline-display').datepicker({
                language: 'id',
                autoclose: true,
                todayHighlight: true,
                clearBtn: true,
                format: 'dd-mm-yyyy',
                orientation: 'bottom auto'
            }).on('changeDate', function() {
                const v = $(this).val();
                $('#deadline-hidden').val(v ? dmY_to_Ymd(v) : '');
            });
            $(document).ready(function() {
                $('#customer_id').select2({
                    theme: 'bootstrap4',
                    placeholder: '-- Pilih Sekolah --',
                    allowClear: true
                });
                $('#modal-per-page').select2({
                    theme: 'bootstrap4',
                    dropdownParent: $('#barangModal'),
                    minimumResultsForSearch: -1
                });
            });

            function findParentRow(barangId) {
                const key = String(barangId);
                const row = parentRows.get(key);
                if (row && row.isConnected) return row;
                parentRows.delete(key);
                return null;
            }

            function findChildRow(barangId, varianId) {
                const key = `${barangId}:${varianId}`;
                const row = childRows.get(key);
                if (row && row.isConnected) return row;
                childRows.delete(key);
                return null;
            }

            function isParentSelected(barangId) {
                return !!findParentRow(barangId);
            }

            function isVariantSelected(barangId, varianId) {
                return !!findChildRow(barangId, varianId);
            }
            el('#btn-open-modal').addEventListener('click', () => {
                loadModalParents(1);
                modal.modal('show');
            });
            el('#btn-search').addEventListener('click', e => {
                e.preventDefault();
                loadModalParents(1);
            });
            el('#modal-per-page').addEventListener('change', () => {
                loadModalParents(1);
            });
            el('#btn-filter').addEventListener('click', () => {
                loadModalParents(1);
            });
            el('#modal-search').addEventListener('keyup', function(e) {
                if (e.key === 'Enter') loadModalParents(1);
            });
            async function loadModalParents(page = 1) {
                const url = document.getElementById('barangModal').dataset.url;
                const q = el('#modal-search').value || '';
                const per_page = el('#modal-per-page').value || 10;
                const requestedPage = Math.max(parseInt(page || 1, 10), 1);
                try {
                    const res = await fetch(`${url}?q=${encodeURIComponent(q)}&per_page=${per_page}&page=${requestedPage}`, {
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
                    rows.forEach(indexLocalBarang);
                    const meta = {
                        current_page: parseInt(payload.current_page || requestedPage, 10),
                        per_page: parseInt(payload.per_page || per_page, 10),
                        total: parseInt(payload.total || rows.length, 10)
                    };
                    meta.last_page = Math.max(Math.ceil(meta.total / Math.max(meta.per_page, 1)), 1);
                    modalPage = meta.current_page;
                    renderModalParents(rows, meta);
                    renderModalPagination(meta);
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

            function renderModalParents(rows, meta) {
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
                        `<td>${((meta.current_page - 1) * meta.per_page) + i + 1}</td><td>${row.kode_barang||'-'}</td><td>${row.nama_barang||'-'}</td><td>${row.satuan||'-'}</td><td class="text-center"><div class="btn-group btn-group-sm">${btnAddParent}${btnVariants}</div></td>`;
                    tbody.appendChild(tr);
                });
                tbody.querySelectorAll('.btn-add-parent:not([disabled])').forEach(btn => {
                    btn.addEventListener('click', e => {
                        const barang = JSON.parse(e.currentTarget.closest('tr').dataset.barang);
                        addOrCreateParent(barang, false, true);
                        disableBtn(e.currentTarget);
                    });
                });
                tbody.querySelectorAll('.btn-variants').forEach(btn => {
                    btn.addEventListener('click', async e => {
                        const parentTr = e.currentTarget.closest('tr');
                        const barang = JSON.parse(parentTr.dataset.barang);
                        let varians = (barang.varians && Array.isArray(barang.varians)) ? barang
                            .varians : null;
                        if (!varians) {
                            try {
                                const resp = await fetch(
                                    `/inbound/ajax/barangs/${barang.id}/varians`, {
                                        headers: {
                                            'Accept': 'application/json'
                                        }
                                    });
                                if (!resp.ok) throw new Error('Gagal memuat varian.');
                                varians = await resp.json();
                                if (!Array.isArray(varians)) varians = [];
                                indexLocalBarang({
                                    ...barang,
                                    varians
                                });
                            } catch (err) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Gagal',
                                    text: err.message || 'Gagal memuat varian.'
                                });
                                varians = [];
                            }
                        }
                        toggleRenderVariantsUnder(parentTr, barang, varians || []);
                    });
                });
            }

            function renderModalPagination(meta) {
                const pagination = el('#modal-pagination');
                const info = el('#modal-pagination-info');
                if (!pagination || !info) return;

                const total = parseInt(meta.total || 0, 10);
                const perPage = Math.max(parseInt(meta.per_page || 10, 10), 1);
                const current = Math.max(parseInt(meta.current_page || 1, 10), 1);
                const last = Math.max(parseInt(meta.last_page || Math.ceil(total / perPage) || 1, 10), 1);

                pagination.innerHTML = '';
                if (total === 0) {
                    info.textContent = 'Tidak ada data barang';
                    return;
                }

                const from = ((current - 1) * perPage) + 1;
                const to = Math.min(current * perPage, total);
                info.textContent = `Menampilkan ${from}-${to} dari ${total} data`;

                const addItem = (label, page, disabled = false, active = false) => {
                    const li = document.createElement('li');
                    li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'page-link';
                    button.innerHTML = label;
                    if (!disabled && !active && page) {
                        button.dataset.page = page;
                    }
                    li.appendChild(button);
                    pagination.appendChild(li);
                };

                addItem('&laquo;', current - 1, current <= 1);

                const pages = new Set([1, last]);
                for (let page = current - 2; page <= current + 2; page++) {
                    if (page >= 1 && page <= last) pages.add(page);
                }

                let previous = 0;
                Array.from(pages).sort((a, b) => a - b).forEach(page => {
                    if (previous && page - previous > 1) {
                        addItem('...', null, true);
                    }
                    addItem(String(page), page, false, page === current);
                    previous = page;
                });

                addItem('&raquo;', current + 1, current >= last);

                pagination.querySelectorAll('[data-page]').forEach(btn => {
                    btn.addEventListener('click', e => {
                        e.preventDefault();
                        const targetPage = parseInt(e.currentTarget.dataset.page, 10);
                        if (targetPage && targetPage !== modalPage) {
                            loadModalParents(targetPage);
                        }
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
                            const v = JSON.parse(btn.dataset.var.replace(/&apos;/g, "'"));
                            addOrIncrementChild(b, v);
                            disableBtn(btn);
                        });
                    }
                });
            }

            function addOrCreateParent(barang, hasVar, increment) {
                const existing = findParentRow(barang.id);
                if (existing) {
                    if (!hasVar && increment) {
                        const qty = existing.querySelector('.qty');
                        qty.value = fmtInt(qty.value) + 1;
                    }
                    if (!isHydrating) {
                        syncParentQty(existing);
                        recalcTotal();
                    }
                    return existing;
                }
                const tpl = document.getElementById('tpl-parent-row').innerHTML.replaceAll('__IDX__', idx).replaceAll(
                        '__BARANG_ID__', barang.id).replaceAll('__BARANG_NAMA__', (barang.nama_barang || '-'))
                    .replaceAll('__KODE__', (barang.kode_barang || '-')).replaceAll('__BARCODE__',
                        (barang.barcode_barang || '')).replaceAll('__SATUAN__', (barang.satuan || '-')).replaceAll(
                        '__HAS_VARIANTS__', hasVar ? '1' : '0');
                const wrap = document.createElement('tbody');
                wrap.innerHTML = tpl;
                const row = wrap.firstElementChild;
                el('#items-body').appendChild(row);
                parentRows.set(String(barang.id), row);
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
                if (!isHydrating) {
                    syncParentQty(row);
                    recalcTotal();
                }
                return row;
            }

            function ensureParentFor(barang) {
                let p = findParentRow(barang.id);
                if (!p) {
                    p = addOrCreateParent(barang, true, false);
                }
                return p;
            }

            function addOrIncrementChild(barang, varian) {
                const dup = findChildRow(barang.id, varian.id);
                if (dup) {
                    const q = dup.querySelector('.qty-child');
                    q.value = fmtInt(q.value) + 1;
                    const parent = findParentRow(barang.id);
                    if (!isHydrating) {
                        syncParentQty(parent);
                        recalcTotal();
                    }
                    return;
                }
                const parent = ensureParentFor(barang);
                const parentIdx = parent.dataset.itemIndex;
                const chCountEl = parent.querySelector('.child-count');
                const chIdx = fmtInt(chCountEl.value);
                const tpl = document.getElementById('tpl-child-row').innerHTML.replaceAll('__PARENT_IDX__', parentIdx)
                    .replaceAll('__CH_IDX__', chIdx).replaceAll('__BARANG_ID__', barang.id).replaceAll('__VARIAN_ID__',
                        varian.id).replaceAll('__BARCODE__', (varian.barcode_varian || '-')).replaceAll(
                        '__VARIAN_LABEL__', (varian.label || '-')).replaceAll('__SATUAN__', (barang.satuan || '-'));
                const wrap = document.createElement('tbody');
                wrap.innerHTML = tpl;
                const child = wrap.firstElementChild;
                let insertAfter = parent;
                while (insertAfter.nextElementSibling && insertAfter.nextElementSibling.classList.contains('child') &&
                    insertAfter.nextElementSibling.dataset.parentIndex === parentIdx) {
                    insertAfter = insertAfter.nextElementSibling;
                }
                insertAfter.insertAdjacentElement('afterend', child);
                childRows.set(`${barang.id}:${varian.id}`, child);
                chCountEl.value = chIdx + 1;
                bindChildEvents(child);
                if (!isHydrating) {
                    syncParentQty(parent);
                    recalcTotal();
                }
            }

            function syncParentQty(parentRow) {
                if (!parentRow) return;
                const hasVar = parentRow.dataset.hasVariants === '1';
                const qtyInput = parentRow.querySelector('.qty');
                if (!qtyInput) return;
                if (hasVar) {
                    const parentIdx = parentRow.dataset.itemIndex;
                    let sum = 0;
                    els(`#items-body tr.child[data-parent-index="${parentIdx}"] .qty-child`).forEach(inp => sum +=
                        fmtInt(inp.value));
                    qtyInput.value = sum;
                    qtyInput.readOnly = true;
                } else {
                    qtyInput.readOnly = false;
                }
            }

            function bindRowEvents(row) {
                const qty = row.querySelector('.qty');
                if (qty) {
                    qty.addEventListener('input', () => {
                        if (row.dataset.hasVariants === '1') {
                            syncParentQty(row);
                        }
                        recalcTotal();
                    });
                }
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
                        els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(c => {
                            childRows.delete(`${c.dataset.barangId}:${c.dataset.varianId}`);
                            c.remove();
                        });
                        parentRows.delete(String(row.dataset.barangId));
                        row.remove();
                        recalcTotal();
                    });
                }
            }

            function bindChildEvents(childRow) {
                const qty = childRow.querySelector('.qty-child');
                if (qty) {
                    qty.addEventListener('input', () => {
                        const parent = findParentRow(childRow.dataset.barangId);
                        syncParentQty(parent);
                        recalcTotal();
                    });
                }
                const btnRemove = childRow.querySelector('.btn-remove-child');
                if (btnRemove) {
                    btnRemove.addEventListener('click', () => {
                        const parentIdx = childRow.dataset.parentIndex;
                        childRows.delete(`${childRow.dataset.barangId}:${childRow.dataset.varianId}`);
                        childRow.remove();
                        const parent = findParentRow(childRow.dataset.barangId);
                        if (parent) {
                            let sum = 0;
                            els(`#items-body tr.child[data-parent-index="${parentIdx}"] .qty-child`).forEach(
                                inp => sum += fmtInt(inp.value));
                            const q = parent.querySelector('.qty');
                            if (q) {
                                q.value = sum;
                            }
                        }
                        recalcTotal();
                    });
                }
            }

            function applyScannedBarcode(data) {
                if (data.type === 'varian' && data.barang && data.varian) {
                    addOrIncrementChild(data.barang, data.varian);
                    return;
                }

                if (data.type === 'barang' && data.barang) {
                    if (data.has_variants) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Wajib Scan Varian',
                            text: 'Barang ini memiliki varian. Silakan scan barcode VARIAN.'
                        });
                    } else {
                        addOrCreateParent(data.barang, false, true);
                    }
                    return;
                }

                Swal.fire({
                    icon: 'warning',
                    title: 'Tidak Dikenali',
                    text: 'Barcode tidak dikenali.'
                });
            }

            async function lookupBarcodeFromServer(code) {
                const key = normalizeBarcode(code);
                if (pendingBarcodeLookups.has(key)) {
                    return pendingBarcodeLookups.get(key);
                }

                const request = fetch(
                    `{{ route('ajax.barangs.lookup') }}?barcode=${encodeURIComponent(code)}`, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                ).then(async res => {
                    if (res.status === 404) return null;
                    if (!res.ok) throw new Error('Lookup gagal');

                    const data = await res.json();
                    cacheLookupPayload(data);
                    return data;
                }).finally(() => {
                    pendingBarcodeLookups.delete(key);
                });

                pendingBarcodeLookups.set(key, request);
                return request;
            }

            function rowInputValue(row, selector, fallback = '') {
                const input = row.querySelector(selector);
                return input ? input.value : fallback;
            }

            function buildItemsPayload() {
                return els('#items-body tr.parent').map(parent => {
                    const parentIdx = parent.dataset.itemIndex;
                    const item = {
                        barang_id: rowInputValue(parent, 'input[name$="[barang_id]"]'),
                        barang_varian_id: null,
                        satuan: rowInputValue(parent, 'input[name$="[satuan]"]'),
                        qty: fmtInt(parent.querySelector('.qty')?.value),
                        __meta: {
                            barang_nama: rowInputValue(parent, 'input[name$="[__meta][barang_nama]"]'),
                            kode: rowInputValue(parent, 'input[name$="[__meta][kode]"]'),
                            barcode: rowInputValue(parent, 'input[name$="[__meta][barcode]"]'),
                            satuan: rowInputValue(parent, 'input[name$="[__meta][satuan]"]'),
                            has_variants: parent.dataset.hasVariants === '1' ? 1 : 0
                        }
                    };
                    const harga = parent.querySelector('input[name$="[harga]"]');
                    if (harga) item.harga = fmtInt(harga.value);

                    const variants = els(`#items-body tr.child[data-parent-index="${parentIdx}"]`);
                    if (variants.length > 0) {
                        item.varian = [];
                        item.__meta_var = [];
                        variants.forEach(child => {
                            const childItem = {
                                barang_id: rowInputValue(child, 'input[name$="[barang_id]"]'),
                                barang_varian_id: rowInputValue(child,
                                    'input[name$="[barang_varian_id]"]'),
                                satuan: rowInputValue(child, 'input[name$="[satuan]"]'),
                                qty: fmtInt(child.querySelector('.qty-child')?.value)
                            };
                            const childHarga = child.querySelector('input[name$="[harga]"]');
                            if (childHarga) childItem.harga = fmtInt(childHarga.value);
                            item.varian.push(childItem);
                            item.__meta_var.push({
                                barcode: rowInputValue(child,
                                    'input[name*="[__meta_var]"][name$="[barcode]"]',
                                    child.querySelector('.barcode')?.textContent || ''),
                                label: rowInputValue(child,
                                    'input[name*="[__meta_var]"][name$="[label]"]')
                            });
                        });
                    }

                    return item;
                });
            }

            el('#co-form').addEventListener('submit', function() {
                let jsonInput = this.querySelector('input[name="items_json"]');
                if (!jsonInput) {
                    jsonInput = document.createElement('input');
                    jsonInput.type = 'hidden';
                    jsonInput.name = 'items_json';
                    this.appendChild(jsonInput);
                }
                jsonInput.value = JSON.stringify(buildItemsPayload());
                this.querySelectorAll('[name^="items["]').forEach(input => {
                    input.disabled = true;
                });
            });

            const scan = document.getElementById('scan-barcode');
            if (scan) {
                scan.addEventListener('keydown', async function(e) {
                    if (e.key !== 'Enter') return;
                    e.preventDefault();
                    const code = this.value.trim();
                    if (!code) return;
                    this.value = '';

                    const localData = lookupBarcodeLocally(code);
                    if (localData) {
                        applyScannedBarcode(localData);
                        this.focus();
                        return;
                    }

                    try {
                        const data = await lookupBarcodeFromServer(code);
                        if (!data) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Tidak Ditemukan',
                                text: 'Barcode tidak dikenali.'
                            });
                            return;
                        }
                        applyScannedBarcode(data);
                    } catch (err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: err.message || 'Gagal membaca barcode.'
                        });
                    } finally {
                        this.focus();
                    }
                });
            }

            function recalcTotal() {
                if (isHydrating) return;
                let total = 0;
                els('#items-body tr.parent').forEach(p => {
                    const q = p.querySelector('.qty');
                    total += fmtInt(q && q.value ? q.value : 0);
                });
                el('#total-qty').textContent = total;
            }

            function disableBtn(btn) {
                btn.classList.remove('btn-success');
                btn.classList.add('btn-secondary');
                btn.setAttribute('disabled', 'disabled');
                btn.textContent = 'Dipilih';
            }

            function hydrateInitialItems(items) {
                isHydrating = true;
                try {
                    Object.values(items || {}).forEach(item => {
                        const meta = item.__meta || {};
                        const barang = {
                            id: item.barang_id,
                            nama_barang: meta.barang_nama || '-',
                            kode_barang: meta.kode || '-',
                            barcode_barang: meta.barcode || '',
                            satuan: item.satuan || meta.satuan || '-'
                        };
                        const variants = Object.entries(item.varian || {}).filter(([, variant]) =>
                            variant && variant.barang_varian_id);
                        const hasVariants = variants.length > 0 || String(meta.has_variants || '0') === '1';

                        cacheLookupPayload({
                            type: 'barang',
                            barang,
                            has_variants: hasVariants
                        });

                        const parent = addOrCreateParent(barang, hasVariants, false);

                        if (variants.length > 0) {
                            variants.forEach(([variantIndex, variant]) => {
                                const variantMeta = (item.__meta_var || {})[variantIndex] || {};
                                const variantData = {
                                    id: variant.barang_varian_id,
                                    barcode_varian: variantMeta.barcode || '',
                                    label: variantMeta.label || '-'
                                };
                                cacheLookupPayload({
                                    type: 'varian',
                                    barang,
                                    varian: variantData
                                });
                                addOrIncrementChild(barang, variantData);
                                const child = findChildRow(item.barang_id, variant.barang_varian_id);
                                if (child) {
                                    child.querySelector('.qty-child').value = fmtInt(variant.qty);
                                }
                            });
                            syncParentQty(parent);
                        } else {
                            parent.querySelector('.qty').value = fmtInt(item.qty);
                        }
                    });
                } finally {
                    isHydrating = false;
                }
                recalcTotal();
            }

            hydrateInitialItems(initialItems);
        })();
    </script>
@endpush
