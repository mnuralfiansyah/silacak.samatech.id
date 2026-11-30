<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan Customer</title>
    <style>
        @page {
            /* Margin bawah dilebihkan sebagai ruang footer tetap di setiap halaman. */
            margin: 15px 20px 45px;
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

        .selisih-layout,
        .selisih-layout>tbody>tr,
        .selisih-layout>tbody>tr>td {
            border: none !important;
            page-break-inside: avoid;
        }

        .selisih-layout {
            margin-top: 12px;
        }

        .selisih-layout>tbody>tr>td {
            padding: 0;
            vertical-align: top;
        }

        /* Kotak isian bebas: penerima menulis sendiri, tidak dipaksa sejumlah baris tertentu. */
        .isian-box {
            border: 1px solid #000;
            page-break-inside: avoid;
        }

        .isian-box .isian-judul {
            background: #ddd2d2;
            border-bottom: 1px solid #000;
            padding: 4px 6px;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
        }

        .isian-box .isian-area {
            padding: 6px;
        }

        .isian-box .isian-total {
            border-top: 1px solid #000;
            padding: 4px 6px;
            font-size: 11px;
            font-weight: bold;
        }

        .section-title {
            margin-top: 12px;
            font-size: 18px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
        }

        .pemeriksa-block {
            page-break-inside: avoid;
            text-align: center;
            font-size: 12px;
        }
        
        .halaman-baru {
    page-break-before: always;
}

/* jaga-jaga supaya isinya tidak terpotong lagi */
.blok-ketidaksesuaian {
    page-break-inside: avoid;
}
    </style>
    <style>
        .muted {
            color: #666;
        }

        /* position: fixed membuat dompdf mencetak footer ini di setiap halaman. */
        p.cb-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -18px;
            margin: 0;
            padding-top: 4px;
            padding-right: 60px;
            border-top: 1px solid #000;
            text-align: right;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            font-style: italic;
            color: #000;
        }
    </style>
</head>

