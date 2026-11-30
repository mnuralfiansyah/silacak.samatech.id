@extends('layouts.app')

@section('title', 'Dashboard Pengiriman')

@push('css')
    <style>
        /* ===== Tokens ===== */
        :root {
            --radius: 16px;
            --shadow: 0 12px 28px rgba(15, 23, 42, .08);
            --card: #fff;
            --border: #e5e7eb;
            --grad-blue: linear-gradient(135deg, #5AA6FF, #3B82F6);
            --grad-purple: linear-gradient(135deg, #9A8CFF, #7C3AED);
            --grad-rose: linear-gradient(135deg, #FF9AA2, #F43F5E);
        }

        /* ===== KPI ===== */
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
        }

        .kpi .sub {
            opacity: .9;
            font-size: 12px;
        }

        /* ===== Card ===== */
        .card-custom-modern {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            min-height: 0;
            overflow: hidden;
        }

        .card-head-modern {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 18px;
            border-bottom: 1px solid #eef2f7;
            background: linear-gradient(180deg, #fff, #fbfdff);
        }

        .card-head-modern h3 {
            margin: 0;
            font-size: 18px;
            font-weight: 800;
        }

        .tools-modern {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .input-modern,
        .select-modern {
            border: 1px solid #e5e7eb;
            background: #fff;
            height: 38px;
            padding: 0 12px;
            border-radius: 12px;
            outline: none;
            box-shadow: 0 2px 6px rgba(2, 6, 23, .04) inset;
        }

        .input-modern::placeholder {
            color: #94a3b8;
        }

        /* ===== Table ===== */
        .table-wrap-modern {
            overflow: auto;
            padding: 6px 12px 12px;
        }

        table.fancy-modern {
            border-collapse: separate;
            border-spacing: 0 12px;
            width: 100%;
        }

        table.fancy-modern thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: linear-gradient(180deg, #fff, #fbfdff);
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

        table.fancy-modern tbody td {
            background: #fff;
            padding: 14px;
            vertical-align: middle;
            border-top: 1px solid #eef2f7;
            border-bottom: 1px solid #eef2f7;
        }

        table.fancy-modern tbody tr td:first-child {
            border-left: 1px solid #eef2f7;
            border-top-left-radius: 12px;
            border-bottom-left-radius: 12px;
        }

        table.fancy-modern tbody tr td:last-child {
            border-right: 1px solid #eef2f7;
            border-top-right-radius: 12px;
            border-bottom-right-radius: 12px;
        }

        table.fancy-modern tbody tr:nth-child(odd) td {
            background: #fcfdff;
        }

        table.fancy-modern tbody tr {
            transition: .15s ease;
        }

        table.fancy-modern tbody tr:hover {
            transform: translateY(-2px);
        }

        table.fancy-modern tbody tr:hover td {
            box-shadow: 0 10px 20px rgba(2, 6, 23, .06);
        }

        /* ===== Chip ===== */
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

        /* ===== Utilities ===== */
        .w-100 {
            width: 100px;
        }

        .w-140 {
            width: 140px;
        }

        .w-160 {
            width: 160px;
        }
    </style>
@endpush

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Dashboard Pengiriman</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active">Dashboard Pengiriman</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">

                <!-- KPI -->
                <div class="row mb-3">
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="kpi" style="background:var(--grad-blue);">
                            <div class="label">Sekolah</div>
                            <div class="value">10</div>
                            <div class="sub">Total sekolah tujuan</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="kpi" style="background:var(--grad-purple);">
                            <div class="label">Dalam Pengiriman</div>
                            <div class="value">5</div>
                            <div class="sub">Sedang dikirim</div>
                        </div>
                    </div>
                    <div class="col-md-4 col-sm-6 col-12">
                        <div class="kpi" style="background:var(--grad-rose);">
                            <div class="label">Tiba di Sekolah</div>
                            <div class="value">3</div>
                            <div class="sub">Barang telah sampai</div>
                        </div>
                    </div>
                </div>

                <!-- Satu baris dua kolom -->
                <div class="row">
                    <!-- Kolom kiri: Proses Pengiriman -->
                    <div class="col-lg-6 col-12">
                        <div class="card-custom-modern mb-3">
                            <div class="card-head-modern">
                                <h3>Proses Pengiriman ke Sekolah</h3>
                                <div class="tools-modern">
                                    <input id="qShip" class="input-modern" placeholder="Cari sekolah…" />
                                    <select id="fShip" class="select-modern form-control" style="width: 180px;">
                                        <option value="">Semua Status</option>
                                        <option value="Menunggu Pickup">Menunggu Pickup</option>
                                        <option value="Dalam Perjalanan">Dalam Perjalanan</option>
                                        <option value="Terkirim">Terkirim</option>
                                    </select>
                                </div>
                            </div>
                            <div class="table-wrap-modern">
                                <table class="fancy-modern" id="tblShip">
                                    <thead>
                                        <tr>
                                            <th>Nama Sekolah</th>
                                            <th class="w-160">Kecamatan</th>
                                            <th class="w-100 text-right">Qty</th>
                                            <th class="w-140">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr data-status="Menunggu Pickup">
                                            <td><strong>SDN 01 Sukamaju</strong></td>
                                            <td>Cipayung</td>
                                            <td class="text-right">120</td>
                                            <td><span class="chip chip-slate">Menunggu Pickup</span></td>
                                        </tr>
                                        <tr data-status="Dalam Perjalanan">
                                            <td><strong>SMPN 3 Harapan</strong></td>
                                            <td>Cilandak</td>
                                            <td class="text-right">80</td>
                                            <td><span class="chip chip-orange">Dalam Perjalanan</span></td>
                                        </tr>
                                        <tr data-status="Terkirim">
                                            <td><strong>SMAN 5 Mandiri</strong></td>
                                            <td>Pasar Minggu</td>
                                            <td class="text-right">200</td>
                                            <td><span class="chip chip-green">Terkirim</span></td>
                                        </tr>
                                        <tr data-status="Menunggu Pickup">
                                            <td><strong>SDN 08 Jaya</strong></td>
                                            <td>Jagakarsa</td>
                                            <td class="text-right">95</td>
                                            <td><span class="chip chip-slate">Menunggu Pickup</span></td>
                                        </tr>
                                        <tr data-status="Dalam Perjalanan">
                                            <td><strong>SMPN 12 Merdeka</strong></td>
                                            <td>Kebayoran Baru</td>
                                            <td class="text-right">150</td>
                                            <td><span class="chip chip-orange">Dalam Perjalanan</span></td>
                                        </tr>
                                        <tr data-status="Terkirim">
                                            <td><strong>SMAN 2 Negeri</strong></td>
                                            <td>Tebet</td>
                                            <td class="text-right">180</td>
                                            <td><span class="chip chip-green">Terkirim</span></td>
                                        </tr>
                                        <tr data-status="Dalam Perjalanan">
                                            <td><strong>SDN 15 Ceria</strong></td>
                                            <td>Pasar Rebo</td>
                                            <td class="text-right">110</td>
                                            <td><span class="chip chip-orange">Dalam Perjalanan</span></td>
                                        </tr>
                                        <tr data-status="Terkirim">
                                            <td><strong>SMPN 7 Bangsa</strong></td>
                                            <td>Mampang</td>
                                            <td class="text-right">140</td>
                                            <td><span class="chip chip-green">Terkirim</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom kanan: Stok Ready -->
                    <div class="col-lg-6 col-12">
                        <div class="card-custom-modern mb-3">
                            <div class="card-head-modern">
                                <h3>Stok Barang Ready</h3>
                                <div class="tools-modern">
                                    <input id="qStock" class="input-modern" placeholder="Cari barang…" />
                                </div>
                            </div>
                            <div class="table-wrap-modern">
                                <table class="fancy-modern" id="tblStock">
                                    <thead>
                                        <tr>
                                            <th class="w-160">Kode Barang</th>
                                            <th>Nama Barang</th>
                                            <th class="w-100 text-right">Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>BRG-001</td>
                                            <td>Buku Tulis 38 Lembar</td>
                                            <td class="text-right">1,250</td>
                                        </tr>
                                        <tr>
                                            <td>BRG-014</td>
                                            <td>Pensil 2B</td>
                                            <td class="text-right">760</td>
                                        </tr>
                                        <tr>
                                            <td>BRG-022</td>
                                            <td>Penghapus Putih</td>
                                            <td class="text-right">430</td>
                                        </tr>
                                        <tr>
                                            <td>BRG-035</td>
                                            <td>Penggaris 30cm</td>
                                            <td class="text-right">580</td>
                                        </tr>
                                        <tr>
                                            <td>BRG-047</td>
                                            <td>Spidol Boardmarker Hitam</td>
                                            <td class="text-right">320</td>
                                        </tr>
                                        <tr>
                                            <td>BRG-058</td>
                                            <td>Kertas HVS A4 70gr</td>
                                            <td class="text-right">890</td>
                                        </tr>
                                        <tr>
                                            <td>BRG-066</td>
                                            <td>Map Plastik</td>
                                            <td class="text-right">640</td>
                                        </tr>
                                        <tr>
                                            <td>BRG-073</td>
                                            <td>Stapler Besar</td>
                                            <td class="text-right">210</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div><!-- /row -->

            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        // Filter tabel pengiriman
        const qShip = document.getElementById('qShip'),
            fShip = document.getElementById('fShip'),
            shipBody = document.getElementById('tblShip').tBodies[0];

        function filterShip() {
            const term = qShip.value.toLowerCase().trim(),
                stat = fShip.value;
            [...shipBody.rows].forEach(r => {
                const okText = !term || r.innerText.toLowerCase().includes(term);
                const okStat = !stat || r.dataset.status === stat;
                r.style.display = (okText && okStat) ? '' : 'none';
            });
        }
        qShip.addEventListener('input', filterShip);
        fShip.addEventListener('change', filterShip);

        // Pencarian tabel stok
        const qStock = document.getElementById('qStock'),
            stockBody = document.getElementById('tblStock').tBodies[0];
        qStock.addEventListener('input', () => {
            const term = qStock.value.toLowerCase().trim();
            [...stockBody.rows].forEach(r => {
                r.style.display = (!term || r.innerText.toLowerCase().includes(term)) ? '' : 'none';
            });
        });
    </script>
@endpush