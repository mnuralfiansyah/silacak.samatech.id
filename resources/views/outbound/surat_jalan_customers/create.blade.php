@extends('layouts.app')

@section('title', 'Buat Surat Jalan Customer')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-plus text-primary"></i> Buat Surat Jalan Customer</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('surat_jalan_customers.index') }}">Surat Jalan</a></li>
                        <li class="breadcrumb-item active">Buat</li>
                    </ol>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger my-2">{{ session('error') }}</div>
            @endif
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-file"></i> Form Surat Jalan</h3>
                </div>

                <form method="POST" action="{{ route('surat_jalan_customers.store') }}">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Nomor Surat Jalan (Opsional)</label>
                                    <input type="text" name="nomor_surat_jalan" class="form-control"
                                        value="{{ old('nomor_surat_jalan') }}"
                                        placeholder="Kosongkan untuk auto-generate">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Tanggal</label>
                                    <input type="date" name="tanggal" class="form-control"
                                        value="{{ old('tanggal', now()->format('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Ongkos Kirim</label>
                                    <input type="text" name="ongkos_kirim" class="form-control rupiah"
                                        value="{{ old('ongkos_kirim', 0) }}">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Customer</label>
                                    <select id="customer_id" name="customer_id" class="form-control select2" required>
                                        <option value="">- Pilih Customer -</option>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->id }}"
                                                {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                                {{ $customer->nama_customer }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Nomor Order</label>
                                    <select id="customer_order_id" name="customer_order_id"
                                        class="form-control select2" required disabled>
                                        <option value="">- Pilih Nomor Order -</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Kurir</label>
                                    <select id="kurir_id" name="kurir_id" class="form-control select2" required>
                                        <option value="">- Pilih Kurir -</option>
                                        @foreach ($kurirs as $kurir)
                                            <option value="{{ $kurir->id }}"
                                                {{ old('kurir_id') == $kurir->id ? 'selected' : '' }}>
                                                {{ $kurir->nama_kurir }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="card card-outline card-info">
                                    <div class="card-header py-2 d-flex justify-content-between align-items-center">
                                        <strong>Pengeluaran pada Order</strong>
                                        <small class="text-muted">Centang Pengeluaran yang ingin disertakan</small>
                                    </div>
                                    <div class="card-body p-2" id="pengeluaran-options">
                                        <div class="text-muted">
                                            Pilih Nomor Order untuk melihat Pengeluaran yang sudah diverifikasi.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Koli</label>
                                    <input type="number" id="jumlah_koli" name="jumlah_koli" min="0"
                                        class="form-control" value="0" readonly>
                                    
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-6">
                                <div class="form-group mb-0">
                                    <label>Rincian Koli</label>
                                    <textarea name="rincian_koli" rows="3" class="form-control"
                                        placeholder="(opsional)">{{ old('rincian_koli') }}</textarea>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group mb-0">
                                    <label>Catatan</label>
                                    <textarea name="catatan" rows="3" class="form-control"
                                        placeholder="(opsional)">{{ old('catatan') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card card-outline card-secondary">
                                    <div class="card-header py-2">
                                        <strong>Barang dari Pengeluaran Terpilih</strong>
                                    </div>
                                    <div class="card-body p-2">
                                        <div id="pengeluaran-items" class="table-responsive">
                                            <div class="text-muted">Pilih Nomor Order untuk melihat seluruh barang Pengeluaran.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer d-flex justify-content-between">
                        <a href="{{ route('surat_jalan_customers.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2/css/select2.min.css">
    <link rel="stylesheet" href="{{ \URL::to('/') }}/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
@endpush

@push('js')
    <script src="{{ \URL::to('/') }}/plugins/select2/js/select2.full.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const $customer = $('#customer_id');
            const $order = $('#customer_order_id');
            const $kurir = $('#kurir_id');
            const optionsWrap = document.getElementById('pengeluaran-options');
            const itemsWrap = document.getElementById('pengeluaran-items');
            const jumlahKoliInput = document.getElementById('jumlah_koli');
            let orderPengeluarans = [];

            $customer.select2({
                theme: 'bootstrap4',
                width: '100%',
                allowClear: true,
                placeholder: '- Pilih Customer -'
            });
            $order.select2({
                theme: 'bootstrap4',
                width: '100%',
                allowClear: true,
                placeholder: '- Pilih Nomor Order -'
            });
            $kurir.select2({
                theme: 'bootstrap4',
                width: '100%',
                allowClear: true,
                placeholder: '- Pilih Kurir -'
            });

            const urlOrdersByCustomer = @json(route('ajax.surat_jalan.customer_orders.by_customer'));
            const urlPengeluaransTpl = @json(route('ajax.surat_jalan.customer_orders.pengeluarans', ['id' => ':id']));
            const oldCustomerId = @json(old('customer_id'));
            const oldOrderId = @json(old('customer_order_id'));
            const oldPengeluaranIds = @json(collect(old('pengeluaran_ids', []))->map(fn ($id) => (string) $id)->values());

            function escapeHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }

            function clearItems() {
                itemsWrap.innerHTML =
                    '<div class="text-muted">Pilih Nomor Order untuk melihat seluruh barang Pengeluaran.</div>';
            }

            function selectedPengeluaranIds() {
                return Array.from(document.querySelectorAll('.pengeluaran-checkbox:checked'))
                    .map(checkbox => String(checkbox.value));
            }

            function selectedPengeluarans() {
                const selectedIds = new Set(selectedPengeluaranIds());
                return orderPengeluarans.filter(row => selectedIds.has(String(row.id)));
            }

            function updateJumlahKoli() {
                jumlahKoliInput.value = selectedPengeluarans().reduce(
                    (total, row) => total + Number(row.jumlah_koli || 0),
                    0
                );
            }

            function resetPengeluarans(message) {
                orderPengeluarans = [];
                updateJumlahKoli();
                optionsWrap.innerHTML = `<div class="text-muted">${escapeHtml(message)}</div>`;
                clearItems();
            }

            function renderItemsTable() {
                const selected = selectedPengeluarans();
                if (selected.length === 0) {
                    clearItems();
                    return;
                }

                const rows = [];
                selected.forEach(pengeluaran => {
                    (pengeluaran.items || []).forEach(item => {
                        rows.push({
                            pengeluaran: pengeluaran.nomor,
                            nama_barang: item.nama_barang,
                            nama_varian: '',
                            qty: item.qty,
                            satuan: item.satuan,
                            is_parent: true
                        });

                        (item.varians || []).forEach(variant => {
                            rows.push({
                                pengeluaran: pengeluaran.nomor,
                                nama_barang: item.nama_barang,
                                nama_varian: variant.nama_varian,
                                qty: variant.qty,
                                satuan: variant.satuan,
                                is_parent: false
                            });
                        });
                    });
                });

                if (rows.length === 0) {
                    itemsWrap.innerHTML = '<div class="text-muted">Tidak ada item.</div>';
                    return;
                }

                let itemNumber = 1;
                const body = rows.map(row => `
                    <tr${row.is_parent ? ' style="font-weight:600;background:#fafafa;"' : ''}>
                        <td class="text-center">${row.is_parent ? itemNumber++ : ''}</td>
                        <td>${escapeHtml(row.pengeluaran || '-')}</td>
                        <td>${row.is_parent ? escapeHtml(row.nama_barang || '-') : '&raquo; ' + escapeHtml(row.nama_barang || '-')}</td>
                        <td>${escapeHtml(row.nama_varian || '')}</td>
                        <td class="text-right">${Number(row.qty || 0)}</td>
                        <td>${escapeHtml(row.satuan || '')}</td>
                    </tr>
                `).join('');

                const totalQty = selected.reduce(
                    (sum, pengeluaran) => sum + (pengeluaran.items || []).reduce(
                        (s, item) => s + Number(item.qty || 0), 0
                    ), 0
                );
                const totalKoli = selected.reduce(
                    (sum, pengeluaran) => sum + Number(pengeluaran.jumlah_koli || 0), 0
                );
                const footer = `
                    <tr style="font-weight:700;background:#eef1f4;">
                        <td colspan="2" class="text-left">Jumlah Koli : ${totalKoli} </td>
                        <td colspan="2" class="text-right">Total Keseluruhan</td>
                        <td class="text-right">${totalQty}</td>
                        <td><br></td>
                    </tr>
                `;

                itemsWrap.innerHTML = `
                    <table class="table table-sm table-bordered mb-0">
                        <thead>
                            <tr>
                                <th style="width:50px;" class="text-center">No</th>
                                <th style="width:180px;">Nomor Pengeluaran</th>
                                <th>Barang</th>
                                <th>Varian</th>
                                <th class="text-right" style="width:120px;">Qty</th>
                                <th style="width:120px;">Satuan</th>
                            </tr>
                        </thead>
                        <tbody>${body}${footer}</tbody>
                    </table>`;
            }

            function renderPengeluaranOptions(rows) {
                orderPengeluarans = rows || [];
                if (orderPengeluarans.length === 0) {
                    resetPengeluarans(
                        'Tidak ada Pengeluaran terverifikasi yang tersedia untuk Order ini.'
                    );
                    return;
                }

                const selectedFromOldInput = oldPengeluaranIds.length > 0;
                const selectedOldIds = new Set(oldPengeluaranIds);
                const semuaSudahDipakai = orderPengeluarans.every(pengeluaran => pengeluaran.surat_jalan);
                const options = orderPengeluarans.map((pengeluaran, index) => {
                    // Pengeluaran yang sudah ada di Surat Jalan lain tidak bisa dipilih lagi.
                    const suratJalan = pengeluaran.surat_jalan;
                    const isUsed = Boolean(suratJalan);
                    const isChecked = !isUsed && (selectedFromOldInput
                        ? selectedOldIds.has(String(pengeluaran.id))
                        : true);
                    const infoSuratJalan = isUsed ? `
                                <span class="d-block small text-danger mt-1">
                                    <i class="fas fa-lock"></i> Sudah dipakai di Surat Jalan
                                    <a href="${escapeHtml(suratJalan.url)}" target="_blank" rel="noopener"><strong>${escapeHtml(suratJalan.nomor || '-')}</strong></a>
                                    <span class="text-muted">(${escapeHtml(suratJalan.tanggal_text || '-')} &middot; ${escapeHtml(suratJalan.status_label || '')})</span>
                                </span>` : '';
                    return `
                        <div class="custom-control custom-checkbox py-1${index ? ' border-top' : ''}">
                            <input type="checkbox" class="custom-control-input pengeluaran-checkbox"
                                id="pengeluaran-${pengeluaran.id}" name="pengeluaran_ids[]"
                                value="${pengeluaran.id}" ${isChecked ? 'checked' : ''} ${isUsed ? 'disabled' : ''}>
                            <label class="custom-control-label w-100" for="pengeluaran-${pengeluaran.id}">
                                <strong>${escapeHtml(pengeluaran.nomor || '-')}</strong>
                                <span class="text-muted ml-2">${escapeHtml(pengeluaran.tanggal_text || '')}</span>
                                <span class="badge badge-light ml-2">${(pengeluaran.items || []).length} barang</span>
                                <span class="badge badge-info ml-2">${Number(pengeluaran.jumlah_koli || 0)} koli</span>
                                ${infoSuratJalan}
                            </label>
                        </div>`;
                }).join('');
                optionsWrap.innerHTML = (semuaSudahDipakai
                    ? '<div class="alert alert-warning py-2 mb-2">Semua Pengeluaran pada Order ini sudah dipakai di Surat Jalan lain.</div>'
                    : '') + options;

                optionsWrap.querySelectorAll('.pengeluaran-checkbox').forEach(checkbox => {
                    checkbox.addEventListener('change', function() {
                        updateJumlahKoli();
                        renderItemsTable();
                    });
                });

                updateJumlahKoli();
                renderItemsTable();
            }

            function loadOrdersByCustomer(customerId, preselectId = null) {
                $order.prop('disabled', true)
                    .html('<option value="">Memuat...</option>')
                    .trigger('change.select2');
                resetPengeluarans(
                    'Pilih Nomor Order untuk melihat Pengeluaran yang sudah diverifikasi.'
                );

                const url = new URL(urlOrdersByCustomer, window.location.origin);
                url.searchParams.set('customer_id', customerId);

                fetch(url.toString(), {
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                    .then(response => {
                        if (!response.ok) throw new Error('Gagal memuat Order.');
                        return response.json();
                    })
                    .then(json => {
                        const rows = json && json.data ? json.data : [];
                        let options = '<option value="">- Pilih Nomor Order -</option>';
                        rows.forEach(order => {
                            const label = `${order.nomor} - ${order.tanggal_text || ''} - ${order.jumlah_pengeluaran_tersedia || 0} dari ${order.jumlah_pengeluaran || 0} Pengeluaran tersedia`;
                            options += `<option value="${order.id}">${escapeHtml(label)}</option>`;
                        });

                        $order.html(options).prop('disabled', false);
                        if (preselectId) {
                            $order.val(String(preselectId)).trigger('change');
                        } else {
                            $order.val('').trigger('change.select2');
                        }
                    })
                    .catch(() => {
                        $order.html('<option value="">- Pilih Nomor Order -</option>')
                            .prop('disabled', false)
                            .trigger('change.select2');
                        resetPengeluarans('Gagal memuat daftar Order.');
                    });
            }

            function loadOrderPengeluarans(orderId) {
                if (!orderId) {
                    resetPengeluarans(
                        'Pilih Nomor Order untuk melihat Pengeluaran yang sudah diverifikasi.'
                    );
                    return;
                }

                resetPengeluarans('Memuat Pengeluaran...');
                const url = urlPengeluaransTpl.replace(':id', encodeURIComponent(orderId));
                fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                    .then(response => {
                        if (!response.ok) throw new Error('Gagal memuat Pengeluaran.');
                        return response.json();
                    })
                    .then(json => renderPengeluaranOptions(json && json.data ? json.data : []))
                    .catch(() => resetPengeluarans('Gagal memuat Pengeluaran pada Order.'));
            }

            $customer.on('change', function() {
                const customerId = $(this).val();
                if (!customerId) {
                    $order.html('<option value="">- Pilih Nomor Order -</option>')
                        .prop('disabled', true)
                        .val('')
                        .trigger('change.select2');
                    resetPengeluarans('Pilih Customer terlebih dahulu.');
                    return;
                }
                loadOrdersByCustomer(customerId);
            });

            $order.on('change', function() {
                loadOrderPengeluarans($(this).val());
            });

            if (oldCustomerId) {
                loadOrdersByCustomer(oldCustomerId, oldOrderId || null);
            }
        });
    </script>
@endpush
