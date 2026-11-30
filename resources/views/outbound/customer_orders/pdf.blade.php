<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Order</title>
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
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .company-info {
            font-size: 12px;
            line-height: 1.3;
        }

        .title {
            text-align: center;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: .4px;
            line-height: 1.2;
        }

        .subtitle {
            font-size: 16px;
            font-weight: normal;
            display: block;
            margin-top: 2px;
            line-height: 1.0;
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
            padding: 3px 0;
            font-size: 11px;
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
            color: #000;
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
            vertical-align: top;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .note {
            margin-top: 12px;
            padding: 10px;
            border: 1px solid #000;
            border-radius: 4px;
            font-size: 11px;
            line-height: 1.5;
        }

        .signature table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }

        .signature td {
            border: none;
            text-align: center;
            padding: 4px 8px;
            font-size: 12px;
        }

        .signature .space {
            height: 70px;
            padding-top: 40px;
        }

        .muted {
            color: #666;
            font-style: italic;
        }
    </style>
</head>

<body>
    @php
        $perusahaan = \App\Models\Perusahaan::current();
        $nomor = $co->nomor ?? '-';
        $qrText = $nomor ?: 'CO';
        $parents = $co->items->whereNull('parent_id')->values();
        $childrenByParent = $co->items->whereNotNull('parent_id')->groupBy('parent_id');
        $hasVariant = $childrenByParent->isNotEmpty();
        $totalQty = $parents->sum(function ($item) use ($childrenByParent) {
            $children = $childrenByParent->get($item->id, collect());
            return $children->isNotEmpty() ? $children->sum('qty') : (int) $item->qty;
        });
    @endphp

    <div class="header">
        <div class="company-name">{{ $perusahaan->nama_perusahaan }}</div>
        <div class="company-info">{{ $perusahaan->alamat }}</div>
    </div>

    <table style="width: 100%; border: none; border-collapse: collapse; margin-bottom: 6px;">
        <tr>
            <td style="width: 33%; border: none;"></td>
            <td style="width: 34%; border: none; text-align: center;">
                <div class="title">
                    Sekolah Order
                    <span class="subtitle">{{ $nomor }}</span>
                </div>
            </td>
            <td style="width: 33%; border: none; text-align: right; padding-right: 70px; vertical-align: top;">
                <img src="data:image/png;base64,{!! base64_encode(\QrCode::format('png')->size(100)->generate($qrText)) !!}" alt="QR Code">
            </td>
        </tr>
    </table>

    <div class="info">
        <table>
            <tr>
                <td class="label" style="font-size: 12px;">Kepada</td>
                <td style="font-size: 12px;">: {{ $co->nama_customer ?? optional($co->customer)->nama_customer ?? '-' }} <span style="font-size: 22px;font-weight:bold"> ({{ $co->jenis_sekolah ?? optional($co->customer)->jenis_sekolah ?? '-' }})</span> </td>
                <td class="label" style="font-size: 12px;">Tanggal</td>
                <td style="font-size: 12px;">: {{ \Carbon\Carbon::parse($co->tanggal)->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td class="label" style="font-size: 12px;">No. Kontak</td>
                <td style="font-size: 12px;">: {{ optional($co->customer)->no_wa ?? '-' }}</td>
                <td class="label" style="font-size: 12px; display:none">Deadline</td>
                <td style="font-size: 12px; display:none">:
                    @if ($co->tanggal_deadline)
                        {{ \Carbon\Carbon::parse($co->tanggal_deadline)->translatedFormat('d F Y') }}
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label" style="font-size: 12px;" valign="top">Alamat</td>
                <td style="font-size: 12px;">: {{ optional($co->customer)->alamat ?? '-' }}</td>
                <td class="label" style="font-size: 12px; display:none">Kecamatan/Kota</td>
                <td style="font-size: 12px;display:none">:
                    @php
                        $kecamatan = optional($co->customer)->kecamatan->nama ?? null;
                        $kota = optional($co->customer)->kota->nama ?? null;
                    @endphp
                    {{ trim(($kecamatan ? $kecamatan : '') . ($kecamatan && $kota ? ' / ' : '') . ($kota ? $kota : '')) ?: '-' }}
                </td>
            </tr>
            <tr>
                <td class="label" style="font-size: 12px;">Kategori Cetak</td>
                <td colspan="3" style="font-size: 12px;">:
                    {{ $selectedCategoryLabels->isNotEmpty() ? $selectedCategoryLabels->join(', ') : 'Tidak ada kategori dipilih' }}
                </td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:40px;" class="text-center">No</th>
                <th style="width:140px;">Kode Barang</th>
                <th>Nama Barang</th>
                @if ($hasVariant)
                    <th style="width:170px;">Varian</th>
                @endif
               
                <th class="text-right" style="width:90px;">Qty</th>
                <th style="width:80px;">Satuan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($parents as $idx => $item)
                @php
                    $childs = $childrenByParent->get($item->id) ?? collect();
                    $kodeBarang = $item->barang->kode_barang ?? '-';
                    $namaBarang = $item->barang->nama_barang ?? '-';
                    $qtyDisplay = $childs->count() > 0 ? $childs->sum('qty') : (int) $item->qty;
                    $satuan = $item->satuan ?? ($item->barang->satuan ?? '-');
                    $gender = strtoupper($item->barang->gender ?? '-');
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $kodeBarang }}</strong></td>
                    <td><strong>{{ $namaBarang }}</strong></td>
                    @if ($hasVariant)
                        <td></td>
                    @endif
                    
                    <td class="text-right"><strong>{{ $qtyDisplay }}</strong></td>
                    <td>{{ $satuan }}</td>
                </tr>
                @foreach ($childs as $ch)
                    @php
                        $varLabel = optional($ch->varianBarang)->nama_varian ?? (optional($ch->varianBarang)->barcode_varian ?? '-');
                        $qtyChild = (int) ($ch->qty ?? 0);
                        $satuanChild = $ch->satuan ?? $satuan;
                    @endphp
                    <tr>
                        <td></td>
                        <td style="padding-left:20px;">&raquo; {{ $ch->barang->kode_barang ?? '-' }}</td>
                        <td>{{ $ch->barang->nama_barang ?? '-' }}</td>
                        @if ($hasVariant)
                            <td>{{ $varLabel }}</td>
                        @endif
                        <td>{{ strtoupper($ch->barang->gender ?? $gender) }}</td>
                        <td class="text-right">{{ $qtyChild }}</td>
                        <td>{{ $satuanChild }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="{{ $hasVariant ? 7 : 6 }}" class="text-center" style="padding: 12px;">Tidak ada item</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table style="width: 80%; border: none; margin-top: 8px;">
        <tr>
            <td style="border: none; padding: 4px 0;">Total Qty</td>
            <td style="border: none; padding: 4px 0;">: <strong>{{ (int) $totalQty }}</strong></td>


            <td style="border: none; padding: 4px 0;">Total Siswa</td>
            <td style="border: none; padding: 4px 0;">: <strong>{{ (int) $jumlah_siswa }}</strong></td>
            
        </tr>
        <tr>
            <td style="border: none; padding: 4px 0;">Jenis Item</td>
            <td style="border: none; padding: 4px 0;">: <strong>{{ $parents->count() }}</strong></td>


            <td style="border: none; padding: 4px 0;"> &nbsp;&nbsp;&nbsp; - Pria</td>
            <td style="border: none; padding: 4px 0;">: <strong>{{ (int) $jumlah_pria }}</strong></td>

           


        </tr>

        <tr>
            <td style="border: none; padding: 4px 0;"><span style="color: red;  font-size:18px">Jumlah Koli</span></td>
            <td style="border: none; padding: 4px 0;"><span style="color: red;  font-size:18px">:</span></td>

             <td style="border: none; padding: 4px 0;">&nbsp;&nbsp;&nbsp; - Wanita</td>
            <td style="border: none; padding: 4px 0;">: <strong>{{ (int) $jumlah_wanita }}</strong></td>

            

            
        </tr>
    </table>
    

    @if($co->catatan)
        <div class="note">
            <strong>Catatan:</strong><br>
            {{ $co->catatan }}
        </div>
    @endif

    <div class="signature">
        <table>
            <tr>
                <td><strong>Pembuat</strong></td>
                <td><strong>Sekolah</strong></td>
                <td><strong>Mengetahui</strong></td>
            </tr>
            <tr>
                <td class="space">(................................)</td>
                <td class="space">(................................)</td>
                <td class="space">(................................)</td>
            </tr>
        </table>
    </div>

    <script type="text/php">
if (isset($pdf)) {
    $font = $fontMetrics->get_font("Arial", "normal");
    $size = 9;
    $px2pt = 0.75;
    $m_top_px = 15;  $m_bottom_px = 15;  $m_left_px = 20;  $m_right_px = 20;
    $m_top  = $m_top_px    * $px2pt;
    $m_bot  = $m_bottom_px * $px2pt;
    $m_left = $m_left_px   * $px2pt;
    $m_right= $m_right_px  * $px2pt;
    $page_w = $pdf->get_width();
    $page_h = $pdf->get_height();
    $content_w = $page_w - $m_left - $m_right;
    $y = $page_h - $m_bot - 10;
    $leftText = "dicetak : {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i:s') }} WIB";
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