<body>


    @if (!($onlyPengeluarans ?? false))
        <div class="surat-jalan-document" style="">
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
                                Surat Jalan <br> & Tanda Terima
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
                            @php
                                // QR mengarah ke form pengiriman kurir. Host diambil dari APP_URL,
                                // bukan dari request, supaya tetap benar walau PDF dibuka admin
                                // dari alamat lain (misalnya 127.0.0.1).
                                $qrPengirimanUrl = rtrim(config('app.url'), '/') . '/pengiriman/' . $sj->id . '/edit';
                            @endphp
                            <img src="data:image/png;base64, {!! base64_encode(
                                \QrCode::format('png')->size(130)->margin(0)->errorCorrection('L')->generate($qrPengirimanUrl),
                            ) !!}" alt="QR Code"
                                style="display: block; margin-left: auto;">
                            <span
                                style="display: block; font-size: 9px; line-height: 1.2; margin-top: 3px; color: #333;">
                                Scan untuk konfirmasi pengiriman<br>
                                {{ $sj->nomor_surat_jalan ?? '-' }}
                            </span>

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
                            <td>: {{ optional($sj->customerOrder)->nomor ?? ($sj->nomor_pengeluaran_barang ?? '-') }}
                            </td>

                        </tr>

                        {{-- <td class="label" style=" font-size: 14px;">Kurir</td> --}}
                        {{-- <td>: {{ $sj->nama_kurir ?? (optional($sj->kurir)->nama_kurir ?? '-') }}</td> --}}


                        <tr>
                            <td style="font-size: 14px;" class="label">No. HP</td>
                            <td style="font-size: 14px;">: {{ $sj->customer->no_wa_kepala_sekolah ?? '' }}

                            </td>

                            <td class="label" style="font-size: 14px;">Koli</td>
                            <td>: {{ (int) ($sj->jumlah_koli ?? 0) }}</td>
                        </tr>

                        <tr>
                            <td style=" font-size: 14px;" class="label">Kecamatan</td>
                            <td style=" font-size: 14px;"> :
                                {{ optional(optional($sj->customer)->kecamatan)->nama_kecamatan ?? '-' }}
                            </td>
                            <td class="label" style=" font-size: 14px;">Jumlah Siswa </td>
                            <td class="label" style=" font-size: 14px;">: {{optional($sj->customerOrder)->jumlah_siswa}} <br></td>

                        </tr>
                        <tr>
                            <td style="font-size: 14px;" class="label" valign="top">Alamat</td>
                            <td style="font-size: 14px; padding-left: 10px; text-indent: -10px;" valign="top">:
                                {{ $sj->customer->alamat ?? '' }}</td>
                            <td class="label" style="font-size: 14px;" valign="top">Rincian Koli</td>
                            <td style="text-align: justify; padding-left: 10px; text-indent: -10px;" valign="top">:
                                {!! nl2br($sj->rincian_koli) ?? '-' !!}</td>
                        </tr>

                        <tr>
                            <td style="font-size: 14px;" class="label" valign="top">Catatan</td>
                            <td colspan="3" style="font-size: 14px; padding-left: 10px; text-indent: -10px;"
                                valign="top">: {{ $sj->catatan ?? '' }}</td>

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


                        <center><h1>DATA BARANG</h1></center>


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
                                            <td style="padding-left:20px;">&raquo; {{ $ch->barang->kode_barang ?? '' }}
                                            </td>
                                            <td>{{ $ch->barang->nama_barang ?? '' }}</td>
                                            @if ($hasAnyVariant)
                                                <td>{{ $varLabel }}</td>
                                            @endif
                                            <td class="text-right">{{ (int) ($ch->qty ?? 0) }}</td>
                                            <td>{{ $ch->satuan ?? ($item->satuan ?? ($item->barang->satuan ?? '')) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="{{ $colTotal }}" class="text-center" style="padding:12px;">
                                            Tidak ada
                                            item</td>
                                    </tr>
                                @endforelse
                                @if ($parents->isNotEmpty())
                                    <tr>


                                        <td class="text-right" style="font-size: 22px;" colspan="3"> <strong>Total
                                                Koli : </strong>
                                            <strong>{{ number_format($sj->jumlah_koli, 0, ',', '.') }}</strong></td>
                                        {{-- <td class="text-right"></td> --}}

                                        <td class="text-right">

                                        </td>
                                        <td class="text-right"> <strong>Total Qty : </strong>
                                            <strong>{{ number_format($totalQty, 0, ',', '.') }}</strong></td>
                                        <td></td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>

                        @if (isset($rincianKoliBreakdown) && $rincianKoliBreakdown->isNotEmpty())
                            <table style="margin-top:10px;">
                                <tbody>
                                    <tr>
                                        <td><strong>TOTAL KOLI =
                                                {{ number_format($sj->jumlah_koli ?? 0, 0, ',', '.') }}</strong></td>
                                        <td style="width:90px;"></td>
                                        <td style="width:80px;"></td>
                                    </tr>
                                    @foreach ($rincianKoliBreakdown as $kategoriLabel => $koliCount)
                                        <tr>
                                            <td style="font-size: 20px;font-weight:bold">{{ $kategoriLabel }}</td>
                                            <td class="text-center" style="font-size: 14px;">{{ $koliCount }}</td>
                                            <td>Koli</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    @else
                        <div class="muted" style="margin-top:8px;">Pengeluaran terkait tidak ditemukan.</div>
                    @endif
                </div>

                <table class="signature-table" width="100%" border="0" cellspacing="0" cellpadding="0">
                    <tr>
                        <td><br></td>
                        <td><strong>Pengirim</strong></td>
                        <td><strong>Penerima</strong></td>
                        <td><strong>Mengetahui</strong></td>
                    </tr>
                    <tr>
                        <td class="signature-name"><br></td>
                        <td class="signature-name">(................................)</td>
                        <td class="signature-name">(................................)</td>
                        <td class="signature-name">(................................)</td>
                    </tr>
                </table>

                {{-- Isian bebas: penerima menulis barang lebih/kurang seperlunya, tanpa dibatasi jumlah baris --}}
                
                
                <div class="halaman-baru blok-ketidaksesuaian">
                    
                    <div class="section-title">KETIDAKSESUAIAN BARANG</div>

                <table class="selisih-layout" width="100%" border="0" cellspacing="0" cellpadding="0">
                    <tr>
                        <td style="width:50%; padding-right:6px;">
                            <div class="isian-box">
                                <div class="isian-judul">BARANG LEBIH</div>
                                <div class="isian-area" style="height:270px;"></div>
                                <div class="isian-total">Total Barang Lebih : ______________</div>
                            </div>
                        </td>
                        <td style="width:50%; padding-left:6px;">
                            <div class="isian-box">
                                <div class="isian-judul">BARANG KURANG</div>
                                <div class="isian-area" style="height:270px;"></div>
                                <div class="isian-total">Total Barang Kurang : ______________</div>
                            </div>
                        </td>
                    </tr>
                </table>

                

                <table class="selisih-layout" width="100%" border="0" cellspacing="0" cellpadding="0"
                    style="margin-top:8px;">
                    <tr>
                        <td style="width:60%;"></td>
                        <td class="pemeriksa-block" style="width:40%;">
                            <div><strong>Pemeriksa</strong></div>
                            <div style="height:42px;"></div>
                            <div>(................................)</div>
                            <div style="margin-top:4px;">Nomor HP : ...........................</div>
                        </td>
                    </tr>
                </table>
                    
                    </div>


                
            </div>
        </div>
    @endif

    <p class="cb-footer">Lampiran ini untuk dikembalikan ke penyedia, Pastikan ada Tanda Tangan Kepala Sekolah dan Stempel Basah .</p>

    {{-- Nomor halaman dicetak dompdf per dokumen ini sendiri, rata tengah di bawah garis footer. --}}
    <script type="text/php">
if (isset($pdf)) {
    $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
        $font = $fontMetrics->get_font("Arial", "normal");
        $size = 9;
        $text = "Halaman " . $pageNumber . " dari " . $pageCount;
        $width = $fontMetrics->get_text_width($text, $font, $size);
        $x = ($canvas->get_width() - $width) / 2;
        $y = $canvas->get_height() - 22;

        $canvas->text($x, $y, $text, $font, $size, [0, 0, 0]);
    });
}
</script>

</body>

</html>
