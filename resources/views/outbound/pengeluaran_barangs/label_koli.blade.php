<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Koli</title>
    <style>
        @page {
            margin: 0;
            size: 100mm 100mm;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html, body {
            font-family: "Arial Black", Arial, Helvetica, sans-serif;
        }

        .label {
            width: 100mm;
            height: 100mm;
            display: table;
            page-break-after: always;
        }

        .label:last-child {
            page-break-after: auto;
        }

        .label-inner {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
            width: 100mm;
        }

        .qr-img {
            display: block;
            image-rendering: pixelated;
            width: 15mm;
            height: 15mm;
            margin: 0 auto 2mm auto;
        }

        .nomor-header {
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 2mm;
        }


        .nomor {
            font-family: "Arial Black", Arial, Helvetica, sans-serif;
            font-size: 18pt;
            font-weight: bold;
            letter-spacing: 1px;
            line-height: 1.25;
        }
        .nomor-kategori {
            font-family: "Arial Black", Arial, Helvetica, sans-serif;
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 1px;
            line-height: 1.25;
        }
    </style>
</head>
<body>
    @foreach ($qrs as $qr)
    <div class="label">
        <div class="label-inner">
            <br>
            <div class="nomor-header">LABEL KOLI</div>
            <img src="{{ $qr->qr }}" class="qr-img">
            <p class="nomor-kategori"> {{ $kategori_barang }} </p>

            <span style="font-size: 80px; font-weight:bold">{{ $qr->urutan }}/{{ $out->jumlah_koli }}</span>
            <div class="nomor">
                {{ $out->customer->nama_customer }}
                
            </div>

            
        </div>
    </div>
    @endforeach
</body>
</html>