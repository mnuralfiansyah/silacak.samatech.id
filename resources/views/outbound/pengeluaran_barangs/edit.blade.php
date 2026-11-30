@extends('layouts.app')

@section('title', 'Ubah Pengeluaran Barang')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-dolly text-primary"></i> Ubah Pengeluaran</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('pengeluaran_barangs.index') }}">Pengeluaran
                                    Barang</a></li>
                            <li class="breadcrumb-item active">Ubah</li>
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
                <form action="{{ route('pengeluaran_barangs.update', $out->id) }}" method="POST" id="out-form"
                    enctype="multipart/form-data">@csrf @method('PUT')
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="card card-primary card-outline">
                                <div class="card-header"><strong>Informasi Pengeluaran</strong></div>
                                <div class="card-body">
                                    <div class="form-group"><label>Nomor (opsional)</label><input type="text"
                                            name="nomor" class="form-control" placeholder="Otomatis jika dikosongkan"
                                            value="{{ old('nomor', $out->nomor) }}"></div>

                                    <div class="form-group"><label>Grand Total</label><input type="text"
                                            name="grand_total" class="form-control rupiah" placeholder="" required
                                            value="{{ old('grand_total', ('Rp ' . number_format((int)($out->grand_total ?? 0), 0, ',', '.'))) }}"></div>

                                    <div class="form-group"><label>Jumlah Koli <span class="text-danger">*</span></label><input type="number"
                                            name="jumlah_koli" class="form-control" min="1" step="1"
                                            value="{{ old('jumlah_koli', (int)($out->jumlah_koli ?? 1)) }}" required></div>


                                    @php
                                        $tglOld = old('tanggal', optional($out->tanggal)->toDateString());
                                        $tglDisp = $tglOld ? \Carbon\Carbon::parse($tglOld)->format('d-m-Y') : '';
                                    @endphp
                                    <div class="form-group"><label>Tanggal <span class="text-danger">*</span></label><input
                                            type="hidden" name="tanggal" id="tanggal-hidden"
                                            value="{{ $tglOld }}"><input type="text" id="tanggal-display"
                                            class="form-control datepicker" value="{{ $tglDisp }}" autocomplete="off"
                                            required></div>
                                    <div class="form-group"><label>Sekolah <span
                                                class="text-danger">*</span></label><select name="customer_id"
                                            id="customer_id" class="form-control" required
                                            data-placeholder="-- Pilih Sekolah --">
                                            <option value=""></option>
                                            @foreach ($customers as $c)
                                                <option value="{{ $c->id }}"
                                                    {{ (string) old('customer_id', $out->customer_id) === (string) $c->id ? 'selected' : '' }}>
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
                                            data-placeholder="-- Pilih Sekolah Order --"
                                            data-url-list="{{ url('/outbound/ajax/customer-orders/by-customer') }}"
                                            data-url-items-base="{{ url('/outbound/ajax/customer-orders') }}">
                                            <option value=""></option>
                                            @if ($out->customerOrder)
                                                <option value="{{ $out->customerOrder->id }}" selected>
                                                    {{ $out->customerOrder->nomor }}
                                                    @if ($out->customerOrder->tanggal)
                                                        - {{ optional($out->customerOrder->tanggal)->format('d-m-Y') }}
                                                    @endif
                                                    - Qty: {{ (int)($out->customerOrder->jumlah_qty ?? 0) }}
                                                </option>
                                            @endif
                                        </select><small class="form-text text-muted">Daftar Sekolah Order akan muncul
                                            setelah memilih Sekolah.</small></div>
                                    <div class="form-group"><label>Gudang <span class="text-danger">*</span></label><select
                                            name="gudang_id" id="gudang_id" class="form-control"
                                            data-placeholder="-- Pilih Gudang --" required>
                                            <option value=""></option>
                                            @foreach ($gudangs as $g)
                                                <option value="{{ $g->id }}"
                                                    {{ (string) old('gudang_id', $out->gudang_id) === (string) $g->id ? 'selected' : '' }}>
                                                    {{ $g->nama_gudang }}</option>
                                            @endforeach
                                        </select></div>
                                    <div class="form-group mb-0"><label>Catatan</label>
                                        <textarea name="catatan" rows="3" class="form-control" placeholder="(opsional)">{{ old('catatan', $out->catatan) }}</textarea>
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

                            <!-- Lampiran Gambar (terupload) di bawah input gambar -->
                            <div class="card card-secondary card-outline mt-3">
                                <div class="card-header"><strong>Lampiran Gambar</strong></div>
                                <div class="card-body">
                                    @php $imgs = $out->images ?? collect(); @endphp
                                    @if ($imgs->count() === 0)
                                        <div class="text-muted">Belum ada lampiran.</div>
                                    @else
                                        <div class="row">
                                            @foreach ($imgs as $m)
                                                <div class="col-6 col-md-4 mb-2">
                                                    <div class="position-relative">
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm btn-remove-media"
                                                            data-id="{{ $m->id }}" title="Hapus"
                                                            style="position:absolute;top:6px;right:6px;z-index:2;line-height:1;padding:2px 8px;">&times;</button>
                                                        <a href="{{ asset('storage/' . $m->path) }}" target="_blank"
                                                            class="d-block border rounded overflow-hidden">
                                                            <img src="{{ asset('storage/' . $m->path) }}"
                                                                class="img-fluid d-block w-100"
                                                                style="height:120px;object-fit:cover;" alt="lampiran"
                                                                loading="lazy">
                                                        </a>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="card card-primary card-outline">
                                <div class="card-header d-flex justify-content-between align-items-center"><strong>Detail
                                        Barang</strong>
                                    <div class="d-flex align-items-center">
                                        <div class="input-group input-group-sm mr-2" style="width:260px;">
                                            <div class="input-group-prepend"><span class="input-group-text"><i
                                                        class="fas fa-barcode"></i></span></div><input type="text"
                                                id="scan-barcode" class="form-control"
                                                placeholder="Scan barcode di sini...">
                                        </div><button type="button" class="btn btn-success btn-sm"
                                            id="btn-open-modal"><i class="fas fa-plus"></i> Tambah Barang</button>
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
                                                    <th style="width:130px;" class="text-right th-order-qty d-none">Sisa
                                                        Qty Order</th>
                                                    <th style="width:130px;" class="text-right">Qty</th>
                                                    <th style="width:80px;" class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody id="items-body"></tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="3" class="text-right" id="tfoot-total-label">Total Qty</th>
                                                    <th class="text-right" id="total-qty">0</th>
                                                    <th></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer text-right"><a href="{{ route('pengeluaran_barangs.index') }}"
                                        class="btn btn-secondary mr-2"><i class="fas fa-arrow-left"></i> Kembali</a><button
                                        type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan
                                        Perubahan</button></div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </div>

