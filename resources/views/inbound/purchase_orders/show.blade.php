@extends('layouts.app')

@section('title', 'Detail PO Vendor')

@section('content')
<div class="content-wrapper">
    <!-- Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Detail PO Vendor</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('purchase_orders.index') }}">PO Vendors</a></li>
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

            <!-- Header PO -->
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <strong>PO:</strong> {{ $po->nomor ?? '(Auto Number)' }}<br>
                            <strong>Tanggal:</strong>
                            {{ \Carbon\Carbon::parse($po->tanggal)->locale('id')->translatedFormat('d/m/Y') }}
                            @if ($po->deadline_progress)
                                <span class="ml-3"><strong>Deadline Progress:</strong>
                                    {{ \Carbon\Carbon::parse($po->deadline_progress)->locale('id')->translatedFormat('d/m/Y') }}
                                </span>
                            @endif

                            @if ($po->deadline_barang_tiba)
                                <span class="ml-3"><strong>Deadline Barang Tiba:</strong>
                                    {{ \Carbon\Carbon::parse($po->deadline_barang_tiba)->locale('id')->translatedFormat('d/m/Y') }}
                                </span>
                            @endif


                        </div>
                        <div class="mt-2 mt-sm-0">
                            <a href="{{ route('purchase_orders.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
                            @if(\Illuminate\Support\Facades\Route::has('purchase_orders.print'))
                                <a href="{{ route('purchase_orders.print', $po->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-print"></i> Cetak PDF
                                </a>
                            @endif


                            @if(!$po->is_verified)
                            @can('update.purchase_orders')
                                <a href="{{ route('purchase_orders.edit', $po->id) }}" class="btn btn-primary btn-sm">Ubah</a>
                            @endcan
                            @endif

                            {{-- Tombol Verifikasi / Batalkan Verifikasi --}}
                            @can('verifikasi.purchase_orders')
                                @if(!$po->is_verified)
                                    <button
                                        type="button"
                                        class="btn btn-success btn-sm"
                                        id="btn-verify"
                                        data-id="{{ $po->id }}"
                                    >Verifikasi</button>
                                @else
                                    @if(!$po->is_selesai)
                                        <button
                                            type="button"
                                            class="btn btn-danger btn-sm"
                                            id="btn-unverify"
                                            data-id="{{ $po->id }}"
                                        >Batalkan Verifikasi</button>
                                    @endif
                                @endif
                            @endcan
                        </div>
                    </div>
                </div>
                <div class="card-body">

                    <!-- Status Ringkas -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h6 class="mb-2">Status</h6>
                            <table class="table table-borderless table-sm mb-3">
                                <tr>
                                    <td style="width:160px;">Status Keterangan</td>
                                    <td style="width:10px;">:</td>
                                    <td>
                                        @php
                                            $st = $po->status_keterangan ?? ($po->is_verified ? ($po->is_selesai ? 'Selesai' : 'Belum Selesai') : 'Belum Verifikasi');
                                        @endphp
                                        <span class="badge
                                            @if($st === 'Belum Verifikasi') badge-warning
                                            @elseif(Str::contains($st, 'Terlambat')) badge-danger
                                            @elseif($st === 'Selesai') badge-success
                                            @else badge-info
                                            @endif
                                        ">{{ $st }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Verifikasi</td>
                                    <td>:</td>
                                    <td>
                                        @if($po->is_verified)
                                            Ya —
                                            {{ optional($po->verifier)->name ?? '-' }}
                                            @if($po->verified_at)
                                                <small class="text-muted">
                                                    ({{ \Carbon\Carbon::parse($po->verified_at)->locale('id')->translatedFormat('d/m/Y H:i') }} WIB)
                                                </small>
                                            @endif
                                        @else
                                            Tidak
                                            @if($po->unverified_at)
                                                <small class="text-muted">
                                                    (dibatalkan {{ \Carbon\Carbon::parse($po->unverified_at)->locale('id')->translatedFormat('d/m/Y H:i') }} WIB
                                                    oleh {{ optional($po->unverifier)->name ?? '-' }})
                                                </small>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                                @if($po->unverified_reason)
                                <tr>
                                    <td>Alasan Pembatalan</td>
                                    <td>:</td>
                                    <td>{{ $po->unverified_reason }}</td>
                                </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                    <!-- Vendor & Catatan -->
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="mb-2">Vendor</h6>
                            <table class="table table-borderless table-sm mb-3">
                                <tr>
                                    <td style="width:140px;">Nama Vendor</td>
                                    <td style="width:10px;">:</td>
                                    <td>{{ $po->vendor->nama_vendor ?? '-' }}</td>
                                </tr>
                                @if(!empty($po->vendor?->alamat))
                                <tr>
                                    <td>Alamat</td>
                                    <td>:</td>
                                    <td>{{ $po->vendor->alamat }}</td>
                                </tr>
                                @endif
                                @if(!empty($po->vendor?->nomor_hp))
                                <tr>
                                    <td>Kontak</td>
                                    <td>:</td>
                                    <td>{{ $po->vendor->nomor_hp }}</td>
                                </tr>
                                @endif
                                @if(!empty($po->vendor?->email))
                                <tr>
                                    <td>Email</td>
                                    <td>:</td>
                                    <td>{{ $po->vendor->email }}</td>
                                </tr>
                                @endif
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="mb-2">Catatan</h6>
                            <div class="border rounded p-2" style="min-height: 72px;">
                                {{ $po->catatan ?? '-' }}
                            </div>
                        </div>
                    </div>

                    <!-- Lampiran Gambar -->
                    <div class="mt-4">
                        <h6 class="mb-2">Lampiran Gambar</h6>
                        @php $imgs = $po->images ?? collect(); @endphp
                        @if($imgs->count() === 0)
                            <div class="text-muted">Belum ada lampiran.</div>
                        @else
                            <div class="row">
                                @foreach($imgs as $m)
                                    <div class="col-6 col-sm-4 col-md-3 col-lg-2 mb-3">
                                        <a href="{{ asset('storage/'.$m->path) }}" target="_blank" class="d-block border rounded overflow-hidden" style="position:relative;">
                                            <img src="{{ asset('storage/'.$m->path) }}" alt="lampiran" class="img-fluid d-block w-100" style="height:120px; object-fit:cover;" loading="lazy">
                                        </a>
                                        @if($m->original_name)
                                            <small class="text-truncate d-block mt-1" title="{{ $m->original_name }}">{{ $m->original_name }}</small>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @php
                        // Kelompokkan parent & children
                        $parents = $po->items->whereNull('parent_id')->values();
                        $childrenByParent = $po->items->whereNotNull('parent_id')->groupBy('parent_id');

                        // Helper format rupiah
                        function rupiah($v){ return number_format((int)$v, 0, ',', '.'); }

                        $grandTotal = 0;
                    @endphp

                    <!-- Tabel Item -->
                    <div class="table-responsive mt-4">
                        <table class="table table-striped table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width:40px;">No</th>
                                    <th>Barang</th>
                                    <th style="width:140px;">Varian</th>
                                    <th style="width:90px;" class="text-right">Qty</th>
                                    <th style="width:100px;">Satuan</th>
         
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($parents as $idx => $item)
                                @php
                                    $childs = $childrenByParent->get($item->id) ?? collect();
                                    $namaBarang = $item->barang->nama_barang ?? '—';
                                    $varianNama  = "";

                                    $qtyParentAsSumChild = $childs->sum('qty');
                                    $qtyDisplay = $childs->count() > 0 ? $qtyParentAsSumChild : (int)$item->qty;

                                    $harga = (int)($item->harga ?? 0);
                                    $subtotalParent = $harga * $qtyDisplay;

                                    $subtotalChildren = $childs->sum(fn($c) => (int)($c->harga ?? 0) * (int)($c->qty ?? 0));
                                    $subtotalRow = $childs->count() > 0 ? $subtotalChildren : $subtotalParent;

                                    $grandTotal += $subtotalRow;
                                @endphp

                                <!-- Baris Parent -->
                                <tr>
                                    <td class="align-middle">{{ $idx + 1 }}</td>
                                    <td class="align-middle"><strong>{{ $namaBarang }}</strong></td>
                                    <td class="align-middle">{{ $varianNama ?? '—' }}</td>
                                    <td class="align-middle text-right">{{ $qtyDisplay }}</td>
                                    <td class="align-middle">{{ $item->satuan ?? '—' }}</td>
          
                                </tr>

                                <!-- Baris Anak/Varian -->
                                @foreach($childs as $ch)
                                    @php
                                        $namaBarangChild = $ch->barang->nama_barang ?? '—';
                                        $varianChild = '—';
                                        $hargaChild = (int)($ch->harga ?? 0);
                                        $qtyChild   = (int)($ch->qty ?? 0);
                                        $subChild   = $hargaChild * $qtyChild;
                                    @endphp
                                    <tr>
                                        <td></td>
                                        <td class="pl-4">— {{ $namaBarangChild }}</td>
                                        <td>{{ $varianChild }}</td>
                                        <td class="text-right">{{ $qtyChild }}</td>
                                        <td>{{ $ch->satuan ?? '—' }}</td>
                       
                                    </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center">Tidak ada item.</td>
                                </tr>
                            @endforelse
                            </tbody>
                            
                        </table>
                    </div>

                    <!-- Metadata -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h6>Informasi Pencatatan</h6>
                            <table class="table table-borderless table-sm">
                                <tr>
                                    <td style="width:140px;">Dibuat</td>
                                    <td style="width:10px;">:</td>
                                    <td>
                                        {{ $po->creator->name ?? '-' }}
                                        @if($po->created_at)
                                            <small class="text-muted">
                                                ({{ \Carbon\Carbon::parse($po->created_at)->locale('id')->translatedFormat('d/m/Y H:i') }} WIB)
                                            </small>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td>Diperbarui</td>
                                    <td>:</td>
                                    <td>
                                        {{ $po->updater->name ?? '-' }}
                                        @if($po->updated_at)
                                            <small class="text-muted">
                                                ({{ \Carbon\Carbon::parse($po->updated_at)->locale('id')->translatedFormat('d/m/Y H:i') }} WIB)
                                            </small>
                                        @endif
                                    </td>
                                </tr>
                                @if(!empty($po->deleted_at))
                                <tr>
                                    <td>Dihapus</td>
                                    <td>:</td>
                                    <td>
                                        {{ $po->deleter->name ?? '-' }}
                                        <small class="text-muted">
                                            ({{ \Carbon\Carbon::parse($po->deleted_at)->locale('id')->translatedFormat('d/m/Y H:i') }} WIB)
                                        </small>
                                    </td>
                                </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                </div> <!-- /.card-body -->
            </div> <!-- /.card -->

        </div>
    </section>
