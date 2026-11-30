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


        p.cb-pernyataan {
            font-family: 'Times New Roman', Times, serif;
            text-align: justify;
            text-indent: 48px;
            /* ± 4 tab (1 tab ≈ 12px/0.5cm), sesuaikan selera */
            font-size: 14px;
            line-height: 1.4;
            color: #1a1a1a;
            margin: 14px 0 18px;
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

        /* Tabel ketidaksesuaian barang: baris kosong untuk ditulis tangan penerima. */
        .selisih-table {
            margin: 0;
            page-break-inside: avoid;
        }

        .selisih-table th {
            padding: 4px 6px;
            font-size: 11px;
        }

        .selisih-table th.selisih-judul {
            text-align: center;
        }

        .selisih-table td {
            height: 16px;
            padding: 3px 6px;
            font-size: 11px;
        }

        .selisih-table .selisih-qty {
            width: 60px;
            text-align: center;
        }

        .selisih-table .selisih-total td {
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
                            <img src="data:image/png;base64, {!! base64_encode(\QrCode::format('png')->size(75)->margin(0)->errorCorrection('L')->generate($qrPengirimanUrl)) !!}" alt="QR Code"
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
                            <td class="label" style=" font-size: 14px;">:
                                {{ optional($sj->customerOrder)->jumlah_siswa }} <br></td>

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
                            // Satu baris per barang di order customer (Qty PO), dipasangkan dengan
                            // barang pengeluaran surat jalan ini (Qty Terkirim) lewat customer_order_barang_id.
                            // Barang terkirim yang tidak ada di order tetap ditampilkan dengan Qty PO 0.
                            $qtyInduk = static function ($item, $childrenByParent): int {
                                $childs = $childrenByParent->get($item->id) ?? collect();

                                return $childs->isNotEmpty() ? (int) $childs->sum('qty') : (int) ($item->qty ?? 0);
                            };

                            $customerOrderSj = $sj->customerOrder
                                ?? $outs->map(fn($pengeluaran) => $pengeluaran->customerOrder)->filter()->first();
                            $orderBarangs = optional($customerOrderSj)->barangs ?? collect();
                            $orderChildrenByParent = $orderBarangs->whereNotNull('parent_id')->groupBy('parent_id');
                            $keluarChildrenByParent = $allBarangs->whereNotNull('parent_id')->groupBy('parent_id');

                            $barangRows = [];
                            foreach ($orderBarangs->whereNull('parent_id')->sortBy('id') as $item) {
                                $barangRows['order-' . $item->id] = [
                                    'barang_id' => $item->barang_id,
                                    'kode_barang' => $item->barang->kode_barang ?? '',
                                    'nama_barang' => $item->barang->nama_barang ?? '',
                                    'satuan' => $item->satuan ?: $item->barang->satuan ?? '',
                                    'qty_po' => $qtyInduk($item, $orderChildrenByParent),
                                    'qty_terkirim' => 0,
                                ];
                            }

                            foreach ($allBarangs->whereNull('parent_id') as $item) {
                                $rowKey = 'order-' . $item->customer_order_barang_id;
                                if (! isset($barangRows[$rowKey])) {
                                    $rowKey = collect($barangRows)->search(fn($row) => (int) $row['barang_id'] === (int) $item->barang_id)
                                        ?: 'keluar-' . $item->barang_id;
                                }

                                $barangRows[$rowKey] ??= [
                                    'barang_id' => $item->barang_id,
                                    'kode_barang' => $item->barang->kode_barang ?? '',
                                    'nama_barang' => $item->barang->nama_barang ?? '',
                                    'satuan' => $item->satuan ?: $item->barang->satuan ?? '',
                                    'qty_po' => 0,
                                    'qty_terkirim' => 0,
                                ];
                                $barangRows[$rowKey]['qty_terkirim'] += $qtyInduk($item, $keluarChildrenByParent);
                            }

                            // Barang yang terkirim tampil lebih dulu; urutan asal di dalam tiap kelompok dipertahankan.
                            $barangRows = collect($barangRows)
                                ->sortBy(fn($row) => $row['qty_terkirim'] > 0 ? 0 : 1)
                                ->values();
                        @endphp


                        <center>
                            <h1>DATA BARANG</h1>
                        </center>


                        <table>
                            <thead>
                                <tr>
                                    <th style="width:25px;" class="text-center">No</th>
                                    <th style="width:80px;">Kode Barang</th>
                                    <th class="text-center">Nama Barang</th>
                                    <th style="width:50px;">Satuan</th>
                                    <th class="text-center" style="width:45px;">Qty PO</th>
                                    <th class="text-center" style="width:60px;">Qty Terkirim</th>
                                    <th style="width:90px;">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($barangRows as $idx => $row)
                                    <tr>
                                        <td class="text-center">{{ $idx + 1 }}</td>
                                        <td><strong>{{ $row['kode_barang'] }}</strong></td>
                                        <td><strong>{{ $row['nama_barang'] }}</strong></td>
                                        <td>{{ $row['satuan'] }}</td>
                                        <td class="text-right">{{ number_format($row['qty_po'], 0, ',', '.') }}</td>
                                        <td class="text-right"><strong>{{ number_format($row['qty_terkirim'], 0, ',', '.') }}</strong></td>
                                        <td></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center" style="padding:12px;">Tidak ada item</td>
                                    </tr>
                                @endforelse
                                @if ($barangRows->isNotEmpty())
                                    <tr>
                                        <td class="text-right" style="font-size: 22px;" colspan="3">
                                            <strong>Total Koli : {{ number_format($sj->jumlah_koli ?? 0, 0, ',', '.') }}</strong>
                                        </td>
                                        <td class="text-right"><strong>Total</strong></td>
                                        <td class="text-right">
                                            <strong>{{ number_format($barangRows->sum('qty_po'), 0, ',', '.') }}</strong>
                                        </td>
                                        <td class="text-right">
                                            <strong>{{ number_format($barangRows->sum('qty_terkirim'), 0, ',', '.') }}</strong>
                                        </td>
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
                        <td><strong>Pengirim</strong> <br><br> Tanggal, _____________________</td>
                        <td><strong>Penerima</strong> <br><br> Tanggal, _____________________</td>
                        <td><strong>Mengetahui</strong> <br><br> Tanggal, _____________________</td>
                    </tr>

                    <tr>
                        <td><br></td>
                        <td><br></td>
                        <td><br></td>
                        <td><br></td>
                    </tr>
                    <tr>
                        <td class="signature-name"><br></td>
                        <td class="signature-name">Nama : ______________________ </td>
                        <td class="signature-name">Nama : ______________________ </td>
                        <td class="signature-name">Nama : ______________________ </td>
                    </tr>
                </table>

                <p style="font-weight: bold"> <i>* Sertakan Stempel Basah</i></p>

                {{-- Tabel kosong 15 baris: penerima menulis sendiri barang lebih/kurang beserta qty-nya --}}


                <div class="halaman-baru blok-ketidaksesuaian">

                    <div class="section-title">KETIDAKSESUAIAN BARANG</div>

                    <table class="selisih-layout" width="100%" border="0" cellspacing="0" cellpadding="0">
                        <tr>
                            @foreach (['Lebih', 'Kurang'] as $jenisSelisih)
                                <td
                                    style="width:50%; {{ $loop->first ? 'padding-right:6px;' : 'padding-left:6px;' }}">
                                    <table class="selisih-table">
                                        <thead>

                                            <tr>
                                                <th class="text-center">No</th>
                                                <th class="text-center">Nama Barang</th>
                                                <th class="selisih-qty">Qty</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @for ($baris = 0; $baris < 15; $baris++)
                                                <tr>
                                                    <td width="5%" class="text-center">{{$baris+1}}</td>
                                                    <td>&nbsp;</td>
                                                    <td class="selisih-qty">&nbsp;</td>
                                                </tr>
                                            @endfor
                                            <tr class="selisih-total">
                                                <td colspan="2" class="text-center">Total Barang {{ $jenisSelisih }}</td>
                                                <td class="selisih-qty">&nbsp;</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </td>
                            @endforeach
                        </tr>
                    </table>





                    <table class="selisih-layout" width="100%" border="0" cellspacing="0" cellpadding="0"
                        style="margin-top:8px;">
                        <tr>
                            <td style="width:60%;">
                                <p style="margin:0;font-size:8px;">
                                    - Barang Sudah Diambil<br>
                                    - Barang Belum Diambil<br>
                                    <i style="font-size:8px;">
                                        <b>* Coret salah satu yang tidak sesuai</b>
                                    </i>
                                </p>
                            </td>
                            <td class="pemeriksa-block" style="width:40%;">
                                <br><br>
                                <div><strong>Pemeriksa</strong></div>
                                <div>Tanggal, ___________________</div>
                                <div style="height:60px;"></div>
                                <div>Nama : ______________________</div>
                                <div style="margin-top:4px;">Nomor HP : ___________________</div>
                                 <p style="font-weight: bold"> <i>* Sertakan Stempel Basah</i></p>
                            </td>
                        </tr>
                    </table>

                </div>


                <div class="halaman-baru blok-ketidaksesuaian">

                    <div class="section-title">TANDA TERIMA PENYESUAIAN KEKURANGAN BARANG</div>

                    <table class="selisih-layout" width="50%" border="0" cellspacing="0" cellpadding="0">
                        <tr>
                            <td style="width:50%;">
                                <table class="selisih-table">
                                    <thead>

                                        <tr>
                                            <th class="text-center">No</th>
                                            <th class="text-center">Nama Barang</th>
                                            <th class="selisih-qty">Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @for ($baris = 0; $baris < 15; $baris++)
                                            <tr>
                                                <td width="5%" class="text-center">{{$baris+1}}</td>
                                                <td>&nbsp;</td>
                                                <td class="selisih-qty">&nbsp;</td>
                                            </tr>
                                        @endfor
                                        <tr class="selisih-total">
                                            <td colspan="2" class="text-center">Total Barang </td>
                                            <td class="selisih-qty">&nbsp;</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    </table>

                     <br>


                    <p class="cb-pernyataan">Barang telah diserahkan, diterima, dan diperiksa dalam kondisi baik dan
                        lengkap, dengan
                        jenis dan jumlah yang sesuai dengan rincian sebagaimana terlampir. Sejak dokumen ini
                        ditandatangani,
                        tanggung jawab atas barang beralih kepada penerima dan barang dapat digunakan sesuai dengan
                        fungsi dan
                        kegunaannya. Demikian pernyataan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana
                        mestinya.</p>

                       
                        <br><br>






                    <table class="selisih-layout" width="100%" border="0" cellspacing="0" cellpadding="0"
                        style="margin-top:8px;">
                        <tr>
                            <td class="pemeriksa-block" style="width:40%;">
                                <div><strong>Barang Telah diterima dan diperiksa oleh</strong></div>
                                <div>Tanggal, ___________________</div>
                                <div style="height:60px;"></div>
                                <div>Nama : ______________________</div>
                                <div style="height:10px;"></div>
                                 <p style="font-weight: bold"> <i>* Sertakan Stempel Basah</i></p>
                            </td>
                            <td style="width:20%;"></td>
                            <td class="pemeriksa-block" style="width:40%;">
                                <div><strong>Pengirim</strong></div>
                                <div>Tanggal, ___________________</div>
                                <div style="height:60px;"></div>
                                <div>Nama : ______________________</div>
                                <div style="height:10px;"></div>
                                 
                            </td>
                        </tr>
                    </table>

                </div>



            </div>
        </div>
    @endif

    <p class="cb-footer">Lampiran ini untuk dikembalikan ke penyedia, Pastikan ada Tanda Tangan Kepala Sekolah dan
        Stempel Basah .</p>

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
