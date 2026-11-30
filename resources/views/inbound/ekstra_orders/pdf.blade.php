<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order PDF</title>
    <style>
        @page { margin: 20px 24px; }
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size: 12px; color: #222; }
        .header, .footer { width: 100%; }
        .header { margin-bottom: 10px; }
        .title { font-size: 18px; font-weight: bold; margin-bottom: 6px; }
        .muted { color: #666; }
        .row { display: table; width: 100%; table-layout: fixed; }
        .col { display: table-cell; vertical-align: top; }
        .col-6 { width: 50%; }
        .block { border: 1px solid #ccc; padding: 8px; border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #bbb; padding: 6px 8px; }
        th { background: #f2f2f2; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mb-8 { margin-bottom: 8px; }
        .mb-12 { margin-bottom: 12px; }
        .mb-16 { margin-bottom: 16px; }
        .small { font-size: 11px; }
        .images { margin-top: 8px; page-break-inside: avoid; }
        .images-title { display:block; font-weight:bold; margin-bottom: 8px; }
        .thumb { display: inline-block; vertical-align: top; width: 31%; margin: 1%; border: 1px solid #ddd; }
        .thumb img { display:block; width: 100%; height: 120px; object-fit: cover; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Purchase Order</div>
        <div class="small muted">Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
    </div>

    <div class="row mb-12">
        <div class="col col-6">
            <div class="block">
                <strong>Informasi PO</strong>
                <table class="small" style="margin-top:6px; border:0; width:100%">
                    <tr><td style="border:0;width:140px;">Nomor</td><td style="border:0;">: {{ $po->nomor ?? '-' }}</td></tr>
                    <tr><td style="border:0;">Tanggal</td><td style="border:0;">: {{ optional($po->tanggal)->format('d/m/Y') }}</td></tr>
                    @if($po->tanggal_deadline)
                    <tr><td style="border:0;">Deadline</td><td style="border:0;">: {{ optional($po->tanggal_deadline)->format('d/m/Y') }}</td></tr>
                    @endif
                </table>
            </div>
        </div>
        <div class="col col-6">
            <div class="block">
                <strong>Vendor</strong>
                <table class="small" style="margin-top:6px; border:0; width:100%">
                    <tr><td style="border:0;width:140px;">Nama Vendor</td><td style="border:0;">: {{ optional($po->vendor)->nama_vendor ?? '-' }}</td></tr>
                    <tr><td style="border:0;">No. WA</td><td style="border:0;">: {{ optional($po->vendor)->no_wa ?? '-' }}</td></tr>
                    <tr><td style="border:0;">Alamat</td><td style="border:0;">: {{ optional($po->vendor)->alamat ?? '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>

    @php
        $parents = $po->items->whereNull('parent_id')->values();
        $childrenByParent = $po->items->whereNotNull('parent_id')->groupBy('parent_id');
    @endphp

    <table class="mb-16">
        <thead>
            <tr>
                <th style="width:38px;">No</th>
                <th>Barang</th>
                <th style="width:110px;">Varian</th>
                <th style="width:80px;" class="text-right">Qty</th>
                <th style="width:100px;">Satuan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($parents as $idx => $item)
                @php
                    $childs = $childrenByParent->get($item->id) ?? collect();
                    $namaBarang = $item->barang->nama_barang ?? '—';
                    $qtyParentAsSumChild = $childs->sum('qty');
                    $qtyDisplay = $childs->count() > 0 ? $qtyParentAsSumChild : (int)$item->qty;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $namaBarang }}</strong></td>
                    <td>—</td>
                    <td class="text-right">{{ $qtyDisplay }}</td>
                    <td>{{ $item->satuan ?? '—' }}</td>
                </tr>
                @foreach($childs as $ch)
                    @php
                        $namaBarangChild = $ch->barang->nama_barang ?? '—';
                        $qtyChild   = (int)($ch->qty ?? 0);
                    @endphp
                    <tr>
                        <td></td>
                        <td style="padding-left:16px;">— {{ $namaBarangChild }}</td>
                        <td>—</td>
                        <td class="text-right">{{ $qtyChild }}</td>
                        <td>{{ $ch->satuan ?? '—' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="5" class="text-center">Tidak ada item.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if(($po->images ?? collect())->count() > 0)
        <div class="images">
            <div class="images-title">Lampiran Gambar</div>
            @foreach($po->images as $m)
                <div class="thumb">
                    <img src="{{ public_path('storage/'.$m->path) }}" alt="lampiran">
                </div>
            @endforeach
        </div>
    @endif

    <div class="footer small muted" style="position: fixed; bottom: 10px; left: 24px; right: 24px;">
        <table style="width:100%; border:0; border-collapse:collapse;">
            <tr>
                <td style="border:0; text-align:left;"></td>
                <td style="border:0; text-align:right;">Dicetak {{ \Carbon\Carbon::now()->format('d/m/Y') }} : {{ optional(\Illuminate\Support\Facades\Auth::user())->name ?? '-' }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
