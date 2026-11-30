<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Pemesanan Konsumen</title>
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
            /* margin-bottom: 12px; */
            /* padding-bottom: 8px; */
            border-bottom: 1px solid #000;
        }

        .company-name {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 0px;
        }

        .company-info {
            font-size: 14px;
            /* line-height: 1.3; */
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

        /* Blok informasi umum - Simple & Clean */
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

        /* SOLUSI: Wrapper untuk detail dengan repeat header yang lebih reliable */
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

        .no_skip {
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
    </style>
</head>

<body>
    @php
        $json = '{
  "informasi_umum": {
    "cabang": "SAMARAYA",
    "toko": "SAMARAYA SURABAYA",
    "nomor_spk": "SPK-2025-00123",
    "tanggal": "2025-10-29",
    "pelanggan": "Aaf Travel Qawafi",
    "kota": "Surabaya",
    "sales": "Ria 0274",
    "catatan": "z2"
  },
  "informasi_tambahan": {
    "syarat_ketentuan_indent": "Barang indent 7-14 hari kerja, pembayaran DP minimal 30%.",
    "pajak": "ppn",
    "ongkir": "pelanggan",
    "biaya_tambahan": [
      {
        "nama": "Kemasan",
        "jumlah": 10000
      },
      {
        "nama": "Asuransi",
        "jumlah": 15000
      }
    ],
    "rekening": "BCA",
    "gambar_upload": [
      {
        "nama_file": "contoh-nota.jpg",
        "url": "https://example.com/uploads/contoh-nota.jpg"
      }
    ],
    "stempel_resmi_cop": "ya",
    "syarat_dan_ketentuan": "Barang yang sudah dipesan tidak dapat dibatalkan. Klaim maksimal 3x24 jam setelah terima.",
    "catatan_dp": "DP 30% dibayar saat pemesanan, pelunasan sebelum pengiriman."
  },
  "daftar_barang": [
    {
      "kode_barang": "TSH-001",
      "nama_barang": "T-Shirt Polos",
      "harga_asli": 50000,
      "diskon_persen": 10,
      "harga": 45000,
      "satuan": "pcs",
      "qty": 3,
      "total": 135000,
      "custom": {
        "foto_design": [
          "https://asset.samatech.id/barang/ransel-jip-custom-barang-o17dH.png",
          "https://asset.samatech.id/barang/ransel-jip-custom-barang-i44Ct.png",
          "https://asset.samatech.id/barang/ransel-jip-custom-barang-i44Ct.png"

        ],
        "spesifikasi_produk": "Warna hitam, bahan cotton 24s, sablon DTF ukuran A5."
      }
    },
    {
      "kode_barang": "JKT-002",
      "nama_barang": "Jaket Hoodie",
      "harga_asli": 250000,
      "diskon_persen": 5,
      "harga": 237500,
      "satuan": "pcs",
      "qty": 2,
      "total": 475000,
      "custom": {
        "foto_design": [
          "https://asset.samatech.id/barang/ransel-jip-custom-barang-o17dH.png"
        ],
        "spesifikasi_produk": "Warna abu-abu, bordir logo dada kiri diameter 6cm."
      }
    }
  ],
  "ringkasan": {
    "total_qty": 5,
    "subtotal": 610000,
    "biaya_tambahan_total": 25000,
    "grand_total": 635000
  },
  "metadata": {
    "dibuat_oleh": "it_samaraya",
    "generated_at": "2025-11-05T13:00:00+07:00"
  }
}';

        $data = json_decode($json, true);
        $iu = $data['informasi_umum'] ?? [];
        $it = $data['informasi_tambahan'] ?? [];
        $items = collect($data['daftar_barang'] ?? []);
        $ringkasan = $data['ringkasan'] ?? [
            'total_qty' => 0,
            'subtotal' => 0,
            'biaya_tambahan_total' => 0,
            'grand_total' => 0,
        ];

        $fmt = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $nomor = $iu['nomor_spk'] ?? '-';
        $qrText = $nomor ?: 'SPK';
    @endphp

    <!-- Header -->
    <div class="header">
        <table class="no-border">
            <tr>

                @php $perusahaan = \App\Models\Perusahaan::current(); @endphp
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
                    Surat Pemesanan Konsumen
                    <span style="font-size:18px; display:block; margin-top:2px; font-weight:normal; line-height:1.0;">
                        {{ $nomor }}
                    </span>
                </div>
            </td>
            <td style="width:33%; text-align:right; padding-right:70px;">
                <img src="data:image/png;base64, {!! base64_encode(\QrCode::format('png')->size(100)->generate($qrText)) !!}" alt="QR Code">
            </td>
        </tr>
    </table>

    <!-- Informasi Umum -->
    <div class="general-info">
        <table style="margin: 15px 0 10px; border: none;">
            <tr>
                <td style="border: none; padding: 0; font-size: 24px; width: 120px; line-height: 1.2;">Kepada</td>
                <td
                    style="border: none; padding: 0; font-size: 24px; width: 20px; text-align: center; line-height: 1.2;">
                    :</td>
                <td style="border: none; padding: 0; font-size: 28px; font-weight: bold; line-height: 1.2;">
                    &nbsp;{{ $iu['pelanggan'] ?? '-' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 0; font-size: 24px; width: 120px; line-height: 1.2;"><br></td>
                <td
                    style="border: none; padding: 0; font-size: 24px; width: 20px; text-align: center; line-height: 1.2;">
                    <br>
                </td>
                <td class="text-left"
                    style="border: none; padding: 0; font-size: 24px; font-weight: normal; line-height: 1.2;"> &nbsp; di
                    &nbsp;{{ $iu['kota'] ?? '-' }} </td>
            </tr>
        </table>
    </div>

    <br>

    {{-- <p>Lorem ipsum dolor sit amet consectetur adipisicing elit. Consequatur nostrum corporis, deserunt doloribus officia
        praesentium, aliquam modi adipisci quas ratione assumenda dolorem pariatur nihil? Dolor a delectus id quod
        explicabo?</p> --}}

    <!-- LOOP: Card per Barang -->
    @forelse($items as $i => $row)
        @php
            $fotos = $row['custom']['foto_design'] ?? [];
            $cols = 3;
            $chunks = array_chunk($fotos, $cols);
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
                            <td><strong>{{ $row['kode_barang'] ?? '—' }}</strong></td>
                            <td><strong>{{ $row['nama_barang'] ?? '—' }}</strong></td>
                            <td class="text-right"><strong>{{ $fmt($row['harga'] ?? 0) }}</strong></td>
                            <td class="text-right">{{ (int) ($row['qty'] ?? 0) }} {{ $row['satuan'] ?? 'Pcs' }}</td>
                            <td class="text-right"><strong>{{ $fmt($row['total'] ?? 0) }}</strong></td>
                        </tr>
                    </tbody>
                </table>

                <!-- Detail dengan Repeat Header (SOLUSI BARU) -->
                <div class="detail-wrapper">
                    <!-- Header yang akan repeat -->
                    <div class="detail-header">
                        <div class="detail-header-cell spec-header">Spesifikasi Produk</div>
                        <div class="detail-header-cell photo-header">Foto Desain</div>
                    </div>

                    <!-- Content -->
                    <div class="detail-content">
                        <div class="detail-content-row">
                            <div class="detail-content-cell spec-content">
                                {{ $row['custom']['spesifikasi_produk'] ?? '—' }}
                            </div>
                            <div class="detail-content-cell photo-content">
                                @if (!empty($fotos))
                                    <table class="photo-grid">
                                        @foreach ($chunks as $chunk)
                                            <tr class="photo-row">
                                                @foreach ($chunk as $f)
                                                    <td class="photo-cell">
                                                        <img src="{{ $f }}" alt="Foto Desain">
                                                    </td>
                                                @endforeach
                                                @for ($pad = 0; $pad < $cols - count($chunk); $pad++)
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
                </div>
            </div>
        </div>
    @empty
        <div class="card">
            <div class="card-body">Tidak ada barang.</div>
        </div>
    @endforelse

    <!-- Ringkasan Total -->
    @php $biaya = collect($it['biaya_tambahan'] ?? []); @endphp
    <div class="card">
        <div class="card-header">Ringkasan</div>
        <div class="card-body">

            <table>

                <thead>
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Harga</th>
                        <th>Qty</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>

                    @forelse($items as $i => $row)
                        <tr>
                            <td><strong>{{ $row['kode_barang'] ?? '—' }}</strong></td>
                            <td><strong>{{ $row['nama_barang'] ?? '—' }}</strong></td>
                            <td class="text-right"><strong>{{ $fmt($row['harga'] ?? 0) }}</strong></td>
                            <td class="text-right">{{ (int) ($row['qty'] ?? 0) }} {{ $row['satuan'] ?? 'Pcs' }}</td>
                            <td class="text-right"><strong>{{ $fmt($row['total'] ?? 0) }}</strong></td>
                        </tr>

                    @empty
                    @endforelse

                </tbody>

                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right"> <strong>Sub Total</strong></td>
                        <td class="text-right">
                            <strong>{{ $fmt($ringkasan['subtotal'] ?? $items->sum('total')) }}</strong>
                        </td>
                    </tr>
                </tfoot>
            </table>


            <table>
                <tr>
                    <td style="width:150px;">Total Qty</td>
                    <td>: <strong>{{ (int) ($ringkasan['total_qty'] ?? $items->sum('qty')) }}</strong></td>
                </tr>
                <tr>
                    <td>Subtotal</td>
                    <td>: <strong>{{ $fmt($ringkasan['subtotal'] ?? $items->sum('total')) }}</strong></td>
                </tr>
                <tr>
                    <td>Biaya Tambahan</td>
                    <td>:
                        <strong>{{ $fmt($ringkasan['biaya_tambahan_total'] ?? ($biaya->sum('jumlah') ?? 0)) }}</strong>
                    </td>
                </tr>
                <tr class="total-row">
                    <td>Grand Total</td>
                    <td>: <strong>{{ $fmt($ringkasan['grand_total'] ?? 0) }}</strong></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- S&K Paragraf -->
    <div class="card">
        <div class="card-header">Syarat & Ketentuan</div>
        <div class="card-body">
            @php
                $parts = [];
                if (!empty($it['pajak'])) {
                    $parts[] = '- Harga Sudah Termasuk Pajak ' . strtoupper($it['pajak']);
                } else {
                    $parts[] = '- Harga Belum Termasuk Pajak ';
                }

                if (!empty($it['ongkir'])) {
                    $ongkirText =
                        strtolower($it['ongkir']) === 'pelanggan' ? 'ditanggung pelanggan' : 'ditanggung penjual';
                    $parts[] = '- Ongkir ' . $ongkirText;
                }
                if (!empty($it['rekening'])) {
                    $parts[] = '- Pembayaran melalui rekening ' . $it['rekening'];
                }
                if (!empty($it['stempel_resmi_cop'])) {
                    $parts[] = '- Dokumen memerlukan stempel/COP: ' . ucfirst($it['stempel_resmi_cop']);
                }
                if (!empty($it['syarat_ketentuan_indent'])) {
                    $parts[] = '- Indent: ' . $it['syarat_ketentuan_indent'];
                }
                if (!empty($it['syarat_dan_ketentuan'])) {
                    $parts[] = '- Ketentuan: ' . $it['syarat_dan_ketentuan'];
                }
                if (!empty($it['catatan_dp'])) {
                    $parts[] = '- DP: ' . $it['catatan_dp'];
                }
                if (!empty($it['gambar_upload'])) {
                    $parts[] = '- Lampiran gambar tertera pada dokumen ini.';
                }
            @endphp
            <div class="letter-paragraph">
                <span class="lead">Dengan ini kami sampaikan ketentuan pemesanan sebagai berikut:</span>
                {!! implode('<br>', $parts) !!}
                <br>- Ketentuan lain yang belum tercantum akan disesuaikan berdasarkan kesepakatan para pihak.
            </div>

            
        </div>
    </div>

    <p class="text-right" style="font-size: 12px; font-weight:bold">* NOTE : JIKA ADA NOTE TAMBAHAN LETAKNYA DISINI</p>

    <!-- Tanda tangan -->
    <div class="no_skip">
        <br><br>
        <table class="no-border" style="width:100%; text-align:center; margin-top:30px;">
            <tr>
                <td width="33%"><strong>Sales</strong></td>

                <td width="33%"><strong><br></strong></td>
                <td width="33%"><strong>Checker & Approval</strong></td>
            </tr>
            <tr>
                <td height="70px" style="padding-top:40px;">(................................)
                    {{-- ({{ $data['metadata']['dibuat_oleh'] ?? '................................' }}) --}}
                </td>

                <td height="70px" style="padding-top:40px;"><br></td>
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
