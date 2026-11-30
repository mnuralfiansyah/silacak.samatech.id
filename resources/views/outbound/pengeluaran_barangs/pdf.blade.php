@unless ($embedded ?? false)
    <!DOCTYPE html>
    <html lang="id">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Pengeluaran Barang</title>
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
                padding: 0px 0;
                font-size: 9px;
            }

            .info .label {
                width: 140px;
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
                font-size: 14px;
                font-weight: bold;
                text-align: left;
                border: 1px solid #000;
            }

            td {
                border: 1px solid #000;
                padding: 5px 8px;
                font-size: 12px;
            }

            .text-right {
                text-align: right;
            }

            .text-center {
                text-align: center;
            }

            .content {
                padding-bottom: 60px;
                /* sama/lebih besar dari tinggi footer */
            }


            .footer .page-number:after {
                content: counter(page) " dari " counter(pages);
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

            .signature-table {
                page-break-inside: avoid;
                border: none !important;
            }

            .signature-table tr,
            .signature-table td {
                page-break-inside: avoid;
                border: none !important;
            }

            .summary-receiver-layout,
            .summary-receiver-layout>tbody>tr,
            .summary-receiver-layout>tbody>tr>td {
                page-break-inside: avoid;
                border: none !important;
            }

            .summary-receiver-layout {
                margin-top: 10px;
            }

            .summary-receiver-layout>tbody>tr>td {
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
    </head>

    <body>
    @endunless
    @php
        $perusahaan = \App\Models\Perusahaan::current();
        $barangItems = $documentBarangs ?? $out->barangs;
        $nomorDokumen = $documentNomor ?? ($out->nomor ?? '-');
        $customerDokumen = $documentCustomer ?? optional($out)->customer;
        $namaCustomerDokumen =
            $documentCustomerName ??
            (optional($out)->nama_customer ?? (optional($customerDokumen)->nama_customer ?? '-'));
    @endphp

    <div class="header">
        <div class="company-name">{{ $perusahaan->nama_perusahaan }}</div>
        <div class="company-info">{{ $perusahaan->alamat }}</div>
    </div>


    <div class="content">
        <table style="width: 100%; border: none; border-collapse: collapse;">
            <tr>
                <!-- Kolom kiri kosong untuk menjaga keseimbangan posisi tengah -->
                <td style="width: 25%; border: none;"></td>

                <!-- Kolom tengah: judul di tengah -->
                <td style="width: 42%; text-align: center; vertical-align: top; border: none;">
                    <div
                        style="
                font-size: 24px;
                font-weight: bold;
                letter-spacing: .4px;
                line-height: 1.2;
            ">
                        Tanda Terima Barang
                        <span
                            style="
                    font-size: 18px;
                    display: block;
                    margin-top: 2px;
                    font-weight: normal;
                    line-height: 1.0;
                ">
                            {{ $nomorDokumen }}
                        </span>
                    </div>
                </td>

                <!-- Kolom kanan: QR code -->
                <td
                    style="width: 33%; text-align: right; vertical-align: top; border: none;vertical-align: top; padding-top: 2px;padding-right: 70px;">
                    <img src="data:image/png;base64, {!! base64_encode(\QrCode::format('png')->size(100)->generate($nomorDokumen)) !!}" alt="QR Code">
                    <p style="margin-top: 0px;margin-right:-15px; font-weight:bold"> E-RECEIVING GODS</p>
                </td>
            </tr>
        </table>




        {{-- <div class="doc-title"
        style="text-align:center; font-size:16px; font-weight:bold; letter-spacing:.8px; margin: 0px 0px 0px;">
        {{ $out->nomor ?? '-' }}
        
    </div> --}}












        <div class="info">
            <table width="100%" border="0" cellspacing="0" cellpadding="0">
                <tr>
                    <td width="65%" style="border:none; padding:0; vertical-align:top;">
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="label" style="font-size:14px;">Kepada</td>
                                <td style="font-size:14px; font-weight:bold;">: {{ $namaCustomerDokumen }}</td>
                            </tr>
                            <tr>
                                <td class="label" style="font-size:14px;">No. HP</td>
                                <td style="font-size:14px;">:
                                    {{ optional($customerDokumen)->no_wa ?? (optional($customerDokumen)->no_hp ?? '-') }}
                                </td>
                            </tr>
                            <tr>
                                <td class="label" style="font-size:14px;" valign="top">Alamat</td>
                                <td style="font-size:14px;" valign="top">:
                                    {{ optional($customerDokumen)->alamat ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="label" style="font-size:14px;" valign="top">Kecamatan</td>
                                <td style="font-size:14px;" valign="top">:
                                    {{ optional(optional($customerDokumen)->kecamatan)->nama_kecamatan ?? '-' }}
                                </td>
                            </tr>



                        </table>
                    </td>
                    <td width="35%" style="border:none; padding:0 0 0 15px; vertical-align:top;">
                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="label" style="width:120px;font-size:14px;">Jumlah Siswa</td>
                                <td class="label" style="width:14px;font-size:14px;">:</td>
                                <td style="font-size:14px;">{{ $jumlah_siswa }}</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">&nbsp;&nbsp;&nbsp; - Pria</td>
                                <td style="font-size:14px;">:</td>
                                <td style="font-size:14px;">{{ $jumlah_pria }}</td>
                            </tr>
                            <tr>
                                <td style="font-size:14px;">&nbsp;&nbsp;&nbsp; - Wanita</td>
                                <td style="font-size:14px;">:</td>
                                <td style="font-size:14px;">{{ $jumlah_wanita }}</td>
                            </tr>



                        </table>
                    </td>
                </tr>
            </table>

             {{-- <table>
                <tr>
                    <td style="font-size:14px;">RINCIAN KOLI</td>
                    <td style="font-size:14px;">:</td>
                    <td style="font-size:14px;">{{ $sj->rincian_koli }}</td>
                </tr>
            </table> --}}

           
        </div>

        @php
            $parents = $barangItems->whereNull('parent_id')->values();
            $childrenByParent = $barangItems->whereNotNull('parent_id')->groupBy('parent_id');
            $hasAnyVariant = $childrenByParent && $childrenByParent->count() > 0;
            $colTotal = 5 + ($hasAnyVariant ? 1 : 0); // No, Barang, [Varian], Qty, Satuan
            $totalQty = $parents->sum(function ($item) use ($childrenByParent) {
                $childs = $childrenByParent->get($item->id) ?? collect();

                return $childs->count() > 0 ? (int) $childs->sum('qty') : (int) ($item->qty ?? 0);
            });
        @endphp

        <table>
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    @if ($hasAnyVariant)
                        <th style="width:120px;">Varian</th>
                    @endif
                    <th style="width:80px;" class="text-right">Qty</th>
                    <th style="width:90px;">Satuan</th>
                </tr>
            </thead>
            <tbody>


                @forelse($parents as $idx => $item)

                    @php
                        $childs = $childrenByParent->get($item->id) ?? collect();
                        $kodeBarang = $item->barang->kode_barang ?? '—';
                        $namaBarang = $item->barang->nama_barang ?? '—';
                        $qtyDisplay = $childs->count() > 0 ? $childs->sum('qty') : (int) $item->qty;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><strong>{{ $kodeBarang }}</strong></td>
                        <td><strong>{{ $namaBarang }}</strong></td>

                        @if ($hasAnyVariant)
                            <td>—</td>
                        @endif
                        <td class="text-right"><strong>{{ $qtyDisplay }}</strong></td>
                        <td>{{ $item->satuan ?? '—' }}</td>
                    </tr>
                    @foreach ($childs as $ch)
                        @php
                            $varLabel =
                                optional($ch->varianBarang)->nama_varian ??
                                (optional($ch->varianBarang)->barcode_varian ?? '—');
                        @endphp
                        <tr>
                            <td></td>
                            <td style="padding-left:20px;">&raquo; {{ $ch->barang->kode_barang ?? '' }}</td>
                            <td>{{ $ch->barang->nama_barang ?? '' }}</td>
                            @if ($hasAnyVariant)
                                <td>{{ $varLabel }}</td>
                            @endif
                            <td class="text-right">{{ (int) ($ch->qty ?? 0) }}</td>
                            <td>{{ $ch->satuan ?? '—' }}</td>
                        </tr>
                    @endforeach

                @empty
                    <tr>
                        <td colspan="{{ $colTotal }}" class="text-center" style="padding:12px;">Tidak ada item</td>
                    </tr>
                @endforelse


                @if ($parents->count() > 0)
                    <tr>
                        <td colspan="{{ $colTotal - 2 }}" class="text-center">Total QTY</td>
                        <td class="text-right">{{ $totalQty }}</td>
                        <td></td>
                    </tr>
                @endif
            </tbody>
        </table>

        


        <table class="summary-receiver-layout" width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td width="50%"></td>
                <td width="50%">
                    <table class="receiver-signature-table" width="100%" cellspacing="0" cellpadding="5">
                        <tr>
                            <td><strong>Penerima</strong></td>
                        </tr>
                        <tr>
                            <td height="70px" style="padding-top: 32px;">
                                (................................)<br>
                                Nama, Tanda Tangan & Stempel Basah
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>



        <table class="signature-table" width="100%" border="0" cellspacing="0" cellpadding="5"
            style="margin-top: 40px; text-align: center; font-size: 13px;">
            <tr>
                <td width="33%"><strong>Pembuat</strong></td>
                <td width="33%"><strong>Checker</strong></td>
                <td width="33%"><strong>Kurir</strong></td>

            </tr>
            <tr>
                <td height="70px" width="33%" style="padding-top: 50px;">
                    ({{ optional(optional($out)->creator)->name ?? '................................' }})</td>
                <td height="70px" width="33%" style="padding-top: 50px;">
                    ({{ optional(optional($out)->verifer)->name ?? '................................' }})</td>
                <td height="70px" width="33%" style="padding-top: 50px;">(................................)</td>

            </tr>
        </table>
    </div>

    @unless ($embedded ?? false)
        <script type="text/php">
if (isset($pdf)) {
    $font = $fontMetrics->get_font("Arial", "normal");
    $size = 9;

    // @page margin dalam CSS: 15px (atas/bawah) 20px (kiri/kanan)
    // Dompdf: 1px = 0.75pt
    $px2pt = 0.75;
    $m_top_px = 15;  $m_bottom_px = 15;  $m_left_px = 20;  $m_right_px = 20;

    $m_top  = $m_top_px    * $px2pt;
    $m_bot  = $m_bottom_px * $px2pt;
    $m_left = $m_left_px   * $px2pt;
    $m_right= $m_right_px  * $px2pt;

    $page_w = $pdf->get_width();
    $page_h = $pdf->get_height();

    $content_w = $page_w - $m_left - $m_right;

    // Posisi Y: sedikit di atas bottom margin supaya tidak nabrak garis footer
    $y = $page_h - $m_bot - 10; // tweak angka 10pt kalau perlu

    // Kiri: timestamp
    $leftText = "dicetak : {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i:s') }} WIB";
    $pdf->page_text($m_left, $y, $leftText, $font, $size, [0,0,0]);

    // Kanan: "Halaman X dari Y | "
    $rightTpl = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";

    // Gunakan 'probe' untuk estimasi lebar maksimal (4 digit agar aman)
    $probe = str_replace(['{PAGE_NUM}','{PAGE_COUNT}'], ['8888','8888'], $rightTpl);
    $right_w = $fontMetrics->get_text_width($probe, $font, $size);

    // X = tepi kanan area konten - lebar teks
    $x = $m_left + $content_w - $right_w;

    $pdf->page_text($x, $y, $rightTpl, $font, $size, [0,0,0]);
}
</script>






    </body>

    </html>
@endunless
