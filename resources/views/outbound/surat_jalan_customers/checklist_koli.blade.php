<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checklist Koli</title>
    <style>
        .checklist-koli-document {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12px;
            color: #1a1a1a;
            line-height: 1.4;
        }

        .checklist-koli-document .ck-kop {
            border-bottom: 3px solid #7a1f2b;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .checklist-koli-document .ck-kop table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .checklist-koli-document .ck-kop td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .checklist-koli-document .ck-company-name {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .checklist-koli-document .ck-company-info {
            font-size: 11px;
            line-height: 1.3;
        }

        .checklist-koli-document h1.ck-title {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-decoration: underline;
            margin: 4px 0 8px;
        }

        .checklist-koli-document table.ck-info {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 10px;
        }

        .checklist-koli-document table.ck-info td {
            border: none;
            padding: 1px 4px;
            font-size: 12px;
            vertical-align: top;
        }

        .checklist-koli-document table.ck-info td.ck-label {
            width: 110px;
        }

        .checklist-koli-document table.ck-info td.ck-colon {
            width: 10px;
        }

        .checklist-koli-document .ck-kategori {
            page-break-inside: avoid;
            margin-bottom: 10px;
        }

        .checklist-koli-document table.ck-head {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .checklist-koli-document table.ck-head td {
            border: 1px solid #333;
            padding: 4px 6px;
            font-size: 11.5px;
            font-weight: bold;
            background: #eadfe0;
            vertical-align: middle;
        }

        .checklist-koli-document table.ck-head td.ck-nama {
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .checklist-koli-document table.ck-head td.ck-koli {
            width: 110px;
            text-align: center;
        }

        .checklist-koli-document table.ck-grid {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            table-layout: fixed;
        }

        .checklist-koli-document table.ck-grid td {
            border: 1px solid #333;
            height: 22px;
            padding: 2px 1px;
            font-size: 10px;
            text-align: center;
            vertical-align: middle;
        }

        .checklist-koli-document table.ck-grid td.ck-kosong {
            border: none;
            background: none;
        }

        .checklist-koli-document p.ck-catatan {
            font-style: italic;
            font-size: 10.5px;
            margin: 6px 0 0;
        }

        .checklist-koli-document .ck-empty-state {
            font-size: 11.5px;
            font-style: italic;
        }

        .checklist-koli-document table.ck-signature {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }

        .checklist-koli-document table.ck-signature td {
            border: none;
            width: 50%;
            text-align: center;
            font-size: 12px;
            vertical-align: top;
            padding: 0 10px;
        }

        .checklist-koli-document .ck-sig-space {
            height: 45px;
        }

        .checklist-koli-document .ck-sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <div class="checklist-koli-document">
        @php
            $perusahaan = \App\Models\Perusahaan::current();
            $breakdown = collect($rincianKoliBreakdown ?? []);
            $totalKoli = (int) ($sj->jumlah_koli ?? 0);
            $namaSekolah = $sj->customer->nama_customer ?? ($sj->nama_customer ?: '-');
            $namaKepalaSekolah =
                $sj->nama_kepala_sekolah ?:
                (optional($sj->customer)->nama_kepala_sekolah ?: '...........................................');
            $kotakPerBaris = 25;
        @endphp

        <div class="ck-kop">
            <table>
                <tr>
                    <td style="width:75px;"><br></td>
                    <td>
                        <div class="ck-company-name">{{ $perusahaan->nama_perusahaan }}</div>
                        <div class="ck-company-info">{{ $perusahaan->alamat }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <h1 class="ck-title">CHECKLIST KOLI</h1>

        <table class="ck-info">
            <tr>
                <td class="ck-label">No. Surat Jalan</td>
                <td class="ck-colon">:</td>
                <td>{{ $sj->nomor_surat_jalan ?? '-' }}</td>
                <td class="ck-label">Tanggal</td>
                <td class="ck-colon">:</td>
                <td>{{ $sj->tanggal_indonesia ?: optional($sj->tanggal)->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td class="ck-label">Nama Sekolah</td>
                <td class="ck-colon">:</td>
                <td>{{ $namaSekolah }}</td>
                <td class="ck-label">Total Koli</td>
                <td class="ck-colon">:</td>
                <td>{{ number_format($totalKoli, 0, ',', '.') }} Koli</td>
            </tr>
        </table>

        @forelse ($breakdown as $kategoriLabel => $jumlahKoli)
            @php
                $jumlahKoli = (int) $jumlahKoli;
                // Kotak dibagi rata: cari jumlah baris minimal, lalu sebar merata
                // (mis. 26 koli jadi 2 baris x 13 kotak, bukan 25 + 1).
                $jumlahBaris = (int) ceil($jumlahKoli / $kotakPerBaris);
                $perBaris = $jumlahBaris > 0 ? (int) ceil($jumlahKoli / $jumlahBaris) : 0;
                $barisKotak = $perBaris > 0 ? array_chunk(range(1, $jumlahKoli), $perBaris) : [];
                $lebarKotak = $perBaris > 0 ? round(100 / $perBaris, 4) : 0;
            @endphp
            <div class="ck-kategori">
                <table class="ck-head">
                    <tr>
                        <td class="ck-nama">{{ $kategoriLabel }}</td>
                        <td class="ck-koli">{{ number_format($jumlahKoli, 0, ',', '.') }} Koli</td>
                    </tr>
                </table>
                @if ($barisKotak)
                    <table class="ck-grid">
                        @foreach ($barisKotak as $baris)
                            <tr>
                                @foreach ($baris as $nomorKoli)
                                    <td style="width:{{ $lebarKotak }}%">{{ $nomorKoli }}</td>
                                @endforeach
                                @for ($i = count($baris); $i < $perBaris; $i++)
                                    <td class="ck-kosong" style="width:{{ $lebarKotak }}%"></td>
                                @endfor
                            </tr>
                        @endforeach
                    </table>
                @endif
            </div>
        @empty
            <p class="ck-empty-state">Tidak ada rincian koli per kategori barang.</p>
        @endforelse

        <p class="ck-catatan">Catatan: *Beri tanda centang (&#10003;) pada nomor koli yang sudah diterima.</p>

        <table class="ck-signature">
            <tr>
                <td>Diperiksa Oleh,</td>
                <td>Diserahkan Oleh,</td>
            </tr>
            <tr>
                <td class="ck-sig-space"></td>
                <td class="ck-sig-space"></td>
            </tr>
            <tr>
                <td class="ck-sig-name">{{ $namaKepalaSekolah }}</td>
                <td class="ck-sig-name">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>
            </tr>
            <tr>
                <td>Kepala Sekolah</td>
                <td>Petugas Pengirim</td>
            </tr>
        </table>
    </div>

</body>

</html>