@push('css')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker.min.css"
        rel="stylesheet" />
    <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2/css/select2.min.css">
    <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
@endpush

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/js/bootstrap-datepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/locales/bootstrap-datepicker.id.min.js">
    </script>
    <script src="{{ \URL::to('/') }}/plugins/select2/js/select2.full.min.js"></script>
    <script src="{{ \URL::to('/') }}/plugins/sweetalert2/sweetalert2.all.min.js"></script>
    <script>
        $(function() {
            // Init datepicker
            function dmY_to_Ymd(s) {
                if (!s) return '';
                const [d, m, y] = (s || '').split('-');
                return `${y}-${m?.padStart(2,'0')}-${d?.padStart(2,'0')}`;
            }
            $('#tanggal-display')
                .datepicker({
                    language: 'id',
                    autoclose: true,
                    todayHighlight: true,
                    format: 'dd-mm-yyyy',
                    orientation: 'bottom auto'
                })
                .on('changeDate', function() {
                    $('#tanggal-hidden').val(dmY_to_Ymd($(this).val()));
                });

            // Init Select2 (local assets)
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

            // Close select2 before opening modal/swal to avoid overlay issues
            $(document).on('show.bs.modal', '#barangModal', function() {
                try {
                    $('.select2-hidden-accessible').select2('close');
                } catch (e) {}
            });
            if (window.Swal && typeof Swal.fire === 'function') {
                const __orig = Swal.fire.bind(Swal);
                Swal.fire = function() {
                    try {
                        $('.select2-hidden-accessible').select2('close');
                    } catch (e) {}
                    return __orig.apply(null, arguments);
                };
            }
        });
    </script>
