<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penerimaan Barang</title>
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
    </style>
</head>

<body>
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
                        E-Delivery Order
                        <span
                            style="
                    font-size: 18px;
                    display: block;
                    margin-top: 2px;
                    font-weight: normal;
                    line-height: 1.0;
                ">
                            {{ $out->nomor ?? '-' }}
                        </span>
                    </div>
                </td>

                <!-- Kolom kanan: QR code -->
                <td
                    style="width: 33%; text-align: right; vertical-align: top; border: none;vertical-align: top; padding-top: 2px;padding-right: 70px;">
                    <img src="data:image/png;base64, {!! base64_encode(\QrCode::format('png')->size(100)->generate('abc')) !!}" alt="QR Code">

                </td>
            </tr>
        </table>




        {{-- <div class="doc-title"
        style="text-align:center; font-size:16px; font-weight:bold; letter-spacing:.8px; margin: 0px 0px 0px;">
        {{ $out->nomor ?? '-' }}
        
    </div> --}}












        <div class="info">
            <table>

                <tr>
                    <td class="label" style=" font-size: 14px;">Kepada</td>
                    <td style=" font-size: 14px;font-weight:bold">:
                        {{ $out->nama_customer ?? (optional($out->customer)->nama_customer ?? '-') }}</td>
                    <td style=" font-size: 14px;" class="label"></td>
                    <td style=" font-size: 14px;"></td>
                </tr>
                <tr>
                    <td style=" font-size: 14px;" class="label">No. HP</td>
                    <td style=" font-size: 14px;">:
                        {{ optional($out->customer)->no_wa ?? (optional($out->customer)->no_hp ?? '-') }}</td>
                    <td style=" font-size: 14px;" class="label"></td>
                    <td style=" font-size: 14px;"></td>
                </tr>
                <tr>
                    <td style=" font-size: 14px;" class="label" valign="top">Alamat</td>
                    <td style=" font-size: 14px;" colspan="3">: {{ optional($out->customer)->alamat ?? '-' }}</td>
                </tr>

            </table>
        </div>

        @php
            $parents = $out->barangs->whereNull('parent_id')->values();
            $childrenByParent = $out->barangs->whereNotNull('parent_id')->groupBy('parent_id');
            $hasAnyVariant = $childrenByParent && $childrenByParent->count() > 0;
            $colTotal = 4 + ($hasAnyVariant ? 1 : 0); // No, Barang, [Varian], Qty, Satuan
        @endphp

        <table>
            <thead>
                <tr>
                    <th style="width:40px;">No</th>
                    <th>Barang</th>
                    @if ($hasAnyVariant)
                        <th style="width:120px;">Varian</th>
                    @endif
                    <th style="width:80px;" class="text-right">Qty</th>
                    <th style="width:90px;">Satuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($parents as $idx => $item)
                    @for ($i = 0; $i < 100; $i++)
                        @php
                            $childs = $childrenByParent->get($item->id) ?? collect();
                            $namaBarang = $item->barang->nama_barang ?? '—';
                            $qtyDisplay = $childs->count() > 0 ? $childs->sum('qty') : (int) $item->qty;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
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
                                <td style="padding-left:20px;">└ {{ $ch->barang->nama_barang ?? '—' }}</td>
                                @if ($hasAnyVariant)
                                    <td>{{ $varLabel }}</td>
                                @endif
                                <td class="text-right">{{ (int) ($ch->qty ?? 0) }}</td>
                                <td>{{ $ch->satuan ?? '—' }}</td>
                            </tr>
                        @endforeach
                    @endfor
                @empty
                    <tr>
                        <td colspan="{{ $colTotal }}" class="text-center" style="padding:12px;">Tidak ada item</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>




   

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
    $x = $m_left + $content_w - $right_w+20;

    $pdf->page_text($x, $y, $rightTpl, $font, $size, [0,0,0]);
}
</script>






</body>

</html>
