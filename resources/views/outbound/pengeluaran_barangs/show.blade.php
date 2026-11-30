@extends('layouts.app')

@section('title', 'Detail Sorting Barang')

@section('content')
    <div class="content-wrapper">
        <!-- Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Detail Sorting</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item">
                                <a href="{{ route('pengeluaran_barangs.index') }}">Sorting Barang</a>
                            </li>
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

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">

                <div class="card">
                    <!-- Card header -->
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <strong>OUT:</strong> {{ $out->nomor ?? '(Auto Number)' }}<br>
                                <strong>Tanggal:</strong>
                                {{ \Carbon\Carbon::parse($out->tanggal)->locale('id')->translatedFormat('d/m/Y') }}
                            </div>

                            <div class="mt-2 mt-sm-0">
                                <a href="{{ route('pengeluaran_barangs.index') }}"
                                    class="btn btn-secondary btn-sm">Kembali</a>

                                <a href="{{ route('pengeluaran_barangs.print', $out->id) }}" target="_blank"
                                    class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-print"></i> Cetak PDF
                                </a>

                                <a href="{{ route('pengeluaran_barangs.print_label_koli', $out->id) }}" target="_blank"
                                    class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-print"></i> Cetak Label Koli
                                </a>

                                @if ($out->is_verified)
                                    @can('edit.pengeluaran_barangs')
                                        <a href="{{ route('pengeluaran_barangs.edit', $out->id) }}"
                                            class="btn btn-primary btn-sm">
                                            Ubah
                                        </a>
                                    @endcan
                                @endif

                                @can('verifikasi.pengeluaran_barangs')
                                    @if (!$out->is_verified)
                                        <button type="button" class="btn btn-success btn-sm" id="btn-verify"
                                            data-id="{{ $out->id }}">
                                            Verifikasi
                                        </button>
                                    @else
                                        @if (!$out->is_selesai)
                                            <button type="button" class="btn btn-danger btn-sm" id="btn-unverify"
                                                data-id="{{ $out->id }}">
                                                Batalkan Verifikasi
                                            </button>
                                        @endif
                                    @endif
                                @endcan
                            </div>
                        </div>
                    </div>

                    <!-- Card body -->
                    <div class="card-body">
                        <!-- Lampiran Gambar -->
                        <div class="mt-2 mb-3">
                            <h6 class="mb-2">Lampiran Gambar</h6>
                            @php $imgs = $out->images ?? collect(); @endphp

                            @if ($imgs->count() === 0)
                                <div class="text-muted">Belum ada lampiran.</div>
                            @else
                                <div class="row">
                                    @foreach ($imgs as $m)
                                        <div class="col-6 col-sm-4 col-md-3 col-lg-2 mb-3">
                                            <a href="{{ asset('storage/' . $m->path) }}" target="_blank"
                                                class="d-block border rounded overflow-hidden" style="position:relative;">
                                                <img src="{{ asset('storage/' . $m->path) }}" alt="lampiran"
                                                    class="img-fluid d-block w-100" style="height:120px; object-fit:cover;"
                                                    loading="lazy">
                                            </a>
                                            @if ($m->original_name)
                                                <small class="text-truncate d-block mt-1"
                                                    title="{{ $m->original_name }}">{{ $m->original_name }}</small>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6 class="mb-2">Customer & Gudang</h6>
                                <table class="table table-borderless table-sm mb-3">
                                    <tr>
                                        <td style="width:160px;">Customer</td>
                                        <td style="width:10px;">:</td>
                                        <td><h5>{{ $out->nama_customer ?? (optional($out->customer)->nama_customer ?? '-') }}</h5>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style="width:160px;">Alamat</td>
                                        <td style="width:10px;">:</td>
                                        <td>{{ $out->alamat ?? (optional($out->customer)->alamat ?? '-') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Gudang</td>
                                        <td>:</td>
                                        <td>{{ optional($out->gudang)->nama_gudang ?? '-' }}</td>
                                    </tr>

                                    <tr>
                                        <td>Jumlah jumlah_koli</td>
                                        <td>:</td>
                                        <td>{{ $out->jumlah_koli ?? '-' }}</td>
                                    </tr>



                                    <tr style="display:none">
                                        <td>Grand Total</td>
                                        <td>:</td>
                                        <td>{{ 'Rp ' . number_format((int)($out->grand_total ?? 0), 0, ',', '.') }}</td>
                                    </tr>


                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-2">Catatan</h6>
                                <div class="border rounded p-2" style="min-height:72px;">{{ $out->catatan ?? '-' }}</div>
                            </div>
                        </div>

                        @php
                            $parents = $out->barangs->whereNull('parent_id')->values();
                            $childrenByParent = $out->barangs->whereNotNull('parent_id')->groupBy('parent_id');
                        @endphp

                        @php
                            $qty_po_all = 0;
                            $showPO = !empty($out->customer_order_id);
                            $hasAnyVariant = $childrenByParent && $childrenByParent->count() > 0;
                            $colTotal = 4 + ($hasAnyVariant ? 1 : 0) + ($showPO ? 1 : 0); // No, Barang, [Varian], [Qty PO], Qty, Satuan
                        @endphp
                        <div class="table-responsive mt-2">
                            <table class="table table-striped table-bordered">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:40px;">No</th>
                                        <th>Barang</th>
                                        @if($hasAnyVariant)
                                            <th style="width:160px;">Varian</th>
                                        @endif
                                        @if($showPO)
                                            <th style="width:120px;" class="text-right">Qty Order</th>
                                        @endif
                                        <th style="width:100px;" class="text-right">Qty</th>
                                        <th style="width:100px;">Satuan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($parents as $idx => $item)
                                        @php
                                            $childs = $childrenByParent->get($item->id) ?? collect();
                                            $namaBarang = $item->barang->nama_barang ?? '—';
                                            $qtyDisplay = $childs->count() > 0 ? $childs->sum('qty') : (int) $item->qty;
                                        @endphp
                                        @php
                                            $poQtyParent = null;
                                            if ($showPO) {
                                                if ($childs->count() > 0) {
                                                    $poQtyParent = $childs->sum(function($c){ return (int) optional($c->customerOrderBarang)->qty; });
                                                    if ($poQtyParent === 0) { $poQtyParent = null; }
                                                } else {
                                                    $poQtyParent = (int) optional($item->customerOrderBarang)->qty ?: null;
                                                }


                                                $qty_po_all +=$poQtyParent;
                                            }
                                        @endphp
                                        <tr>
                                            <td class="align-middle">{{ $idx + 1 }}</td>
                                            <td class="align-middle"><strong>{{ $namaBarang }}</strong></td>
                                            @if($hasAnyVariant)
                                                <td class="align-middle">—</td>
                                            @endif
                                            @if($showPO)
                                                <td class="align-middle text-right">{{ $poQtyParent !== null ? $poQtyParent : '—' }}</td>
                                            @endif
                                            <td class="align-middle text-right">{{ $qtyDisplay }}</td>
                                            <td class="align-middle">{{ $item->satuan ?? '—' }}</td>
                                        </tr>
                                        @foreach ($childs as $ch)
                                            @php
                                                $varLabel =
                                                    optional($ch->varianBarang)->nama_varian ??
                                                    (optional($ch->varianBarang)->barcode_varian ?? '—');
                                                $poQtyChild = $showPO ? ((int) optional($ch->customerOrderBarang)->qty ?: null) : null;
                                            @endphp
                                            <tr>
                                                <td></td>
                                                <td class="pl-4">— {{ $ch->barang->nama_barang ?? '—' }}</td>
                                                @if($hasAnyVariant)
                                                    <td>{{ $varLabel }}</td>
                                                @endif
                                                @if($showPO)
                                                    <td class="text-right">{{ $poQtyChild !== null ? $poQtyChild : '—' }}</td>
                                                @endif
                                                <td class="text-right">{{ (int) $ch->qty }}</td>
                                                <td>{{ $ch->satuan ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    @empty
                                        <tr>
                                            <td colspan="{{ $colTotal }}" class="text-center">Tidak ada item.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>

                                    <tr>
                                        <td class="text-right" colspan="2">TOTAL</td>
                                         @if($showPO)
                                        <td class="text-right">{{$qty_po_all}}</td>
                                        @endif
                                        <td class="text-right">{{$out->barangs->sum('qty')}}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>


                                {{-- <tfoot></tfoot> --}}
                            </table>

                            <br>

                            <table class="table table-borderless table-sm mb-3">

                {{-- <tr><td style="width:160px;">Jumlah Siswa</td><td style="width:10px;">:</td><td>{{ $jumlah_siswa }}</td></tr> --}}
                {{-- <tr><td style="width:160px;">&nbsp;&nbsp;&nbsp; - Pria</td><td style="width:10px;">:</td><td>{{ $jumlah_pria }}</td></tr> --}}
                {{-- <tr><td style="width:160px;">&nbsp;&nbsp;&nbsp; - Wanita</td><td style="width:10px;">:</td><td>{{ $jumlah_wanita }}</td></tr> --}}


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
                                            {{ $out->creator->name ?? '-' }}
                                            @if ($out->created_at)
                                                <small class="text-muted">
                                                    ({{ \Carbon\Carbon::parse($out->created_at)->locale('id')->translatedFormat('d/m/Y H:i') }}
                                                    WIB)
                                                </small>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Diperbarui</td>
                                        <td>:</td>
                                        <td>
                                            {{ $out->updater->name ?? '-' }}
                                            @if ($out->updated_at)
                                                <small class="text-muted">
                                                    ({{ \Carbon\Carbon::parse($out->updated_at)->locale('id')->translatedFormat('d/m/Y H:i') }}
                                                    WIB)
                                                </small>
                                            @endif
                                        </td>
                                    </tr>
                                    @if (!empty($out->deleted_at))
                                        <tr>
                                            <td>Dihapus</td>
                                            <td>:</td>
                                            <td>
                                                {{ $out->deleter->name ?? '-' }}
                                                <small class="text-muted">
                                                    ({{ \Carbon\Carbon::parse($out->deleted_at)->locale('id')->translatedFormat('d/m/Y H:i') }}
                                                    WIB)
                                                </small>
                                            </td>
                                        </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- /card-body -->
                </div>
                <!-- /card -->

            </div>
        </section>
    </div>
@endsection

@push('js')
    <script>
        (function ensureSwal(cb) {
            if (typeof Swal !== 'undefined') return cb();
            var s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
            s.onload = cb;
            document.head.appendChild(s);
        })(function() {
            const token = '{{ csrf_token() }}';
            const vUrl = @json(route('pengeluaran_barangs.verify', ['id' => ':id']));
            const uUrl = @json(route('pengeluaran_barangs.unverify', ['id' => ':id']));

            function postJson(u, d) {
                return fetch(u, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(d || {})
                }).then(async r => {
                    const js = await r.json().catch(() => ({}));
                    if (!r.ok || js.ok === false) {
                        throw new Error(js.message || 'Terjadi kesalahan.');
                    }
                    return js;
                });
            }

            const btnV = document.getElementById('btn-verify');
            if (btnV) {
                btnV.addEventListener('click', function() {
                    const id = this.dataset.id;
                    Swal.fire({
                        title: 'Verifikasi Sorting?',
                        text: 'Dokumen akan ditandai terverifikasi.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, verifikasi',
                        cancelButtonText: 'Batal'
                    }).then(res => {
                        if (!res.isConfirmed) return;
                        Swal.showLoading();
                        postJson(vUrl.replace(':id', id), {}).then(js => {
                            Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: js.message || 'Diverifikasi.'
                                })
                                .then(() => location.reload());
                        }).catch(e => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: e.message || 'Tidak dapat memverifikasi.'
                            });
                        });
                    });
                });
            }

            const btnU = document.getElementById('btn-unverify');
            if (btnU) {
                btnU.addEventListener('click', function() {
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
                        inputAttributes: {
                            autocomplete: 'off'
                        }
                    }).then(res => {
                        if (!res.isConfirmed) return;
                        Swal.showLoading();
                        postJson(uUrl.replace(':id', id), {
                            reason: res.value || null
                        }).then(js => {
                            Swal.fire({
                                    icon: 'success',
                                    title: 'Berhasil',
                                    text: js.message || 'Verifikasi dibatalkan.'
                                })
                                .then(() => location.reload());
                        }).catch(e => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: e.message || 'Tidak dapat membatalkan verifikasi.'
                            });
                        });
                    });
                });
            }
        });
    </script>
@endpush
