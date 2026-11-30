<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara Serah Terima Barang</title>
    <style>
        @page {
            margin: 15px 20px;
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
            padding-bottom: 8px;
            margin-bottom: 10px;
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
            margin: 0 0 12px;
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
            margin: 2px 0 14px;
        }

        .berita-acara-document h2.pasal {
            font-size: 13px;
            font-weight: bold;
            text-align: center;
            margin: 5px 0 5px;
        }

        .berita-acara-document p.pasal-body {
            text-align: justify;
            margin: 0 0 12px;
        }

        .berita-acara-document table.rincian {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 4px;
            font-size: 11.5px;
        }

        .berita-acara-document table.rincian th,
        .berita-acara-document table.rincian td {
            border: 1px solid #333;
            padding: 6px 8px;
            font-size: 11.5px;
            vertical-align: middle;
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
            margin: 16px 0 26px;
        }

        .berita-acara-document table.signature-block {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0 0;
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

                $jumlahSeragam = (int) ($rincianBarangKategori['seragam'] ?? 0);
                $jumlahTas = (int) ($rincianBarangKategori['tas'] ?? 0);
                $jumlahSepatu = (int) ($rincianBarangKategori['sepatu'] ?? 0);
                $jumlahTotalBarang = $jumlahSeragam + $jumlahTas + $jumlahSepatu;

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
                    <td colspan="3"><p class="disebut"> <br>Selanjutnya disebut sebagai <strong>PIHAK KESATU</strong>. <br> </p></td>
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
                    <td colspan="3"><br><p class="disebut">Selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong>.</p></td>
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
                        <th rowspan="2" style="width:6%">No.</th>
                        <th rowspan="2" style="width:34%">Spesifikasi</th>
                        <th rowspan="2" style="width:12%">Paket</th>
                        <th colspan="2">Hasil Pemeriksaan Barang</th>
                    </tr>
                    <tr>
                        <th>Jumlah</th>
                        <th>Ukuran</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="center">1.</td>
                        <td class="item-name">Seragam Nasional beserta Atribut (Topi/Jilbab, Ikat Pinggang, Dasi,
                            Kaos Kaki)</td>
                        <td class="center">{{ number_format($jumlahSeragam, 0, ',', '.') }}</td>
                        <td class="center">Sesuai / Tidak Sesuai</td>
                        <td class="center">Sesuai / Tidak Sesuai</td>
                    </tr>
                    <tr>
                        <td class="center">2.</td>
                        <td class="item-name">Tas Sekolah</td>
                        <td class="center">{{ number_format($jumlahTas, 0, ',', '.') }}</td>
                        <td class="center">Sesuai / Tidak Sesuai</td>
                        <td class="center">Sesuai / Tidak Sesuai</td>
                    </tr>
                    <tr>
                        <td class="center">3.</td>
                        <td class="item-name">Sepatu</td>
                        <td class="center">{{ number_format($jumlahSepatu, 0, ',', '.') }}</td>
                        <td class="center">Sesuai / Tidak Sesuai</td>
                        <td class="center">Sesuai / Tidak Sesuai</td>
                    </tr>
                    <tr class="jumlah">
                        <td colspan="2">Jumlah</td>
                        <td>{{ number_format($jumlahTotalBarang, 0, ',', '.') }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tbody>
            </table>
            <p class="catatan">Catatan: *Coret sesuai hasil pemeriksaan barang.</p>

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

        <script type="text/php">
if (isset($pdf)) {
    $pengeluaranPageCount = {{ (int) ($pengeluaranPageCount ?? 0) }};
    $printedAt = "";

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

        $rightText = "";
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
