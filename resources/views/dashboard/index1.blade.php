@extends('layouts.app')

@section('title', 'Dashboard PO')

@push('css')
    <style>
        /* ====== Tokens ====== */
        :root {
            --radius: 16px;
            --shadow: 0 12px 28px rgba(15, 23, 42, .08);
            --card: #fff;
            --grad-blue: linear-gradient(135deg, #5AA6FF, #3B82F6);
            --grad-purple: linear-gradient(135deg, #9A8CFF, #7C3AED);
            --grad-rose: linear-gradient(135deg, #FF9AA2, #F43F5E);
            --text: #0f172a;
            --text-muted: #64748b;
            --border: #e5e7eb;
        }

        /* ====== KPI Cards ====== */
        .kpi {
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            color: #fff;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-height: 130px;
        }

        .kpi .label {
            font-weight: 600;
            opacity: .95;
        }

        .kpi .value {
            font-weight: 800;
            font-size: 42px;
            line-height: 1;
            letter-spacing: .5px;
        }

        .kpi .sub {
            opacity: .9;
            font-size: 12px;
        }

        /* ====== Card Custom ====== */
        .card-custom {
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .card-head-custom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 18px;
            border-bottom: 1px solid #eef2f7;
            background: linear-gradient(180deg, #ffffff, #fbfdff);
        }

        .card-head-custom h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
        }

        .tools {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .input-custom,
        .select-custom {
            border: 1px solid #e5e7eb;
            background: #fff;
            height: 38px;
            padding: 0 12px;
            border-radius: 12px;
            outline: none;
            box-shadow: 0 2px 6px rgba(2, 6, 23, .04) inset;
        }

        .input-custom::placeholder {
            color: #94a3b8;
        }

        /* ====== Table ====== */
        table.fancy {
            border-collapse: separate;
            border-spacing: 0 12px;
        }

        table.fancy thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: linear-gradient(180deg, #ffffff, #fbfdff);
            color: #0f172a;
            font-weight: 800;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: .3px;
            padding: 12px 14px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            white-space: nowrap;
        }

        table.fancy tbody td {
            background: #ffffff;
            padding: 14px;
            vertical-align: middle;
            border-top: 1px solid #eef2f7;
            border-bottom: 1px solid #eef2f7;
        }

        table.fancy tbody tr td:first-child {
            border-left: 1px solid #eef2f7;
            border-top-left-radius: 12px;
            border-bottom-left-radius: 12px;
        }

        table.fancy tbody tr td:last-child {
            border-right: 1px solid #eef2f7;
            border-top-right-radius: 12px;
            border-bottom-right-radius: 12px;
        }

        table.fancy tbody tr:nth-child(odd) td {
            background: #fcfdff;
        }

        table.fancy tbody tr {
            transition: .15s ease;
        }

        table.fancy tbody tr:hover {
            transform: translateY(-2px);
        }

        table.fancy tbody tr:hover td {
            box-shadow: 0 10px 20px rgba(2, 6, 23, .06);
        }

        /* ====== Vendor avatar ====== */
        .vendor {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
            color: #0f172a;
        }

        .avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #e0f2fe;
            display: grid;
            place-items: center;
            font-weight: 800;
            color: #075985;
            box-shadow: inset 0 0 0 2px rgba(7, 89, 133, .12);
        }

        /* ====== Chip status ====== */
        .chip {
            display: inline-block;
            padding: .38rem .7rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: 12px;
        }

        .chip-green {
            background: #eafff1;
            color: #166534;
        }

        .chip-orange {
            background: #fff2e6;
            color: #9a3412;
        }

        .chip-slate {
            background: #eef2f7;
            color: #0f172a;
        }

        /* ====== Progress sisa ====== */
        .mini {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mini small {
            color: #64748b;
            width: 52px;
        }

        .track {
            flex: 1;
            height: 10px;
            background: #ecf1f7;
            border-radius: 999px;
            position: relative;
            overflow: hidden;
        }

        .fill {
            position: absolute;
            inset: 0 auto 0 0;
            width: 0%;
            background: #22c55e;
        }

        /* ====== Utilities ====== */
        .w-120 {
            width: 120px;
        }

        .w-140 {
            width: 140px;
        }

        .w-220 {
            width: 220px;
        }
    </style>
@endpush

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Dashboard PO</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active">Dashboard PO</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">

                <!-- ===== KPI Row ===== -->
                <div class="row mb-3">
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="kpi" style="background:var(--grad-blue);">
                            <div class="label">Jumlah Qty PO</div>
                            <div class="value">{{ number_format($totalQtyPo ?? 0, 0, ',', '.') }}</div>
                            <div class="sub">Total kuantitas yang dipesan</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="kpi" style="background:var(--grad-purple);">
                            <div class="label">Jumlah Terima PO</div>
                            <div class="value">{{ number_format($totalQtyTerima ?? 0, 0, ',', '.') }}</div>
                            <div class="sub">Telah diterima di gudang</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="kpi" style="background:var(--grad-rose);">
                            <div class="label">Jumlah Sisa</div>
                            <div class="value">{{ number_format($totalSisa ?? 0, 0, ',', '.') }}</div>
                            <div class="sub">Outstanding terhadap PO</div>
                        </div>
                    </div>
                </div>

                <!-- ===== Table Card ===== -->
                <div class="row">
                    <div class="col-12">
                        <div class="card card-custom">
                            <div class="card-head-custom">
                                <h3>Nomor-nomor PO</h3>
                                <div class="tools">
                                    <input id="searchInput" class="input-custom" placeholder="Cari No. PO / Vendor…" />
                                    <select id="statusFilter" class="select-custom form-control">
                                        <option value="">Semua Status</option>
                                        <option value="Selesai">Selesai</option>
                                        <option value="Sebagian">Sebagian</option>
                                        <option value="Open">Open</option>
                                    </select>
                                </div>
                            </div>

                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="fancy table" id="poTable">
                                        <thead>
                                            <tr>
                                                <th class="w-120">No. PO</th>
                                                <th class="w-120">Tanggal</th>
                                                <th>Vendor</th>
                                                <th class="text-right w-120">Qty PO</th>
                                                <th class="text-right w-140">Qty Terima</th>
                                                <th class="w-220">Sisa &amp; Progress</th>
                                                <th class="w-120">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($poList ?? [] as $po)
                                                @php
                                                    $sisa = $po->qty_po - $po->qty_terima;
                                                    $progress = $po->qty_po > 0 ? ($po->qty_terima / $po->qty_po * 100) : 0;
                                                    
                                                    if ($sisa == 0) {
                                                        $status = 'Selesai';
                                                        $chipClass = 'chip-green';
                                                    } elseif ($po->qty_terima > 0) {
                                                        $status = 'Sebagian';
                                                        $chipClass = 'chip-orange';
                                                    } else {
                                                        $status = 'Open';
                                                        $chipClass = 'chip-slate';
                                                    }
                                                    
                                                    // Generate initial from vendor name
                                                    $words = explode(' ', $po->vendor_name);
                                                    $initial = '';
                                                    foreach ($words as $word) {
                                                        if (!empty($word)) {
                                                            $initial .= strtoupper(substr($word, 0, 1));
                                                            if (strlen($initial) >= 2) break;
                                                        }
                                                    }
                                                    
                                                    // Avatar color based on status
                                                    $avatarStyle = match($status) {
                                                        'Selesai' => 'background:#dcfce7;color:#166534',
                                                        'Open' => 'background:#e0e7ff;color:#3730a3',
                                                        default => 'background:#e0f2fe;color:#075985'
                                                    };
                                                @endphp
                                                <tr data-status="{{ $status }}">
                                                    <td><strong>{{ $po->nomor_po }}</strong></td>
                                                    <td>{{ \Carbon\Carbon::parse($po->tanggal)->format('d-m-Y') }}</td>
                                                    <td>
                                                        <div class="vendor">
                                                            <div class="avatar" style="{{ $avatarStyle }}">{{ $initial }}</div>
                                                            <span>{{ $po->vendor_name }}</span>
                                                        </div>
                                                    </td>
                                                    <td class="text-right">{{ number_format($po->qty_po, 0, ',', '.') }}</td>
                                                    <td class="text-right">{{ number_format($po->qty_terima, 0, ',', '.') }}</td>
                                                    <td>
                                                        <div class="mini">
                                                            <small>{{ number_format($sisa, 0, ',', '.') }}</small>
                                                            <div class="track">
                                                                <span class="fill" style="width:{{ $progress }}%"></span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><span class="chip {{ $chipClass }}">{{ $status }}</span></td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted">Tidak ada data PO</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        // ====== Search + Filter ======
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const tbody = document.getElementById('poTable').tBodies[0];

        function applyFilter() {
            const term = searchInput.value.toLowerCase().trim();
            const stat = statusFilter.value;
            [...tbody.rows].forEach(r => {
                const text = r.innerText.toLowerCase();
                const okText = !term || text.includes(term);
                const okStat = !stat || r.dataset.status === stat;
                r.style.display = (okText && okStat) ? '' : 'none';
            });
        }

        searchInput.addEventListener('input', applyFilter);
        statusFilter.addEventListener('change', applyFilter);
    </script>
@endpush