@endpush

@push('js')
    <script>
        (function() {
            // Preview + mark delete existing media in edit
            const input = document.getElementById('images-input');
            const preview = document.getElementById('images-preview');
            let selectedFiles = [];

            function setInputFiles(files) {
                const dt = new DataTransfer();
                files.forEach(f => dt.items.add(f));
                try {
                    input.files = dt.files;
                } catch (e) {}
            }

            function renderPreview() {
                if (!preview) return;
                preview.innerHTML = '';
                selectedFiles.forEach((file, idx) => {
                    const col = document.createElement('div');
                    col.className = 'col-6 col-md-4 mb-3';
                    const wrap = document.createElement('div');
                    wrap.className = 'border rounded overflow-hidden position-relative';
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn btn-danger btn-sm btn-remove-new';
                    btn.dataset.index = String(idx);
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
                    preview.appendChild(col);
                });
            }
            const compressImage = (file, maxDim = 1600, quality = 0.8) => new Promise((resolve) => {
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
            if (input && preview) {
                input.addEventListener('change', async function() {
                    const files = Array.from(this.files || []);
                    selectedFiles = [];
                    for (const f of files) {
                        if (!f || !f.type || !f.type.startsWith('image/')) continue;
                        selectedFiles.push(await compressImage(f));
                    }
                    setInputFiles(selectedFiles);
                    renderPreview();
                });
                document.addEventListener('click', function(e) {
                    const btn = e.target.closest('.btn-remove-new');
                    if (!btn) return;
                    const idx = parseInt(btn.dataset.index || '-1', 10);
                    if (idx >= 0) {
                        selectedFiles.splice(idx, 1);
                        setInputFiles(selectedFiles);
                        renderPreview();
                    }
                });
            }

            // remove existing uploaded media tiles
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.btn-remove-media');
                if (!btn) return;
                e.preventDefault();
                const id = btn.dataset.id;
                const form = document.getElementById('out-form');
                if (id && form) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'delete_media[]';
                    hidden.value = id;
                    form.appendChild(hidden);
                    const tile = btn.closest('.col-6, .col-md-4');
                    if (tile) tile.remove();
                }
            });
        })();
    </script>
@endpush

