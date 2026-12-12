<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Serah Terima Barang</title>
    <style>
        /* Margin bawah hanya dilebarkan bila BAST lebih dari satu lembar, untuk kaki
           halaman dan kotak paraf (lihat RincianBastService::renderPdf). */
        @page {
            margin: 15px 20px {{ ($bastLebihSatuHalaman ?? false) ? '70px' : '15px' }};
        }

        /* Semua aturan discope ke .berita-acara-document supaya tidak tertimpa
           style halaman lain saat beberapa blade digabung jadi satu PDF. */
        .berita-acara-document {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12.5px;
            color: #1a1a1a;
            line-height: 1.5;
            margin: 0;
        }

        .berita-acara-document p {
            font-size: 12.5px;
        }

        .berita-acara-document .kop {
            /* border-bottom: 3px solid #7a1f2b; */
            padding-bottom: 2px;
            margin-bottom: 6px;
        }

        .berita-acara-document .kop img.kop-surat {
            display: block;
            width: 100%;
            height: auto;
        }

        .berita-acara-document .kop table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .berita-acara-document .kop td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .berita-acara-document .company-name {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .berita-acara-document .company-info {
            font-size: 11px;
            line-height: 1.3;
        }

        .berita-acara-document h1.title {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-decoration: underline;
            margin: 0px 0 4px;
        }

        .berita-acara-document p.bast-nomor {
            text-align: center;
            font-size: 12px;
            margin: 0 0 18px;
        }

        .berita-acara-document p.intro {
            text-align: justify;
            margin: 0 0 6px;
        }

        .berita-acara-document table.pihak-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 6px;
        }

        .berita-acara-document table.pihak-table td {
            border: none;
            padding: 1px 4px;
            font-size: 12.5px;
            line-height: 1.4;
            vertical-align: top;
        }

        .berita-acara-document table.pihak-table td.no-col {
            width: 18px;
        }

        .berita-acara-document table.pihak-table td.label-col {
            width: 150px;
        }

        .berita-acara-document table.pihak-table td.colon-col {
            width: 12px;
        }

        .berita-acara-document p.disebut {
            margin: 3px 0 8px;
        }

        .berita-acara-document h2.pasal {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            margin: 5px 0 5px;
        }

        .berita-acara-document p.pasal-body {
            text-align: justify;
            margin: 0 0 6px;
        }

        /* Rincian dua kolom seperti koran: kategori 1..n dibaca ke bawah kolom kiri dulu,
           lalu kolom kanan, supaya BAST muat satu lembar. */
        .berita-acara-document table.rincian {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 2px;
            font-size: 10px;
        }

        .berita-acara-document table.rincian th,
        .berita-acara-document table.rincian td {
            border: 1px solid #333;
            padding: 3px 3px;
            font-size: 10px;
            line-height: 1.25;
            vertical-align: middle;
        }

        .berita-acara-document table.rincian th {
            font-size: 9.5px;
            padding: 3px 2px;
        }

        .berita-acara-document table.rincian tr {
            page-break-inside: avoid;
        }

        .berita-acara-document table.rincian td.cek {
            font-size: 9px;
            padding: 3px 1px;
        }

        .berita-acara-document table.rincian th.jarak,
        .berita-acara-document table.rincian td.jarak,
        .berita-acara-document table.rincian td.kosong {
            border: none;
            background: #fff;
        }

        .berita-acara-document table.rincian th {
            background: #f3e9ea;
            font-weight: bold;
            text-align: center;
        }

        .berita-acara-document table.rincian td.center {
            text-align: center;
        }

        .berita-acara-document table.rincian td.item-name {
            text-align: left;
        }

        .berita-acara-document table.rincian tr.jumlah td {
            font-weight: bold;
            text-align: center;
        }

        .berita-acara-document p.catatan {
            font-style: italic;
            font-size: 10.5px;
            margin: 4px 0 0;
        }

        .berita-acara-document p.closing {
            text-align: justify;
            margin: 8px 0 6px;
        }

        /* Pasal 2 sampai tanda tangan tidak boleh terpisah halaman. */
        .berita-acara-document .penutup {
            page-break-inside: avoid;
        }

        .berita-acara-document table.signature-block {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 0;
        }

        .berita-acara-document table.signature-block td {
            border: none;
            width: 50%;
            text-align: center;
            font-size: 12.5px;
            vertical-align: top;
            padding: 0 10px;
        }

        .berita-acara-document .sig-space {
            height: 40px;
        }

        .berita-acara-document .sig-name {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }

        .berita-acara-document .muted {
            color: #666;
        }
    </style>
