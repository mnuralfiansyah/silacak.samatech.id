<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan Customer</title>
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

        .header {
            text-align: center;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #000;
        }

        .company-name {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .company-info {
            font-size: 14px;
            line-height: 1.3;
        }

        .title {
            text-align: right;
            font-size: 12px;
            font-weight: bold;
            margin: 10px 0 5px 0;
        }

        .info {
            margin-bottom: 12px;
        }

        .info table {
            width: 100%;
            border-collapse: collapse;
        }

        .info td {
            border: none;
            padding: 2px 0;
            font-size: 11px;
        }

        .info .label {
            width: 160px;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }

        th {
            background: #ddd2d2;
            color: #000000;
            padding: 6px 8px;
            font-size: 12px;
            font-weight: bold;
            text-align: left;
            border: 1px solid #000;
        }

        td {
            border: 1px solid #000;
            padding: 5px 8px;
            font-size: 11px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .content {
            padding-bottom: 60px;
        }

        .footer {
            position: fixed;
            left: 20px;
            right: 20px;
            bottom: 10px;
            font-size: 10px;
            border-top: 1px solid #000;
            padding-top: 4px;
        }

        .pengeluaran-document .info td {
            padding: 0;
            font-size: 9px;
        }

        .pengeluaran-document .info .label {
            width: 140px;
        }

        .pengeluaran-document th {
            font-size: 14px;
        }

        .pengeluaran-document td {
            font-size: 12px;
        }

        .signature-table {
            page-break-inside: avoid;
            border: none !important;
            margin-top: 6px;
            text-align: center;
            font-size: 12px;
        }

        .signature-table tr,
        .signature-table td {
            page-break-inside: avoid;
            border: none !important;
        }

        .signature-table td {
            padding: 2px 4px;
        }

        .signature-table .signature-name {
            height: 42px;
            padding-top: 24px;
        }

        .summary-receiver-layout,
        .summary-receiver-layout > tbody > tr,
        .summary-receiver-layout > tbody > tr > td {
            page-break-inside: avoid;
            border: none !important;
        }

        .summary-receiver-layout {
            margin-top: 10px;
        }

        .summary-receiver-layout > tbody > tr > td {
            padding: 0 6px;
            vertical-align: top;
        }

        .summary-receiver-layout .info,
        .summary-receiver-layout .info table {
            margin: 0;
        }

        .receiver-signature-table {
            page-break-inside: avoid;
            border: 1px solid #000 !important;
            border-collapse: collapse;
            margin: 0 !important;
            text-align: center;
            font-size: 13px;
        }

        .receiver-signature-table tr,
        .receiver-signature-table td {
            page-break-inside: avoid;
            border: none !important;
        }
    </style>
    <style>
        .muted {
            color: #666;
        }
    </style>
</head>

<body>
    <div class="pengeluaran-document">
        @include('outbound.pengeluaran_barangs.pdf', [
            'embedded' => true,
            'out' => $out,
            'documentBarangs' => $allBarangs,
            'documentNomor' => $sj->nomor_surat_jalan,
            'documentCustomerName' => $sj->nama_customer ?? optional($sj->customer)->nama_customer,
            'documentCustomer' => $sj->customer,
            'jumlah_pria' => $pengeluaranSummary['jumlah_pria'],
            'jumlah_wanita' => $pengeluaranSummary['jumlah_wanita'],
            'jumlah_siswa' => $pengeluaranSummary['jumlah_siswa'],
        ])
    </div>

    @if (! ($onlyPengeluarans ?? false))
    <div class="surat-jalan-document" style="page-break-before: always;">
    @php
        $perusahaan = \App\Models\Perusahaan::current();
    @endphp

    <div class="header">
        <div class="company-name">{{ $perusahaan->nama_perusahaan }}</div>
        <div class="company-info">{{ $perusahaan->alamat }}</div>
    </div>

    <div class="content">
        <table style="width: 100%; border: none; border-collapse: collapse;">
            <tr>
                <!-- Kolom kiri kosong untuk menjaga keseimbangan posisi tengah -->
                <td style="width: 33%; border: none;"></td>

                <!-- Kolom tengah: judul di tengah -->
                <td style="width: 34%; text-align: center; vertical-align: top; border: none;">
                    <div
                        style="
                font-size: 24px;
                font-weight: bold;
                letter-spacing: .4px;
                line-height: 1.2;
            ">
                        Surat Jalan
                        <span
                            style="
                    font-size: 18px;
                    display: block;
                    margin-top: 2px;
                    font-weight: normal;
                    line-height: 1.0;
                ">
                            {{ $sj->nomor_surat_jalan ?? '-' }}
                        </span>
                    </div>
                </td>

                <!-- Kolom kanan: QR code -->
                <td
                    style="width: 33%; text-align: right; vertical-align: top; border: none;vertical-align: top; padding-top: 2px;padding-right: 70px;">
                    <img src="data:image/png;base64, {!! base64_encode(\QrCode::format('png')->size(100)->generate($sj->nomor_surat_jalan)) !!}" alt="QR Code">

                </td>
            </tr>
        </table>

        <div class="info">
            <table>

                <tr>

                    <td class="label" style=" font-size: 14px;"></td>
                    <td></td>
                </tr>
                <tr>
                    <td class="label" style=" font-size: 14px;" style=" font-size: 14px;">Kepada</td>
                    <td style=" font-size: 14px;font-weight:bold">:
                        {{ $sj->nama_customer ?? (optional($sj->customer)->nama_customer ?? '-') }}</td>
                    <td class="label" style=" font-size: 14px;">Nomor Order</td>
                    <td>: {{ optional($sj->customerOrder)->nomor ?? ($sj->nomor_pengeluaran_barang ?? '-') }}</td>

                </tr>

                {{-- <td class="label" style=" font-size: 14px;">Kurir</td> --}}
                {{-- <td>: {{ $sj->nama_kurir ?? (optional($sj->kurir)->nama_kurir ?? '-') }}</td> --}}


                <tr>
                    <td style="font-size: 14px;" class="label">No. HP</td>
                    <td style="font-size: 14px;">: {{  ($sj->customer->no_wa ?? "") }}
                        
                    </td>

                    <td class="label" style="font-size: 14px;">Koli</td>
                    <td>: {{ (int) ($sj->jumlah_koli ?? 0) }}</td>
                </tr>

                <tr>
                    <td style=" font-size: 14px;" class="label">Kecamatan</td>
                    <td style=" font-size: 14px;"> :  {{ optional(optional($sj->customer)->kecamatan)->nama_kecamatan ?? '-' }}
                    </td>
                    <td class="label" style=" font-size: 14px;"><br> </td>
                    <td class="label" style=" font-size: 14px;"> <br></td>

                </tr>
                <tr>
                    <td style="font-size: 14px;" class="label" valign="top">Alamat</td>
                    <td style="font-size: 14px; padding-left: 10px; text-indent: -10px;" valign="top">: {{  ($sj->customer->alamat ?? "") }}</td>
                    <td class="label" style="font-size: 14px;" valign="top">Rincian Koli</td>
                    <td style="text-align: justify; padding-left: 10px; text-indent: -10px;" valign="top">:
                        {!! nl2br($sj->rincian_koli) ?? '-' !!}</td>
                </tr>

                <tr>
                    <td style="font-size: 14px;" class="label" valign="top">Catatan</td>
                    <td colspan="3" style="font-size: 14px; padding-left: 10px; text-indent: -10px;" valign="top">: {{  ($sj->catatan ?? "") }}</td>
                   
                </tr>

                


            </table>
        </div>

        <div>
            @if ($outs->isNotEmpty())
                @php
                    $pengeluaranNumberByItem = collect();
                    foreach ($outs as $selectedOut) {
                        foreach ($selectedOut->barangs as $barangKeluar) {
                            $pengeluaranNumberByItem->put($barangKeluar->id, $selectedOut->nomor);
                        }
                    }
                    $parents = $allBarangs->whereNull('parent_id');
                    $childrenByParent = $allBarangs->whereNotNull('parent_id')->groupBy('parent_id');
                    $hasAnyVariant = $allBarangs->whereNotNull('parent_id')->count() > 0;
                    $colTotal = $hasAnyVariant ? 7 : 6;
                    $totalQty = $parents->sum(function ($item) use ($childrenByParent) {
                        $childs = $childrenByParent->get($item->id) ?? collect();

                        return $childs->count() > 0 ? (int) $childs->sum('qty') : (int) ($item->qty ?? 0);
                    });
                @endphp

                <h1>DATA BARANG</h1>

                <table>
                    <thead>
                        <tr>
                            <th style="width:40px;" class="text-center">No</th>
                            <th style="width:120px;">No. Pengeluaran</th>
                            <th style="width:140px;">Kode Barang</th>
                            <th>Nama Barang</th>
                            @if ($hasAnyVariant)
                                <th style="width:180px;">Varian</th>
                            @endif
                            <th class="text-right" style="width:90px;">Qty</th>
                            <th style="width:80px;">Satuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($parents as $idx => $item)
                            @php
                                $childs = $childrenByParent->get($item->id) ?? collect();
                                $kodeBarang = $item->barang->kode_barang ?? '';
                                $namaBarang = $item->barang->nama_barang ?? '';
                                $qtyDisplay = $childs->count() > 0 ? $childs->sum('qty') : (int) $item->qty;
                            @endphp
                            <tr>
                                <td class="text-center">{{ $idx + 1 }}</td>
                                <td>{{ $pengeluaranNumberByItem->get($item->id, '-') }}</td>
                                <td><strong>{{ $kodeBarang }}</strong></td>
                                <td><strong>{{ $namaBarang }}</strong></td>
                                @if ($hasAnyVariant)
                                    <td></td>
                                @endif
                                <td class="text-right"><strong>{{ $qtyDisplay }}</strong></td>
                                <td>{{ $item->satuan ?? ($item->barang->satuan ?? '') }}</td>
                            </tr>
                            @foreach ($childs as $ch)
                                @php
                                    $varLabel =
                                        optional($ch->varianBarang)->nama_varian ??
                                        (optional($ch->varianBarang)->barcode_varian ?? '');
                                @endphp
                                <tr>
                                    <td></td>
                                    <td>{{ $pengeluaranNumberByItem->get($ch->id, '-') }}</td>
                                    <td style="padding-left:20px;">&raquo; {{ $ch->barang->kode_barang ?? '' }}</td>
                                    <td>{{ $ch->barang->nama_barang ?? '' }}</td>
                                    @if ($hasAnyVariant)
                                        <td>{{ $varLabel }}</td>
                                    @endif
                                    <td class="text-right">{{ (int) ($ch->qty ?? 0) }}</td>
                                    <td>{{ $ch->satuan ?? ($item->satuan ?? ($item->barang->satuan ?? '')) }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="{{ $colTotal }}" class="text-center" style="padding:12px;">Tidak ada
                                    item</td>
                            </tr>
                        @endforelse
                        @if ($parents->isNotEmpty())
                            <tr>
                                <td  class="text-right" colspan="3">
                                   
                                </td>
                                {{-- <td class="text-right"></td> --}}
                               
                                <td  class="text-right">
                                    
                                </td>
                                <td class="text-right"> <strong>Total Qty  : </strong> <strong>{{ number_format($totalQty, 0, ',', '.') }}</strong></td>
                                <td>  <strong>Total Koli : </strong> <strong>{{ number_format($sj->jumlah_koli, 0, ',', '.') }}</strong></td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @else
                <div class="muted" style="margin-top:8px;">Pengeluaran terkait tidak ditemukan.</div>
            @endif
        </div>

        <table class="signature-table" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td><strong>Pembuat</strong></td>
                <td><strong>Pengirim</strong></td>
                <td><strong>Penerima</strong></td>
                <td><strong>Mengetahui</strong></td>
            </tr>
            <tr>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
            </tr>
        </table>

        <table class="signature-table" width="50%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td><strong>Pembuat</strong></td>
                <td><strong>Pengirim</strong></td>
                <td><strong>Penerima</strong></td>
                <td><strong>Mengetahui</strong></td>
            </tr>
            <tr>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
            </tr>
        </table>

        <table class="signature-table" width="50%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td><strong>Pembuat</strong></td>
                <td><strong>Pengirim</strong></td>
                <td><strong>Penerima</strong></td>
                <td><strong>Mengetahui</strong></td>
            </tr>
            <tr>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
                <td class="signature-name">(................................)</td>
            </tr>
        </table>


    </div>
    </div>

    <script type="text/php">
if (isset($pdf)) {
    $pengeluaranPageCount = {{ (int) ($pengeluaranPageCount ?? 0) }};
    $printedAt = "dicetak : {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i:s') }} WIB";

    $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($pengeluaranPageCount, $printedAt) {
        $font = $fontMetrics->get_font("Arial", "normal");
        $size = 9;
        $px2pt = 0.75;
        $mBot = 15 * $px2pt;
        $mLeft = 20 * $px2pt;
        $mRight = 20 * $px2pt;
        $pageWidth = $canvas->get_width();
        $pageHeight = $canvas->get_height();
        $contentWidth = $pageWidth - $mLeft - $mRight;
        $y = $pageHeight - $mBot - 10;

        if ($pengeluaranPageCount > 0 && $pageNumber <= $pengeluaranPageCount) {
            $sectionPage = $pageNumber;
            $sectionPageCount = $pengeluaranPageCount;
        } else {
            $sectionPage = $pageNumber - $pengeluaranPageCount;
            $sectionPageCount = $pageCount - $pengeluaranPageCount;
        }

        $rightText = "Halaman {$sectionPage} dari {$sectionPageCount}";
        $rightWidth = $fontMetrics->get_text_width($rightText, $font, $size);
        $x = $mLeft + $contentWidth - $rightWidth;

        $canvas->text($mLeft, $y, $printedAt, $font, $size, [0, 0, 0]);
        $canvas->text($x, $y, $rightText, $font, $size, [0, 0, 0]);
    });
}
</script>
    @endif

</body>

</html>