@push('js')
    <script>
        (function() {
            const el = q => document.querySelector(q),
                els = q => Array.from(document.querySelectorAll(q));
            const fmtInt = n => parseInt(n || 0, 10);
            let idx = 0;
            const modal = $('#barangModal');

            // === Konteks Sekolah Order (stempel customer_order_barang_id & kolom sisa qty) ===
            const coSelect = document.getElementById('customer_order_id');
            const orderItemsBase = coSelect ? (coSelect.dataset.urlItemsBase || '') : '';
            const excludePengeluaranId = '{{ $out->id }}';
            let activeOrderId = '';
            let activeOrderCatalog = Object.create(null);

            function getOrderItem(barangId) {
                return activeOrderCatalog[String(barangId)] || null;
            }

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

            function applyOrderMetadataToParent(parentRow) {
                if (!parentRow) return;
                const orderItem = getOrderItem(parentRow.dataset.barangId);
                const orderQty = (activeOrderId && orderItem) ? fmtInt(orderItem.remaining_qty || 0) : null;
                parentRow.dataset.orderQty = orderQty === null ? '' : String(orderQty);
                const cellWrap = parentRow.querySelector('td.order-qty');
                if (cellWrap) cellWrap.classList.toggle('d-none', !activeOrderId);
                const cell = parentRow.querySelector('.order-qty .order-qty-value');
                if (cell) cell.textContent = orderQty === null ? '-' : String(orderQty);
                const cob = parentRow.querySelector('.cob-id-parent');
                if (cob && activeOrderId) cob.value = (orderItem && orderItem.cob_id) ? orderItem.cob_id : '';
            }

            function applyOrderMetadataToChild(childRow) {
                if (!childRow) return;
                const orderItem = getOrderItem(childRow.dataset.barangId);
                const orderVariant = (orderItem && orderItem.variansById) ?
                    (orderItem.variansById[String(childRow.dataset.varianId)] || null) :
                    null;
                const orderQty = (activeOrderId && orderVariant) ? fmtInt(orderVariant.remaining_qty || 0) : null;
                childRow.dataset.orderQty = orderQty === null ? '' : String(orderQty);
                const cellWrap = childRow.querySelector('td.order-qty');
                if (cellWrap) cellWrap.classList.toggle('d-none', !activeOrderId);
                const cell = childRow.querySelector('.order-qty .order-qty-value');
                if (cell) cell.textContent = orderQty === null ? '-' : String(orderQty);
                const cob = childRow.querySelector('.cob-id-child');
                if (cob && activeOrderId) cob.value = (orderVariant && orderVariant.cob_id) ? orderVariant.cob_id : '';
            }

            function refreshAllOrderMetadata() {
                els('#items-body tr.parent').forEach(applyOrderMetadataToParent);
                els('#items-body tr.child').forEach(applyOrderMetadataToChild);
                toggleOrderQtyColumn(!!activeOrderId);
            }

            function setOrderContext(payload) {
                activeOrderId = String((payload && payload.co_id) || '');
                activeOrderCatalog = Object.create(null);
                ((payload && payload.items) || []).forEach(item => {
                    if (!item || !item.barang) return;
                    const variansById = Object.create(null);
                    (item.varians || []).forEach(variant => {
                        variansById[String(variant.barang_varian_id)] = variant;
                    });
                    activeOrderCatalog[String(item.barang.id)] = {
                        ...item,
                        variansById
                    };
                });
                refreshAllOrderMetadata();
            }

            function resetOrderContext(clearReferences) {
                activeOrderId = '';
                activeOrderCatalog = Object.create(null);
                if (clearReferences) {
                    els('#items-body input.cob-id-parent, #items-body input.cob-id-child')
                        .forEach(input => input.value = '');
                }
                refreshAllOrderMetadata();
            }

            async function loadOrderContext(coId) {
                if (!coId || !orderItemsBase) {
                    resetOrderContext(false);
                    return;
                }
                try {
                    const url =
                        orderItemsBase + '/' + coId + '/items?exclude_pengeluaran_id=' +
                        encodeURIComponent(excludePengeluaranId);
                    const res = await fetch(url, {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) throw new Error('Gagal memuat detail Sekolah Order.');
                    setOrderContext(await res.json());
                } catch (e) {
                    // Bila gagal memuat, biarkan referensi order yang sudah tersimpan apa adanya
                    console.warn(e);
                }
            }

            function nextChildIndex(parent) {
                const parentIdx = parent.dataset.itemIndex;
                let next = 0;
                els('#items-body tr.child[data-parent-index="' + parentIdx + '"]').forEach(row => {
                    const used = parseInt(row.dataset.childIndex || '-1', 10);
                    if (!isNaN(used) && used >= next) next = used + 1;
                });
                return next;
            }

            function flashRow(row) {
                if (!row) return;
                row.classList.add('table-warning-brief');
                setTimeout(() => row.classList.remove('table-warning-brief'), 650);
            }

            function addOrCreateParent(barang, hasVar, increment) {
                const existing = el(`#items-body tr.parent[data-barang-id="${barang.id}"]`);
                if (existing) {
                    if (!hasVar && increment) {
                        const qty = existing.querySelector('.qty');
                        qty.value = fmtInt(qty.value) + 1;
                    }
                    applyOrderMetadataToParent(existing);
                    syncParentQty(existing);
                    recalcTotal();
                    flashRow(existing);
                    return existing;
                }
                const tpl = document.getElementById('tpl-parent-row').innerHTML;
                const html = tpl
                    .replaceAll('__IDX__', String(idx))
                    .replaceAll('__BARANG_ID__', String(barang.id))
                    .replaceAll('__BARANG_NAMA__', barang.nama_barang || '-')
                    .replaceAll('__KODE__', barang.kode_barang || '-')
                    .replaceAll('__SATUAN__', barang.satuan || '-')
                    .replaceAll('__HAS_VARIANTS__', hasVar ? '1' : '0');
                const container = document.createElement('tbody');
                container.innerHTML = html.trim();
                const row = container.firstElementChild;
                row.dataset.itemIndex = String(idx);
                row.dataset.hasVariants = hasVar ? '1' : '0';
                const removeBtn = row.querySelector('.btn-remove-parent');
                removeBtn && removeBtn.addEventListener('click', () => {
                    const pi = row.dataset.itemIndex;
                    els(`#items-body tr.child[data-parent-index="${pi}"]`).forEach(ch => ch.remove());
                    row.remove();
                    recalcTotal();
                });
                const qty = row.querySelector('.qty');
                qty && qty.addEventListener('input', () => {
                    if (row.dataset.hasVariants === '1') {
                        syncParentQty(row);
                    }
                    recalcTotal();
                });
                el('#items-body').appendChild(row);
                idx++;
                applyOrderMetadataToParent(row);
                syncParentQty(row);
                recalcTotal();
                flashRow(row);
                return row;
            }

            function addOrIncrementChild(barang, varian) {
                // Pastikan parent ada, dan set ke mode varian
                let parent = el(`#items-body tr.parent[data-barang-id="${barang.id}"]`);
                if (!parent) {
                    parent = addOrCreateParent(barang, true, false);
                }
                parent.dataset.hasVariants = '1';
                const qtyParent = parent.querySelector('.qty');
                if (qtyParent) {
                    qtyParent.readOnly = true;
                    qtyParent.setAttribute('tabindex', '-1');
                    qtyParent.title = 'Qty ditentukan oleh total varian';
                }

                const parentIdx = parent.dataset.itemIndex;
                let child = el(`#items-body tr.child[data-parent-index="${parentIdx}"][data-varian-id="${varian.id}"]`);
                if (child) {
                    const q = child.querySelector('.qty-child');
                    q.value = fmtInt(q.value) + 1;
                    applyOrderMetadataToChild(child);
                    syncParentQty(parent);
                    recalcTotal();
                    flashRow(child);
                    return child;
                }

                const chIdx = nextChildIndex(parent);
                const tpl = document.getElementById('tpl-child-row').innerHTML;
                const html = tpl
                    .replaceAll('__PARENT_IDX__', parentIdx)
                    .replaceAll('__CH_IDX__', String(chIdx))
                    .replaceAll('__BARANG_ID__', String(barang.id))
                    .replaceAll('__VARIAN_ID__', String(varian.id))
                    .replaceAll('__BARCODE__', varian.barcode_varian || '-')
                    .replaceAll('__VARIAN_LABEL__', varian.label || '-')
                    .replaceAll('__SATUAN__', barang.satuan || '-');
                const container = document.createElement('tbody');
                container.innerHTML = html.trim();
                const childRow = container.firstElementChild;
                childRow.dataset.parentIndex = String(parentIdx);
                childRow.dataset.varianId = String(varian.id);
                childRow.dataset.barangId = String(barang.id);
                childRow.dataset.childIndex = String(chIdx);

                // Sisipkan tepat di bawah parent atau di bawah child terakhir dari parent tsb
                let insertAfter = parent;
                while (insertAfter.nextElementSibling && insertAfter.nextElementSibling.classList.contains('child') &&
                    insertAfter.nextElementSibling.dataset.parentIndex === String(parentIdx)) {
                    insertAfter = insertAfter.nextElementSibling;
                }
                insertAfter.insertAdjacentElement('afterend', childRow);

                const q = childRow.querySelector('.qty-child');
                const btnRemove = childRow.querySelector('.btn-remove-child');
                q && q.addEventListener('input', () => {
                    const p = el(`#items-body tr.parent[data-item-index="${childRow.dataset.parentIndex}"]`);
                    syncParentQty(p);
                    recalcTotal();
                });
                btnRemove && btnRemove.addEventListener('click', () => {
                    const pi = childRow.dataset.parentIndex;
                    childRow.remove();
                    const p = el(`#items-body tr.parent[data-item-index="${pi}"]`);
                    if (p) {
                        const sisa = els(`#items-body tr.child[data-parent-index="${pi}"]`).length;
                        p.querySelector('.child-count').value = sisa;
                        if (p.dataset.hasVariants === '1') {
                            if (sisa === 0) {
                                p.remove();
                            } else {
                                syncParentQty(p);
                            }
                        }
                    }
                    recalcTotal();
                });

                // Update child-count dan total
                const cnt = parent.querySelector('.child-count');
                if (cnt) cnt.value = String((fmtInt(cnt.value) || 0) + 1);
                applyOrderMetadataToChild(childRow);
                syncParentQty(parent);
                recalcTotal();
                flashRow(childRow);
                return childRow;
            }

            function syncParentQty(parent) {
                if (parent && parent.dataset.hasVariants === '1') {
                    const parentIdx = parent.dataset.itemIndex;
                    let sum = 0;
                    els(`#items-body tr.child[data-parent-index="${parentIdx}"]`).forEach(ch => {
                        sum += fmtInt(ch.querySelector('.qty-child').value || 0);
                    });
                    parent.querySelector('.qty').value = sum;
                }
            }

            function recalcTotal() {
                let total = 0;
                els('#items-body tr.parent').forEach(p => {
                    syncParentQty(p);
                    total += fmtInt(p.querySelector('.qty').value || 0);
                });
                el('#total-qty').textContent = total;
            }

            function clearItems() {
                el('#items-body').innerHTML = '';
                idx = 0;
                recalcTotal();
            }

            // Modal helpers (barang picker)
            function loadModalParents(page = 1) {
                const url = document.getElementById('barangModal').dataset.url;
                const q = el('#modal-search').value || '';
                const per_page = el('#modal-per-page').value || 10;
                fetch(`${url}?q=${encodeURIComponent(q)}&per_page=${per_page}&page=${page}`, {
                    headers: {
                        'Accept': 'application/json'
                    }
                }).then(r => {
                    if (!r.ok) throw new Error('Gagal memuat data barang.');
                    return r.json().catch(() => ({
                        data: []
                    }));
                }).then(payload => {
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
                }).catch(e => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: e.message || 'Gagal memuat data.'
                    });
                });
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
                    const selected = !!el(`#items-body tr.parent[data-barang-id="${row.id}"]`);
                    const tr = document.createElement('tr');
                    tr.className = 'modal-parent-row';
                    tr.dataset.barang = JSON.stringify(row);
                    const btnAdd = row.has_variants ? '' :
                        `<button class="btn btn-sm ${selected?'btn-secondary':'btn-success'} btn-add-parent" ${selected?'disabled':''}>${selected? 'Dipilih':'+ Tambah'}</button>`;
                    const btnVar = row.has_variants ?
                        `<button class="btn btn-sm btn-info btn-variants" data-loaded="0">Varian</button>` : '';
                    tr.innerHTML =
                        `<td>${i+1}</td><td>${row.kode_barang||'-'}</td><td>${row.nama_barang||'-'}</td><td>${row.satuan||'-'}</td><td class="text-center"><div class="btn-group btn-group-sm">${btnAdd}${btnVar}</div></td>`;
                    tbody.appendChild(tr);
                });
                tbody.querySelectorAll('.btn-add-parent:not([disabled])').forEach(btn => {
                    btn.addEventListener('click', e => {
                        const b = JSON.parse(e.currentTarget.closest('tr').dataset.barang);
                        addOrCreateParent(b, false, true);
                        btn.disabled = true;
                        btn.classList.remove('btn-success');
                        btn.classList.add('btn-secondary');
                        btn.textContent = 'Dipilih';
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
                    const already = !!el(`#items-body tr.child[data-varian-id="${v.id}"]`);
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
                            btn.disabled = true;
                            btn.classList.remove('btn-success');
                            btn.classList.add('btn-secondary');
                            btn.textContent = 'Dipilih';
                        });
                    }
                });
            }

            // Bind modal controls
            document.getElementById('btn-open-modal').addEventListener('click', () => {
                loadModalParents();
                modal.modal('show');
            });
            document.getElementById('btn-search').addEventListener('click', e => {
                e.preventDefault();
                loadModalParents();
            });
            document.getElementById('modal-per-page').addEventListener('change', loadModalParents);
            document.getElementById('btn-filter').addEventListener('click', loadModalParents);
            document.getElementById('modal-search').addEventListener('keyup', e => {
                if (e.key === 'Enter') loadModalParents();
            });

            // Hydrate existing items from server
            (function hydratePrefill() {
                const prefill = @json($prefillItems ?? []);
                if (!Array.isArray(prefill) || prefill.length === 0) return;
                clearItems();
                prefill.forEach(row => {
                    const meta = row['__meta'] || {};
                    const barang = {
                        id: row['barang_id'],
                        kode_barang: meta['kode'] || '-',
                        nama_barang: meta['barang_nama'] || '-',
                        satuan: meta['satuan'] || row['satuan'] || '-'
                    };
                    const hasVar = String(meta['has_variants'] || '0') === '1' || (row['varian'] && Object
                        .keys(row['varian']).length > 0);
                    const parentEl = addOrCreateParent(barang, hasVar, false);
                    const parentIdx = parentEl.dataset.itemIndex;
                    const parentCOB = parentEl.querySelector(
                        `input[name="items[${parentIdx}][customer_order_barang_id]"]`);
                    if (parentCOB && row['customer_order_barang_id']) parentCOB.value = row[
                        'customer_order_barang_id'];
                    if (!hasVar) {
                        const qtyInput = parentEl.querySelector('.qty');
                        qtyInput.value = fmtInt(row['qty'] || 0);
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
                        const chRow = addOrIncrementChild(barang, varian);
                        if (chRow) {
                            chRow.querySelector('.qty-child').value = fmtInt(ch['qty'] || 0);
                            const cob = chRow.querySelector('input.cob-id-child');
                            if (cob && ch['customer_order_barang_id']) cob.value = ch[
                                'customer_order_barang_id'];
                        }
                    });
                    syncParentQty(parentEl);
                });
                recalcTotal();
            })();

            // Muat sisa qty order + referensi item order milik pengeluaran ini
            loadOrderContext(coSelect ? (coSelect.value || '') : '');
            $('#customer_order_id').on('change', function() {
                const coId = this.value || '';
                if (!coId) {
                    resetOrderContext(true);
                    return;
                }
                loadOrderContext(coId);
            });

            // Scan barcode: prevent submit, add item/qty instead
            const scanInput = document.getElementById('scan-barcode');
            if (scanInput) {
                scanInput.addEventListener('keydown', async function(e) {
                    if (e.key !== 'Enter') return;
                    e.preventDefault();
                    const code = (this.value || '').trim();
                    if (!code) return;
                    try {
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
                                    text: 'Barang memiliki varian. Scan barcode VARIAN.'
                                });
                            } else {
                                addOrCreateParent({
                                    ...data.barang
                                }, false, true);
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
            }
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

{{-- Modal Pilih Barang --}}
<div class="modal fade" id="barangModal" tabindex="-1" role="dialog" aria-hidden="true"
    data-url="{{ route('ajax.barangs.modal') }}">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-box-open"></i> Tambah Barang</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span
                        aria-hidden="true">&times;</span></button>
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
                    <button type="button" class="btn btn-sm btn-primary mr-2" id="btn-filter"><i
                            class="fas fa-filter"></i> Filter</button>
                    <div class="input-group input-group-sm" style="max-width:320px;">
                        <input type="text" id="modal-search" class="form-control" placeholder="Pencarian">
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
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary"
                    data-dismiss="modal">Tutup</button></div>
        </div>
    </div>
</div>

{{-- Templates --}}
<template id="tpl-parent-row">
    <tr class="item-row parent" data-item-index="__IDX__" data-barang-id="__BARANG_ID__"
        data-has-variants="__HAS_VARIANTS__">
        <td class="text-center align-middle"><button type="button" class="btn btn-xs btn-light btn-toggle-child"
                title="Tampil/Sembunyikan varian"><i class="fas fa-angle-down"></i></button></td>
        <td class="align-middle">
            <strong class="title">__BARANG_NAMA__</strong>
            <div class="text-muted small">Kode: <span class="kode">__KODE__</span></div>
            <input type="hidden" name="items[__IDX__][barang_id]" value="__BARANG_ID__">
            <input type="hidden" name="items[__IDX__][barang_varian_id]" value="">
            <input type="hidden" name="items[__IDX__][satuan]" value="__SATUAN__">
            <input type="hidden" name="items[__IDX__][customer_order_barang_id]" class="cob-id-parent"
                value="">
            <input type="hidden" class="child-count" value="0">
            <input type="hidden" name="items[__IDX__][__meta][barang_nama]" value="__BARANG_NAMA__">
            <input type="hidden" name="items[__IDX__][__meta][kode]" value="__KODE__">
            <input type="hidden" name="items[__IDX__][__meta][satuan]" value="__SATUAN__">
            <input type="hidden" name="items[__IDX__][__meta][has_variants]" value="__HAS_VARIANTS__">
        </td>
        <td class="align-middle satuan">__SATUAN__</td>
        <td class="align-middle text-right order-qty d-none"><span class="order-qty-value">-</span></td>
        <td class="align-middle text-right"><input type="number" class="form-control form-control-sm text-right qty"
                name="items[__IDX__][qty]" value="1" min="0" step="1"></td>
        <td class="text-center align-middle">
            <div class="btn-group btn-group-sm"><button type="button" class="btn btn-danger btn-remove-parent"
                    title="Hapus"><i class="fas fa-trash"></i></button></div>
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
            <input type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][barcode]" value="__BARCODE__">
            <input type="hidden" name="items[__PARENT_IDX__][__meta_var][__CH_IDX__][label]"
                value="__VARIAN_LABEL__">
        </td>
        <td class="align-middle satuan">__SATUAN__</td>
        <td class="align-middle text-right order-qty d-none"><span class="order-qty-value">-</span></td>
        <td class="align-middle text-right"><input type="number"
                class="form-control form-control-sm text-right qty-child"
                name="items[__PARENT_IDX__][varian][__CH_IDX__][qty]" value="1" min="0" step="1">
        </td>
        <td class="text-center align-middle"><button type="button" class="btn btn-sm btn-danger btn-remove-child"
                title="Hapus"><i class="fas fa-trash"></i></button></td>
    </tr>
</template>

@endsection