</head>

<body>

    @if (!($onlyPengeluarans ?? false))
        <div class="berita-acara-document">
            @php
                $perusahaan = \App\Models\Perusahaan::current();
                $namaSekolah = $sj->customer->nama_customer ?? '-';

                $noHpSekolah = $sj->customer->no_wa_kepala_sekolah ?? '-';
                $nipKepalaSekolah = $sj->customer->nip_kepala_sekolah ?? '-';


                

                $alamatSekolah = $sj->customer->alamat ?? '...........................................';
                $namaKepalaSekolah = $sj->nama_kepala_sekolah ?: (optional($sj->customer)->nama_kepala_sekolah ?: '...........................................');
                $nomorSuratJalan = $sj->nomor_surat_jalan ?? '-';

                // Rincian per kategori barang yang dipesan (lihat RincianBastService).
                $rincianBast = $rincianBast ?? app(\App\Services\RincianBastService::class)->dariOrder(
                    $sj->relationLoaded('customerOrder') ? $sj->customerOrder : null
                );
                $barisRincian = max(count($rincianBast['kiri']), count($rincianBast['kanan']));
                $satuanTotal = $rincianBast['satuan_total'] === '' ? '' : ' ' . $rincianBast['satuan_total'];
                // Hasil Pemeriksaan: srg hanya Status (Baik / Rusak), proyek lain Jumlah dan Ukuran.
                $periksaStatus = $rincianBast['periksa_status'];
                $kolomPerSisi = $periksaStatus ? 4 : 5;
                $kolomTabel = $kolomPerSisi * 2 + 1;
                $identitasBast = collect(['BAST', $sj->nomor_surat_jalan, $namaSekolah])
                    ->filter(fn ($teks) => trim((string) $teks) !== '' && $teks !== '-')
                    ->implode(' - ');

                // Kop surat, telepon, dan penanda tangan diatur di halaman Setting Perusahaan.
                $kopSurat = \App\Models\Setting::kopSuratDataUri();
                $teleponPerusahaan = \App\Models\Setting::companyPhone();
                $alamatPerusahaan = $perusahaan->alamat ?: '...........................................';
                $namaPenandaTangan = \App\Models\Setting::signerName() ?: '...........................................';
                $jabatanPenandaTangan = \App\Models\Setting::signerTitle() ?: '...........................................';
                $nomorKontrak = \App\Models\Setting::contractNumber() ?: '...........................................';
            @endphp

            <div class="kop">
                @if ($kopSurat)
                    <img class="kop-surat" src="{{ $kopSurat }}" alt="{{ $perusahaan->nama_perusahaan }}">
                    <hr>
                @else
                    <table>
                        <tr>
                            <td>
                                <div class="company-name">{{ $perusahaan->nama_perusahaan }}</div>
                                @if ($perusahaan->alamat)
                                    <div class="company-info">{{ $perusahaan->alamat }}</div>
                                @endif
                                @if ($teleponPerusahaan)
                                    <div class="company-info">Telp. {{ $teleponPerusahaan }}</div>
                                @endif
                            </td>
                        </tr>
                    </table>
                    <hr>
                @endif
            </div>

            <h1 class="title">BERITA ACARA SERAH TERIMA BARANG</h1>

            <p class="intro">
                Pada hari ini &#8230;&#8230;&#8230;&#8230; tanggal &#8230;&#8230;&#8230;&#8230; bulan
                &#8230;&#8230;&#8230;&#8230; Tahun Dua Ribu Dua Puluh Enam, kami para pihak yang bertandatangan
                dibawah ini&nbsp;:
            </p>

            <table class="pihak-table">
                <tr>
                    <td class="no-col" align="right">1).</td>
                    <td class="label-col">Nama</td>
                    <td class="colon-col">:</td>
                    <td>{{ $namaPenandaTangan }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>Jabatan</td>
                    <td>:</td>
                    <td>{{ $jabatanPenandaTangan }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>Alamat</td>
                    <td>:</td>
                    <td>{{ $alamatPerusahaan }}</td>
                </tr>
            

                <tr>
                    <td></td>
                    <td colspan="3"><p class="disebut">Selanjutnya disebut sebagai <strong>PIHAK KESATU</strong>.</p></td>
                </tr>
                
                <tr>
                    <td class="no-col" align="right">2).</td>
                    <td>Nama</td>
                    <td>:</td>
                    <td>{{ $namaKepalaSekolah }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>NIP</td>
                    <td>:</td>
                    <td>{{$nipKepalaSekolah}}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>Jabatan</td>
                    <td>:</td>
                    <td>Kepala Sekolah</td>
                </tr>
                <tr>
                    <td></td>
                    <td>Satuan Pendidikan</td>
                    <td>:</td>
                    <td>{{$namaSekolah}}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>Alamat</td>
                    <td>:</td>
                    <td>{{ $alamatSekolah }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td>No Handphone</td>
                    <td>:</td>
                    <td>{{ $noHpSekolah }}</td>
                </tr>

                <tr>
                    <td></td>
                    <td colspan="3"><p class="disebut">Selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong>.</p></td>
                </tr>
            </table>
            

            <h2 class="pasal"><u>Pasal 1</u></h2>
            <p class="pasal-body">
                PIHAK KESATU telah menyerahkan barang kepada PIHAK KEDUA dan PIHAK KEDUA telah menerima dan
                memeriksa barang tersebut dari PIHAK KESATU dalam kondisi Baik dan Lengkap, berdasarkan Kontrak
                nomor&nbsp;: <strong>{{ $nomorKontrak }}</strong>, dengan rincian barang.
            </p>

            <table class="rincian">
                <thead>
                    <tr>
                        @foreach (['kiri', 'kanan'] as $sisi)
                            @if ($sisi === 'kanan')
                                <th rowspan="2" class="jarak" style="width:2%"></th>
                            @endif
                            @if ($periksaStatus)
                                <th rowspan="2" style="width:4%">No.</th>
                                <th rowspan="2" style="width:22%">Spesifikasi</th>
                                <th rowspan="2" style="width:8%">Jumlah</th>
                                <th>Hasil Pemeriksaan</th>
                            @else
                                <th rowspan="2" style="width:4%">No.</th>
                                <th rowspan="2" style="width:15.5%">Spesifikasi</th>
                                <th rowspan="2" style="width:6%">Jumlah</th>
                                <th colspan="2">Hasil Pemeriksaan</th>
                            @endif
                        @endforeach
                    </tr>
                    <tr>
                        @foreach (['kiri', 'kanan'] as $sisi)
                            @if ($periksaStatus)
                                <th style="width:14.5%">Status</th>
                            @else
                                <th style="width:11.5%">Jumlah</th>
                                <th style="width:11.5%">Ukuran</th>
                            @endif
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @for ($r = 0; $r < $barisRincian; $r++)
                        <tr>
                            @foreach (['kiri', 'kanan'] as $sisi)
                                @if ($sisi === 'kanan')
                                    <td class="jarak"></td>
                                @endif
                                @php $kategori = $rincianBast[$sisi][$r] ?? null; @endphp
                                @if ($kategori)
                                    <td class="center">{{ $kategori['no'] }}.</td>
                                    <td class="item-name">{{ $kategori['nama'] }}</td>
                                    <td class="center">{{ number_format($kategori['qty'], 0, ',', '.') }}</td>
                                    @if ($periksaStatus)
                                        <td class="center cek">Baik / Rusak</td>
                                    @else
                                        <td class="center cek">Sesuai / Tidak Sesuai</td>
                                        <td class="center cek">{{ $kategori['berukuran'] ? 'Sesuai / Tidak Sesuai' : '-' }}</td>
                                    @endif
                                @else
                                    <td class="kosong" colspan="{{ $kolomPerSisi }}"></td>
                                @endif
                            @endforeach
                        </tr>
                    @endfor
                    @if ($rincianBast['jumlah_baris'] === 0)
                        <tr>
                            <td class="center" colspan="{{ $kolomTabel }}">Belum ada barang yang dipesan.</td>
                        </tr>
                    @endif
                    <tr class="jumlah" style="page-break-before: avoid;">
                        <td colspan="{{ $kolomTabel }}">
                            Jumlah seluruh barang: {{ number_format($rincianBast['total'], 0, ',', '.') }}{{ $satuanTotal }}
                            ({{ $rincianBast['jumlah_baris'] }} {{ $rincianBast['sebutan_baris'] }})
                        </td>
                    </tr>
                </tbody>
            </table>
            <p class="catatan">Catatan: *Coret sesuai hasil pemeriksaan barang.</p>

            <div class="penutup">
            <h2 class="pasal"><u>Pasal 2</u></h2>
            <p class="pasal-body">
                Sejak Berita Acara Serah Terima ini ditanda tangani, maka PIHAK KEDUA bertanggung jawab atas
                barang yang telah diterima, dan PIHAK KEDUA dapat memanfaatkan dengan sebaik-baiknya, sesuai
                dengan fungsi dan kegunaannya.
            </p>
            <p class="closing">
                Demikianlah berita acara serah terima ini dibuat oleh kedua belah pihak, untuk dipergunakan
                sebagaimana mestinya.
            </p>

            <table class="signature-block">
                <tr>
                    <td>PIHAK KEDUA,</td>
                    <td>PIHAK KESATU,</td>
                </tr>
                <tr>
                    <td></td>
                    <td>{{ $perusahaan->nama_perusahaan }}</td>
                </tr>
                <tr>
                    <td class="sig-space"></td>
                    <td class="sig-space"></td>
                </tr>
                <tr>
                    <td class="sig-name">{{ $namaKepalaSekolah }}</td>
                    <td class="sig-name">{{ $namaPenandaTangan }}</td>
                </tr>
                <tr>
                    <td>NIP. {{$nipKepalaSekolah}}</td>
                    <td>{{ $jabatanPenandaTangan }}</td>
                </tr>
            </table>
            </div>
        </div>

        <script type="text/php">
if (isset($pdf)) {
    $identitas = {!! var_export($identitasBast, true) !!};

    $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($identitas) {
        // Satu lembar (yang normal): tanpa kaki halaman.
        if ($pageCount <= 1) {
            return;
        }

        $font = $fontMetrics->get_font("Arial", "normal");
        $bold = $fontMetrics->get_font("Arial", "bold");
        $size = 8;
        $left = 20 * 0.75;
        $right = $canvas->get_width() - 20 * 0.75;
        $abu = [0.35, 0.35, 0.35];

        // Garis tipis, identitas dokumen, dan nomor halaman.
        $yText = $canvas->get_height() - 18;
        $canvas->line($left, $yText - 4, $right, $yText - 4, $abu, 0.4);
        $canvas->text($left, $yText, $identitas, $font, $size, $abu);
        $hal = "Halaman " . $pageNumber . " dari " . $pageCount;
        $canvas->text($right - $fontMetrics->get_text_width($hal, $bold, $size), $yText, $hal, $bold, $size, [0, 0, 0]);

        // Kotak paraf kedua pihak di setiap halaman kecuali halaman tanda tangan (terakhir).
        if ($pageNumber < $pageCount) {
            $kotakW = 46;
            $kotakH = 22;
            $yKotak = $yText - 8 - $kotakH;
            $x2 = $right - $kotakW;
            $x1 = $x2 - 8 - $kotakW;
            $canvas->rectangle($x1, $yKotak, $kotakW, $kotakH, [0, 0, 0], 0.5);
            $canvas->rectangle($x2, $yKotak, $kotakW, $kotakH, [0, 0, 0], 0.5);
            $canvas->text($x1 + 3, $yKotak + 2, "Pihak I", $font, 6, $abu);
            $canvas->text($x2 + 3, $yKotak + 2, "Pihak II", $font, 6, $abu);
            $label = "Paraf:";
            $canvas->text($x1 - 6 - $fontMetrics->get_text_width($label, $font, $size), $yKotak + 8, $label, $font, $size, [0, 0, 0]);
        }
    });
}
</script>
    @endif

</body>

</html>
