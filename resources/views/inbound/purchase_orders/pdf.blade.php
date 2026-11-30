<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order</title>
    <style>
        @page {
            margin: 15px 20px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #000;
            line-height: 1.4;
            margin: 0;
        }

        /* Header */
        .header {
            text-align: center;
            border-bottom: 1px solid #000;
        }

        .company-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 0px;
        }

        .company-info {
            font-size: 14px;
        }

        /* Generic */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
        }

        th {
            background: #efefef;
            border: 1px solid #000;
            padding: 5px 6px;
            text-align: left;
            font-size: 11px;
        }

        td {
            border: 1px solid #000;
            padding: 5px 6px;
            font-size: 12px;
            vertical-align: top;
        }

        .no-border td,
        .no-border th {
            border: none;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .total-row td {
            font-weight: bold;
        }

        /* Cards */
        .card {
            border: 1px solid #000;
            border-radius: 6px;
            margin: 10px 0;
            page-break-inside: avoid;
        }

        .card-header {
            background: #ddd2d2;
            font-weight: bold;
            padding: 6px 8px;
            font-size: 12px;
            border-bottom: 1px solid #000;
            page-break-after: avoid;
        }

        .card-body {
            padding: 8px;
            page-break-inside: auto;
        }

        /* Blok informasi umum */
        .general-info {
            margin: 15px 0 10px;
            font-size: 13px;
            line-height: 1.8;
        }

        .info-row {
            margin-bottom: 4px;
        }

        .info-row .label {
            font-size: 24px;
            display: inline-block;
            min-width: 100px;
            font-weight: 600;
        }

        .info-row .value {
            font-size: 24px;
            font-weight: normal;
        }

        .divider {
            height: 1px;
            background: #000;
            opacity: .25;
            margin: 8px 0 4px;
        }

        /* S&K paragraf */
        .letter-paragraph {
            font-size: 12px;
            line-height: 1.7;
            text-align: justify;
        }

        .letter-paragraph .lead {
            margin-bottom: 6px;
            display: block;
        }

        /* Tabel ringkas barang */
        .summary-table {
            margin-bottom: 8px;
        }

        /* Detail wrapper */
        .detail-wrapper {
            margin-top: 8px;
            page-break-inside: auto;
        }

        /* Header detail yang akan direpeat */
        .detail-header {
            background: #efefef;
            border: 1px solid #000;
            padding: 5px 6px;
            font-weight: bold;
            font-size: 11px;
            display: table;
            width: 100%;
            table-layout: fixed;
            page-break-after: avoid;
            page-break-inside: avoid;
        }

        .detail-header-cell {
            display: table-cell;
            border-right: 1px solid #000;
            padding: 5px 6px;
        }

        .detail-header-cell:last-child {
            border-right: none;
        }

        .spec-header {
            width: 35%;
        }

        .photo-header {
            width: 65%;
        }

        /* Content detail */
        .detail-content {
            display: table;
            width: 100%;
            table-layout: fixed;
            border: 1px solid #000;
            border-top: none;
            page-break-inside: auto;
        }

        .detail-content-row {
            display: table-row;
        }

        .detail-content-cell {
            display: table-cell;
            border-right: 1px solid #000;
            padding: 8px 6px;
            vertical-align: top;
        }

        .detail-content-cell:last-child {
            border-right: none;
        }

        .spec-content {
            width: 35%;
            font-size: 22px;
            font-weight: bold;
        }

        .photo-content {
            width: 65%;
        }

        .no_skip {
            page-break-inside: avoid;
        }

        /* GRID FOTO */
        .photo-grid {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 6px;
        }

        .photo-grid td,
        .photo-grid th {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .photo-cell {
            width: 150px;
            height: 110px;
            text-align: center;
            background: transparent;
            page-break-inside: avoid;
        }

        .photo-cell img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            display: inline-block;
        }

        .no-photos {
            color: #666;
            font-style: italic;
            padding: 10px 0;
            text-align: center;
            border: none;
        }

        /* Spesifikasi item */
        .spec-item {
            margin-bottom: 10px;
            padding: 8px;
            border: 1px dashed #ccc;
            border-radius: 4px;
        }

        .spec-item:last-child {
            margin-bottom: 0;
        }

        .spec-detail {
            font-size: 12px;
            margin-bottom: 6px;
            line-height: 1.5;
        }
    </style>
</head>

<body>
    @php
        $perusahaan = \App\Models\Perusahaan::current();
        $fmt = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $nomor = $po->nomor ?? '-';
        $qrText = $nomor ?: 'PO';
        $totalQty = $po->items->sum('qty');
        $subtotal = $po->items->sum(fn($item) => $item->qty * $item->harga);
    @endphp

    <!-- Header -->
    <div class="header">
        <table class="no-border">
            <tr>
                <td>
                    <div style="font-size: 28px; font-weight:bold;margin-bottom:0px;margin-top:10px">{{ $perusahaan->nama_perusahaan }}</div>
                    <div style="font-size: 12px; margin-top:0px">{{ $perusahaan->alamat }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Judul + QR -->
    <table class="no-border">
        <tr>
            <td style="width:15%"></td>
            <td style="width:52%; text-align:center;">
                <div style="font-size:24px; font-weight:bold; letter-spacing:.4px; line-height:1.2;">
                    Purchase Order
                    <span style="font-size:18px; display:block; margin-top:2px; font-weight:normal; line-height:1.0;">
                        {{ $nomor }}
                    </span>
                </div>
            </td>
            <td style="width:33%; text-align:right; padding-right:70px;">
                <img src="data:image/png;base64,{!! base64_encode(\QrCode::format('png')->size(100)->generate($qrText)) !!}" alt="QR Code">
            </td>
        </tr>
    </table>

    <!-- Informasi Umum -->
    <div class="general-info">
        <table style="margin: 15px 0 10px; border: none;">
            <tr>
                <td style="border: none; padding: 0; font-size: 24px; width: 150px; line-height: 1.2;">Kepada Vendor</td>
                <td style="border: none; padding: 0; font-size: 24px; width: 20px; text-align: center; line-height: 1.2;">:</td>
                <td style="border: none; padding: 0; font-size: 28px; font-weight: bold; line-height: 1.2;">
                    &nbsp;{{ $po->vendor->nama_vendor ?? '-' }}
                </td>
            </tr>
            <tr>
                <td style="border: none; padding: 0; font-size: 18px; width: 150px; line-height: 1.2;">Alamat</td>
                <td style="border: none; padding: 0; font-size: 18px; width: 20px; text-align: center; line-height: 1.2;">:</td>
                <td style="border: none; padding: 0; font-size: 18px; font-weight: normal; line-height: 1.2;">
                    &nbsp;{{ $po->vendor->alamat ?? '-' }}
                </td>
            </tr>
            <tr>
                <td style="border: none; padding: 0; font-size: 18px; width: 150px; line-height: 1.2;">Tanggal</td>
                <td style="border: none; padding: 0; font-size: 18px; width: 20px; text-align: center; line-height: 1.2;">:</td>
                <td style="border: none; padding: 0; font-size: 18px; font-weight: normal; line-height: 1.2;">
                    &nbsp;{{ \Carbon\Carbon::parse($po->tanggal)->translatedFormat('d F Y') }}
                </td>
            </tr>
            @if($po->tanggal_deadline)
            <tr>
                <td style="border: none; padding: 0; font-size: 18px; width: 150px; line-height: 1.2;">Deadline</td>
                <td style="border: none; padding: 0; font-size: 18px; width: 20px; text-align: center; line-height: 1.2;">:</td>
                <td style="border: none; padding: 0; font-size: 18px; font-weight: normal; line-height: 1.2;">
                    &nbsp;{{ \Carbon\Carbon::parse($po->tanggal_deadline)->translatedFormat('d F Y') }}
                </td>
            </tr>
            @endif
        </table>
    </div>

    <br>

    <!-- LOOP: Card per Barang -->
    @forelse($po->items as $i => $item)
        @php
            $spesifikasis = $item->barang->spesifikasis ?? collect();
        @endphp
        <div class="card">
            <div class="card-header">Barang #{{ $i + 1 }}</div>
            <div class="card-body">
                <!-- Tabel Ringkas Barang -->
                <table class="summary-table">
                    <thead>
                        <tr>
                            <th style="width:110px;">Kode</th>
                            <th>Nama Barang</th>
                            <th class="text-right" style="width:90px;">Harga</th>
                            <th class="text-right" style="width:70px;">Qty</th>
                            <th class="text-right" style="width:100px;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>{{ $item->barang->kode_barang ?? '—' }}</strong></td>
                            <td><strong>{{ $item->barang->nama_barang ?? '—' }}</strong></td>
                            <td class="text-right"><strong>{{ $fmt($item->harga) }}</strong></td>
                            <td class="text-right">{{ $item->qty }} {{ $item->satuan }}</td>
                            <td class="text-right"><strong>{{ $fmt($item->qty * $item->harga) }}</strong></td>
                        </tr>
                    </tbody>
                </table>

                <!-- Detail Spesifikasi dan Foto (jika ada) -->
                @if($spesifikasis->count() > 0)
                <div class="detail-wrapper">
                    <!-- Header yang akan repeat -->
                    <div class="detail-header">
                        <div class="detail-header-cell spec-header">Spesifikasi Produk</div>
                        <div class="detail-header-cell photo-header">Foto Desain</div>
                    </div>

                    @foreach($spesifikasis as $specIndex => $spec)
                        @php
                            $fotos = $spec->media ?? collect();
                            $cols = 3;
                            $chunks = $fotos->chunk($cols);
                        @endphp
                        
                        <!-- Content -->
                        <div class="detail-content">
                            <div class="detail-content-row">
                                <div class="detail-content-cell spec-content">
                                    {{ $spec->detail ?? '—' }}
                                </div>
                                <div class="detail-content-cell photo-content">
                                    @if($fotos->count() > 0)
                                        <table class="photo-grid">
                                            @foreach($chunks as $chunk)
                                                <tr class="photo-row">
                                                    @foreach($chunk as $f)
                                                        <td class="photo-cell">
                                                            <img src="{{ storage_path('app/public/' . $f->path) }}" alt="Foto Desain">
                                                        </td>
                                                    @endforeach
                                                    @for($pad = 0; $pad < $cols - $chunk->count(); $pad++)
                                                        <td class="photo-cell"></td>
                                                    @endfor
                                                </tr>
                                            @endforeach
                                        </table>
                                    @else
                                        <div class="no-photos">Tidak ada foto desain</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @else
                    @if($item->barang->deskripsi)
                    <div style="margin-top: 8px; font-size: 12px; padding: 8px; background: #f9f9f9; border-radius: 4px;">
                        <strong>Deskripsi:</strong> {{ $item->barang->deskripsi }}
                    </div>
                    @endif
                @endif
            </div>
        </div>
    @empty
        <div class="card">
            <div class="card-body">Tidak ada barang.</div>
        </div>
    @endforelse

    <!-- Ringkasan Total -->
    <div class="card">
        <div class="card-header">Ringkasan</div>
        <div class="card-body">
            <table>
                <thead>
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th class="text-right">Harga</th>
                        <th class="text-right">Qty</th>
                        <th class="text-right">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($po->items as $item)
                        <tr>
                            <td><strong>{{ $item->barang->kode_barang ?? '—' }}</strong></td>
                            <td><strong>{{ $item->barang->nama_barang ?? '—' }}</strong></td>
                            <td class="text-right"><strong>{{ $fmt($item->harga) }}</strong></td>
                            <td class="text-right">{{ $item->qty }} {{ $item->satuan }}</td>
                            <td class="text-right"><strong>{{ $fmt($item->qty * $item->harga) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right"><strong>Sub Total</strong></td>
                        <td class="text-right"><strong>{{ $fmt($subtotal) }}</strong></td>
                    </tr>
                </tfoot>
            </table>

            <table>
                <tr>
                    <td style="width:150px;">Total Qty</td>
                    <td>: <strong>{{ $totalQty }}</strong></td>
                </tr>
                <tr>
                    <td>Subtotal</td>
                    <td>: <strong>{{ $fmt($subtotal) }}</strong></td>
                </tr>
                <tr class="total-row">
                    <td>Grand Total</td>
                    <td>: <strong>{{ $fmt($subtotal) }}</strong></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Catatan -->
    @if($po->catatan || $po->spesifikasi_tambahan)
    <div class="card">
        <div class="card-header">Catatan & Spesifikasi</div>
        <div class="card-body">
            <div class="letter-paragraph">
                @if($po->catatan)
                    <strong>Catatan:</strong> {{ $po->catatan }}<br>
                @endif
                @if($po->spesifikasi_tambahan)
                    <strong>Spesifikasi Tambahan:</strong> {{ $po->spesifikasi_tambahan }}
                @endif
            </div>
        </div>
    </div>
    @endif

    <!-- Gambar Upload PO (terpisah dari spesifikasi barang) -->
    @if($po->images && $po->images->count() > 0)
    <div class="card">
        <div class="card-header">Lampiran Gambar Purchase Order</div>
        <div class="card-body">
            <table class="photo-grid">
                @foreach($po->images->chunk(3) as $chunk)
                    <tr class="photo-row">
                        @foreach($chunk as $image)
                            <td class="photo-cell">
                                <img src="{{ storage_path('app/public/' . $image->path) }}" alt="Lampiran">
                            </td>
                        @endforeach
                        @for($pad = 0; $pad < 3 - $chunk->count(); $pad++)
                            <td class="photo-cell"></td>
                        @endfor
                    </tr>
                @endforeach
            </table>
        </div>
    </div>
    @endif

    @if($po->catatan)
    <p class="text-right" style="font-size: 12px; font-weight:bold">* NOTE : {{ strtoupper($po->catatan) }}</p>
    @endif

    <!-- Tanda tangan -->
    <div class="no_skip">
        <br><br>
        <table class="no-border" style="width:100%; text-align:center; margin-top:30px;">
            <tr>
                <td width="33%"><strong>Dibuat Oleh</strong></td>
                <td width="33%"><strong>Vendor</strong></td>
                <td width="33%"><strong>Approval</strong></td>
            </tr>
            <tr>
                <td height="70px" style="padding-top:40px;">(................................)</td>
                <td height="70px" style="padding-top:40px;">({{ $po->vendor->nama_vendor ?? '................................' }})</td>
                <td height="70px" style="padding-top:40px;">(................................)</td>
            </tr>
        </table>
    </div>

    <script type="text/php">
if (isset($pdf)) {
    $font = $fontMetrics->get_font("Arial", "normal");
    $size = 9;
    $px2pt = 0.75;
    $m_top_px = 15;  $m_bottom_px = 15;  $m_left_px = 20;  $m_right_px = 20;
    $m_top  = $m_top_px * $px2pt;
    $m_bot  = $m_bottom_px * $px2pt;
    $m_left = $m_left_px * $px2pt;
    $m_right= $m_right_px * $px2pt;

    $page_w = $pdf->get_width();
    $page_h = $pdf->get_height();
    $content_w = $page_w - $m_left - $m_right;
    $y = $page_h - $m_bot - 10;

    $leftText = "Dicetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i:s') }} WIB";
    $pdf->page_text($m_left, $y, $leftText, $font, $size, [0,0,0]);

    $rightTpl = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
    $probe = str_replace(['{PAGE_NUM}','{PAGE_COUNT}'], ['8888','8888'], $rightTpl);
    $right_w = $fontMetrics->get_text_width($probe, $font, $size);
    $x = $m_left + $content_w - $right_w + 20;

    $pdf->page_text($x, $y, $rightTpl, $font, $size, [0,0,0]);
}
</script>
</body>

</html>