</div>
@endsection

@push('js')
<script>
// Fallback loader SweetAlert2 jika belum tersedia
(function ensureSwal(cb){
    if (typeof Swal !== 'undefined') return cb();
    var s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
    s.onload = cb;
    document.head.appendChild(s);
})(function(){

    const token = '{{ csrf_token() }}';
    const verifyUrlTmpl   = @json(route('purchase_orders.verify', ['id' => ':id']));
    const unverifyUrlTmpl = @json(route('purchase_orders.unverify', ['id' => ':id']));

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

    // VERIFIKASI
    const btnVerify = document.getElementById('btn-verify');
    if (btnVerify) {
        btnVerify.addEventListener('click', function(){
            const id = this.dataset.id;
            Swal.fire({
                title: 'Verifikasi PO?',
                text: 'PO akan ditandai sebagai terverifikasi.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, verifikasi',
                cancelButtonText: 'Batal'
            }).then((res) => {
                if (!res.isConfirmed) return;
                Swal.showLoading();
                postJson(verifyUrlTmpl.replace(':id', id), {})
                    .then((js) => {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: js.message || 'PO diverifikasi.'})
                            .then(() => location.reload());
                    })
                    .catch((e) => {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: e.message || 'Tidak dapat memverifikasi.'});
                    });
            });
        });
    }

    // BATALKAN VERIFIKASI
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
