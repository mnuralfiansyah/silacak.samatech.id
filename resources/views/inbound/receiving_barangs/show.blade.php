@extends('layouts.app')

@section('title', 'Detail Terima Barang')

@section('content')
<div class="content-wrapper">
    <!-- Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Detail Terima Barang</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('receiving_barangs.index') }}">Terima Barang</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success my-2">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger my-2">{{ session('error') }}</div>
            @endif
        </div>
    </div>

    <!-- Main -->
    <section class="content">
        <div class="container-fluid">

            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <strong>Receiving:</strong> {{ $rcv->nomor ?? '(Auto Number)' }}<br>
                            <strong>Tanggal:</strong>
                            {{ \Carbon\Carbon::parse($rcv->tanggal)->locale('id')->translatedFormat('d/m/Y') }}
                            @if ($rcv->purchaseOrder)
                                <span class="ml-3">
                                    <strong>PO:</strong>
                                    <a href="{{ route('purchase_orders.show', $rcv->purchaseOrder->id) }}">{{ $rcv->purchaseOrder->nomor }}</a>
                                </span>
                            @endif
                        </div>
                        <div class="mt-2 mt-sm-0">
                            <a href="{{ route('receiving_barangs.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
                            @if(\Illuminate\Support\Facades\Route::has('receiving_barangs.print'))
                                <a href="{{ route('receiving_barangs.print', $rcv->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-print"></i> Cetak PDF
                                </a>
                            @endif
                            @can('edit.receiving_barangs')
                                <a href="{{ route('receiving_barangs.edit', $rcv->id) }}" class="btn btn-primary btn-sm">Ubah</a>
                            @endcan
                            @can('verifikasi.receiving_barangs')
                                @if(!$rcv->is_verified)
                                    <button type="button" class="btn btn-success btn-sm" id="btn-verify" data-id="{{ $rcv->id }}">Verifikasi</button>
                                @else
                                    @if(!$rcv->is_selesai)
                                        <button type="button" class="btn btn-danger btn-sm" id="btn-unverify" data-id="{{ $rcv->id }}">Batalkan Verifikasi</button>
                                    @endif
                                @endif
                            @endcan
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="mb-2">Info Vendor & Ekspedisi</h6>
                            <table class="table table-borderless table-sm mb-3">
                                <tr>
                                    <td style="width:160px;">Vendor</td>
                                    <td style="width:10px;">:</td>
                                    <td>{{ $rcv->nama_vendor ?? optional($rcv->vendor)->nama_vendor ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td>Ekspedisi</td>
                                    <td>:</td>
                                    <td>{{ $rcv->nama_ekspedisi ?? optional($rcv->ekspedisi)->nama_ekspedisi ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td>Gudang</td>
                                    <td>:</td>
                                    <td>{{ optional($rcv->gudang)->nama_gudang ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td>Biaya Ekspedisi</td>
                                    <td>:</td>
                                    <td>Rp {{ number_format((int)($rcv->biaya_ekspedisi ?? 0), 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Lunas</td>
                                    <td>:</td>
                                    <td>
                                        {!! $rcv->is_biaya_ekspedisi_lunas
                                            ? '<span class="badge badge-success">Lunas</span>'
                                            : '<span class="badge badge-warning">Belum</span>' !!}
                                        @if($rcv->tanggal_lunas_biaya)
                                            <small class="text-muted ml-2">({{ \Carbon\Carbon::parse($rcv->tanggal_lunas_biaya)->locale('id')->translatedFormat('d/m/Y') }})</small>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-2">Catatan</h6>
                            <div class="border rounded p-2" style="min-height: 72px;">
                                {{ $rcv->catatan ?? '-' }}
                            </div>
                        </div>
                    </div>

                    @php
                        // Kelompokkan parent & children dari receiving_barangs
                        $parents = $rcv->barangs->whereNull('parent_id')->values();
                        $childrenByParent = $rcv->barangs->whereNotNull('parent_id')->groupBy('parent_id');
                        $totalQty = $parents->sum(function ($item) use ($childrenByParent) {
                            $children = $childrenByParent->get($item->id, collect());
                            return $children->isNotEmpty() ? $children->sum('qty') : (int) $item->qty;
                        });
                    @endphp

                    <div class="table-responsive mt-4">
                        <table class="table table-striped table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width:40px;">No</th>
                                    <th>Barang</th>
                                    <th style="width:160px;">Varian</th>
                                    <th style="width:100px;" class="text-right">Qty</th>
                                    <th style="width:100px;">Satuan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($parents as $idx => $item)
                                    @php
                                        $childs = $childrenByParent->get($item->id) ?? collect();
                                        $namaBarang = $item->barang->nama_barang ?? '—';
                                        $qtyDisplay = $childs->count() > 0 ? $childs->sum('qty') : (int)$item->qty;
                                    @endphp
                                    <tr>
                                        <td class="align-middle">{{ $idx + 1 }}</td>
                                        <td class="align-middle"><strong>{{ $namaBarang }}</strong></td>
                                        <td class="align-middle">—</td>
                                        <td class="align-middle text-right">{{ $qtyDisplay }}</td>
                                        <td class="align-middle">{{ $item->satuan ?? '—' }}</td>
                                    </tr>

                                    @foreach($childs as $ch)
                                        @php
                                            $namaBarangChild = $ch->barang->nama_barang ?? '—';
                                            $varLabel = optional($ch->varianBarang)->nama_varian
                                                ?? optional($ch->varianBarang)->barcode_varian
                                                ?? '—';
                                        @endphp
                                        <tr>
                                            <td></td>
                                            <td class="pl-4">— {{ $namaBarangChild }}</td>
                                            <td>{{ $varLabel }}</td>
                                            <td class="text-right">{{ (int)$ch->qty }}</td>
                                            <td>{{ $ch->satuan ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">Tidak ada item.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-right">Total Qty</th>
                                    <th class="text-right">{{ (int) $totalQty }}</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h6>Informasi Pencatatan</h6>
                            <table class="table table-borderless table-sm">
                                <tr>
                                    <td style="width:140px;">Dibuat</td>
                                    <td style="width:10px;">:</td>
                                    <td>
                                        {{ $rcv->creator->name ?? '-' }}
                                        @if($rcv->created_at)
                                            <small class="text-muted">({{ \Carbon\Carbon::parse($rcv->created_at)->locale('id')->translatedFormat('d/m/Y H:i') }} WIB)</small>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td>Diperbarui</td>
                                    <td>:</td>
                                    <td>
                                        {{ $rcv->updater->name ?? '-' }}
                                        @if($rcv->updated_at)
                                            <small class="text-muted">({{ \Carbon\Carbon::parse($rcv->updated_at)->locale('id')->translatedFormat('d/m/Y H:i') }} WIB)</small>
                                        @endif
                                    </td>
                                </tr>
                                @if(!empty($rcv->deleted_at))
                                <tr>
                                    <td>Dihapus</td>
                                    <td>:</td>
                                    <td>
                                        {{ $rcv->deleter->name ?? '-' }}
                                        <small class="text-muted">({{ \Carbon\Carbon::parse($rcv->deleted_at)->locale('id')->translatedFormat('d/m/Y H:i') }} WIB)</small>
                                    </td>
                                </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>
@endsection

@push('js')
<script>
(function ensureSwal(cb){
    if (typeof Swal !== 'undefined') return cb();
    var s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
    s.onload = cb;
    document.head.appendChild(s);
})(function(){
    const token = '{{ csrf_token() }}';
    const verifyUrlTmpl   = @json(route('receiving_barangs.verify', ['id' => ':id']));
    const unverifyUrlTmpl = @json(route('receiving_barangs.unverify', ['id' => ':id']));

    function postJson(url, data){
        return fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data || {})
        }).then(async r => {
            const js = await r.json().catch(() => ({}));
            if (!r.ok || js.ok === false) {
                const msg = js.message || 'Terjadi kesalahan.';
                throw new Error(msg);
            }
            return js;
        });
    }

    const btnVerify = document.getElementById('btn-verify');
    if (btnVerify) {
        btnVerify.addEventListener('click', function(){
            const id = this.dataset.id;
            Swal.fire({
                title: 'Verifikasi Receiving?',
                text: 'Dokumen akan ditandai sebagai terverifikasi.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, verifikasi',
                cancelButtonText: 'Batal'
            }).then((res) => {
                if (!res.isConfirmed) return;
                Swal.showLoading();
                postJson(verifyUrlTmpl.replace(':id', id), {})
                    .then((js) => {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: js.message || 'Receiving diverifikasi.'})
                            .then(() => location.reload());
                    })
                    .catch((e) => {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: e.message || 'Tidak dapat memverifikasi.'});
                    });
            });
        });
    }

    const btnUnverify = document.getElementById('btn-unverify');
    if (btnUnverify) {
        btnUnverify.addEventListener('click', function(){
            const id = this.dataset.id;
            Swal.fire({
                title: 'Batalkan verifikasi?',
                input: 'text',
                inputLabel: 'Alasan (opsional)',
                inputPlaceholder: 'Tuliskan alasan pembatalan (boleh dikosongkan)',
                showCancelButton: true,
                confirmButtonText: 'Ya, batalkan',
                cancelButtonText: 'Batal',
                icon: 'warning',
                inputAttributes: { autocomplete: 'off' }
            }).then((res) => {
                if (!res.isConfirmed) return;
                Swal.showLoading();
                postJson(unverifyUrlTmpl.replace(':id', id), { reason: res.value || null })
                    .then((js) => {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: js.message || 'Verifikasi dibatalkan.'})
                            .then(() => location.reload());
                    })
                    .catch((e) => {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: e.message || 'Tidak dapat membatalkan verifikasi.'});
                    });
            });
        });
    }
});
</script>
@endpush
