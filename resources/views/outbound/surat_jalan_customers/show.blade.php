@extends('layouts.app')

@section('title', 'Detail Surat Jalan Customer')

@section('content')
    @php
        $bisaLihatDaftarSuratJalan = auth()->user()->can('view.surat_jalan_customers');
        $tautanKembali = $bisaLihatDaftarSuratJalan
            ? route('surat_jalan_customers.index')
            : route('reports.customer_order');
    @endphp
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-file-alt text-info"></i> Detail Surat Jalan</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ $tautanKembali }}">{{ $bisaLihatDaftarSuratJalan ? 'Surat Jalan' : 'Laporan Order Sekolah' }}</a>
                            </li>
                            <li class="breadcrumb-item active">Detail</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <strong>SJC:</strong> {{ $sj->nomor_surat_jalan ?? '(Auto Number)' }}<br>
                                <strong>Tanggal:</strong>
                                {{ \Carbon\Carbon::parse($sj->tanggal)->locale('id')->translatedFormat('d/m/Y') }}
                            </div>

                            <div class="mt-2 mt-sm-0">
                                <a href="{{ $tautanKembali }}"
                                    class="btn btn-secondary btn-sm">Kembali</a>
                                @can('view.surat_jalan_customers')
                                <a href="{{ route('surat_jalan_customers.print', $sj->id) }}" target="_blank" rel="noopener"
                                    class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-print"></i> Cetak Semua
                                </a>

                                <a href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'data_siswa']) }}"
                                    target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-users"></i> Data Siswa
                                </a>


                                <a href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'bast']) }}"
                                    target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-file-signature"></i> BAST
                                </a>
                                <a href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'surat_jalan']) }}"
                                    target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-file-alt"></i> Surat Jalan
                                </a>
                                <a href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'surat_jalan_v2']) }}"
                                    target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-file-alt"></i> Surat Jalan V2
                                </a>
                                <a href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'checklist_barang']) }}"
                                    target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-clipboard-list"></i> Checklist Barang
                                </a>
                                <a href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'checklist_barang_v2']) }}"
                                    target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-clipboard-list"></i> Checklist Barang V2
                                </a>
                                {{-- <a href="{{ route('surat_jalan_customers.print_dokumen', [$sj->id, 'checklist_koli']) }}"
                                    target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-boxes"></i> Checklist Koli
                                </a> --}}
                                <a href="{{ route('surat_jalan_customers.print_label_koli', $sj->id) }}" target="_blank"
                                    rel="noopener" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-box"></i> Label Koli
                                </a>

                                <a href="{{ route('surat_jalan_customers.dokumen_tambahan', $sj->id) }}"
                                    class="btn btn-outline-info btn-sm">
                                    <i class="fas fa-paperclip"></i> Dokumen Tambahan
                                </a>
                                @endcan

                                @can('edit.surat_jalan_customers')
                                    @if ($sj->status_pengiriman === 'verified' && !$sj->is_terima)
                                        <a href="#form-penyelesaian" class="btn btn-primary btn-sm">
                                            <i class="fas fa-check-circle"></i> Selesaikan Pengiriman
                                        </a>
                                    @endif
                                @endcan

                                @can('verifikasi.surat_jalan_customers')
                                    @if ($sj->status_pengiriman !== 'verified')
                                        <button type="button" class="btn btn-success btn-sm" id="btn-verify"
                                            data-id="{{ $sj->id }}">Verifikasi</button>
                                    @else
                                        @if ($sj->is_terima == 0)
                                            <button type="button" class="btn btn-danger btn-sm" id="btn-unverify"
                                                data-id="{{ $sj->id }}">Batalkan Verifikasi</button>
                                        @endif
                                    @endif
                                @endcan
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-sm">
                                    <tr>
                                        <th style="width:180px">Nomor Surat Jalan</th>
                                        <td>{{ $sj->nomor_surat_jalan }}</td>
                                    </tr>
                                    <tr>
                                        <th>Tanggal</th>
                                        <td>{{ optional($sj->tanggal)->format('d/m/Y') }}</td>
                                    </tr>

                                    <tr>
                                        <th style="width:180px">Ongkos Kirim</th>
                                        <td>{{ $sj->ongkos_kirim }}</td>
                                    </tr>


                                    <tr>
                                        <th>Status</th>
                                        <td>{!! $sj->status_pengiriman === 'verified'
                                            ? '<span class="badge badge-success">Sudah Diverifikasi</span>'
                                            : '<span class="badge badge-warning">Belum Diverifikasi</span>' !!}</td>
                                    </tr>
                                    <tr>
                                        <th>Nomor Order</th>
                                        <td>{{ optional($sj->customerOrder)->nomor ?? $sj->nomor_pengeluaran_barang }}</td>
                                    </tr>
                                    @if ($suratJalanSatuOrder->isNotEmpty())
                                        @php
                                            $sjAktifSatuOrder = $suratJalanSatuOrder->whereNull('deleted_at');
                                            $sjDihapusSatuOrder = $suratJalanSatuOrder->whereNotNull('deleted_at');
                                        @endphp
                                        <tr>
                                            <th>Surat Jalan Order Ini</th>
                                            <td>
                                                @if ($sjAktifSatuOrder->count() > 1)
                                                    <a href="#surat-jalan-satu-order" class="badge badge-warning">
                                                        <i class="fas fa-exclamation-triangle"></i> {{ $sjAktifSatuOrder->count() }} surat jalan
                                                    </a>
                                                    dibuat untuk order ini
                                                @else
                                                    1 (hanya surat jalan ini)
                                                @endif
                                                @if ($sjDihapusSatuOrder->isNotEmpty())
                                                    <a href="#surat-jalan-satu-order" class="small text-muted">+ {{ $sjDihapusSatuOrder->count() }} sudah dihapus</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <th>Kabupaten/Kota</th>
                                        <td>{{ $sj->customer?->kota?->nama_kota ?? $sj->customerOrder?->customer?->kota?->nama_kota ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Sekolah</th>
                                        <td>{{ $sj->nama_customer ?? (optional($sj->customer)->nama_customer ?? '-') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Nama Kepala Sekolah</th>
                                        <td>{{ $sj->nama_kepala_sekolah ?? (optional($sj->customer)->nama_kepala_sekolah ?? '-') }}
                                        </td>
                                    </tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-sm">
                                    <tr>
                                        <th style="width:180px">Kurir</th>
                                        <td>{{ $sj->nama_kurir ?? (optional($sj->kurir)->nama_kurir ?? '-') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Jumlah Koli</th>
                                        <td>{{ number_format((int) ($sj->jumlah_koli ?? 0)) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Rincian Koli</th>
                                        <td>{{ $sj->rincian_koli ?? '' }}</td>
                                    </tr>
                                    @php
                                        $indukGabungan = $sj->induk;
                                        $anggotaGabungan = $sj->anggotaGabungan()->orderBy('tanggal')->orderBy('id')->get();
                                    @endphp
                                    @if ($indukGabungan || $anggotaGabungan->isNotEmpty())
                                        <tr>
                                            <th>Cetak Gabungan</th>
                                            <td>
                                                @if ($indukGabungan)
                                                    Ikut surat jalan
                                                    <a href="{{ route('surat_jalan_customers.show', $indukGabungan->id) }}">{{ $indukGabungan->nomor_surat_jalan }}</a>
                                                    (QR induk). Selesai bersama induknya.
                                                @else
                                                    Induk (QR dipakai) untuk:
                                                    @foreach ($anggotaGabungan as $anggota)
                                                        <a href="{{ route('surat_jalan_customers.show', $anggota->id) }}">{{ $anggota->nomor_surat_jalan }}</a>@if (! $loop->last), @endif
                                                    @endforeach
                                                @endif
                                                <br>
                                                @can('view.surat_jalan_customers')
                                                    <a href="{{ route('surat_jalan_customers.print_gabungan', $indukGabungan->id ?? $sj->id) }}"
                                                        target="_blank" rel="noopener" class="btn btn-outline-primary btn-xs mt-1">
                                                        <i class="fas fa-layer-group"></i> Cetak Gabungan
                                                    </a>
                                                @endcan
                                            </td>
                                        </tr>
                                    @else
                                        <tr>
                                            <th><br></th>
                                            <td><br></td>
                                        </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                @if ($suratJalanSatuOrder->count() > 1)
                    @php
                        $indukDiDaftar = $suratJalanSatuOrder->pluck('gabung_ke_id')->filter()->flip();
                        $qtyOrder = (int) (optional($sj->customerOrder)->jumlah_qty ?? 0);
                        $qtySjAktif = (int) $suratJalanSatuOrder->whereNull('deleted_at')->sum('qty_barang');
                    @endphp
                    <div class="card card-warning card-outline mt-3" id="surat-jalan-satu-order">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-copy text-warning"></i>
                                Surat Jalan untuk Order Ini
                                <span class="text-muted">({{ optional($sj->customerOrder)->nomor ?? '-' }} &middot; {{ $sj->nama_customer ?? (optional($sj->customer)->nama_customer ?? '-') }})</span>
                            </h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th class="text-center" style="width:50px">Ke-</th>
                                            <th>Nomor Surat Jalan</th>
                                            <th style="width:110px">Tanggal</th>
                                            <th>Sorting</th>
                                            <th class="text-right" style="width:100px">Qty</th>
                                            <th style="width:150px">Status</th>
                                            <th>Cetak Gabungan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($suratJalanSatuOrder as $item)
                                            @php $dihapus = $item->deleted_at !== null; @endphp
                                            <tr class="{{ $item->id === $sj->id ? 'table-active' : '' }} {{ $dihapus ? 'text-muted' : '' }}">
                                                <td class="text-center">{{ $loop->iteration }}</td>
                                                <td>
                                                    @if ($dihapus)
                                                        <del>{{ $item->nomor_surat_jalan }}</del>
                                                    @else
                                                        <a href="{{ route('surat_jalan_customers.show', $item->id) }}">{{ $item->nomor_surat_jalan }}</a>
                                                    @endif
                                                    @if ($item->id === $sj->id)
                                                        <span class="badge badge-dark">sedang dibuka</span>
                                                    @endif
                                                </td>
                                                <td>{{ optional($item->tanggal)->format('d/m/Y') }}</td>
                                                <td>{{ $item->pengeluarans->pluck('nomor')->implode(', ') ?: '-' }}</td>
                                                <td class="text-right">{{ $dihapus ? '-' : number_format($item->qty_barang) }}</td>
                                                <td>
                                                    @if ($dihapus)
                                                        <span class="badge badge-secondary">Dihapus {{ $item->deleted_at->format('d/m/Y') }}</span>
                                                    @elseif ($item->is_terima)
                                                        <span class="badge badge-success">Diterima</span>
                                                    @elseif ($item->status_pengiriman === 'verified')
                                                        <span class="badge badge-primary">Proses Kirim</span>
                                                    @else
                                                        <span class="badge badge-warning">Belum Diverifikasi</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if ($item->induk)
                                                        Ikut {{ $item->induk->nomor_surat_jalan }}
                                                    @elseif (isset($indukDiDaftar[$item->id]))
                                                        Induk
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="4" class="text-right">Total qty surat jalan aktif / qty order</th>
                                            <th class="text-right {{ $qtySjAktif === $qtyOrder ? 'text-success' : 'text-danger' }}">
                                                {{ number_format($qtySjAktif) }} / {{ number_format($qtyOrder) }}
                                            </th>
                                            <th colspan="2"></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif

                @can('edit.surat_jalan_customers')
                    @if ($sj->status_pengiriman === 'verified' && !$sj->is_terima)
                        <div class="card mt-3" id="form-penyelesaian">
                            <div class="card-header">
                                <h3 class="card-title">Penyelesaian Pengiriman oleh Admin</h3>
                            </div>
                            <form action="{{ route('surat_jalan_customers.complete', $sj->id) }}" method="POST"
                                enctype="multipart/form-data">
                                @csrf
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="nama_penerima">Nama Penerima <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" id="nama_penerima" name="nama_penerima"
                                                    value="{{ old('nama_penerima') }}"
                                                    class="form-control @error('nama_penerima') is-invalid @enderror"
                                                    maxlength="255" required>
                                                @error('nama_penerima')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label for="jabatan_penerima">Jabatan Penerima <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" id="jabatan_penerima" name="jabatan_penerima"
                                                    value="{{ old('jabatan_penerima') }}"
                                                    class="form-control @error('jabatan_penerima') is-invalid @enderror"
                                                    maxlength="100" required>
                                                @error('jabatan_penerima')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label for="nomor_hp_penerima">Nomor HP Penerima <span
                                                        class="text-danger">*</span></label>
                                                <input type="tel" id="nomor_hp_penerima" name="nomor_hp_penerima"
                                                    value="{{ old('nomor_hp_penerima') }}"
                                                    class="form-control @error('nomor_hp_penerima') is-invalid @enderror"
                                                    maxlength="20" required>
                                                @error('nomor_hp_penerima')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                            <div class="form-group">
                                                <label for="photos">Foto Bukti Pengiriman <span
                                                        class="text-danger">*</span></label>
                                                <input type="file" id="photos" name="photos[]"
                                                    class="form-control-file @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror"
                                                    accept=".jpeg,.jpg,.png,.heic,image/jpeg,image/png,image/heic" multiple
                                                    required>
                                                <small class="form-text text-muted">Minimal 1 foto. Maksimal 5 MB per
                                                    foto.</small>
                                                <div id="selected-photo-preview" class="selected-photo-preview mt-3"
                                                    aria-live="polite" hidden>
                                                    <div id="selected-photo-count" class="selected-photo-count"></div>
                                                    <div id="selected-photo-grid" class="selected-photo-grid"></div>
                                                </div>
                                                @error('photos')
                                                    <div class="text-danger small">{{ $message }}</div>
                                                @enderror
                                                @error('photos.*')
                                                    <div class="text-danger small">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-12">
                                            <div class="form-group border rounded bg-light p-3 mb-0">
                                                <label for="delivery-pdfs">
                                                    Lampiran PDF Bukti Pengiriman <span class="text-danger">*</span>
                                                </label>
                                                <input type="file" id="delivery-pdfs" name="pdfs[]"
                                                    class="form-control-file @error('pdfs') is-invalid @enderror @error('pdfs.*') is-invalid @enderror"
                                                    accept=".pdf,application/pdf" multiple required>
                                                <small class="form-text text-muted">
                                                    Pilih satu atau beberapa file PDF. Maksimal 10 MB per file.
                                                </small>
                                                @error('pdfs')
                                                    <div class="text-danger small">{{ $message }}</div>
                                                @enderror
                                                @error('pdfs.*')
                                                    <div class="text-danger small">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-footer text-right">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-check"></i> Simpan dan Selesaikan
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                @endcan

                @if ($sj->is_terima)
                    <div class="card mt-3">
                        <div class="card-header">
                            <h3 class="card-title">Detail Penerimaan</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-sm">
                                        <tr>
                                            <th style="width:220px">Nama Penerima</th>
                                            <td>{{ $sj->nama_penerima ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th style="width:220px">Jabatan Penerima</th>
                                            <td>{{ $sj->nama_jabatan_penerima ?? '-' }}</td>
                                        </tr>


                                        <tr>
                                            <th>Nomor HP Penerima</th>
                                            <td>{{ $sj->nomor_hp_penerima ?? '-' }}</td>
                                        </tr>

                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <table class="table table-sm">

                                        <tr>
                                            <th>Nama Kepala Sekolah</th>
                                            <td>{{ $sj->nama_kepala_sekolah ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Nomor HP Kepala Sekolah</th>
                                            <td>{{ $sj->nomor_hp_kepala_sekolah ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Tanggal Terkirim</th>
                                            <td>{{ optional($sj->tanggal_terkirim)->format('d/m/Y H:i') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <div class="form-group mt-2">
                                <label>Foto Bukti Pengiriman</label>
                                @php
                                    $images = $sj->images()->get();
                                @endphp
                                @if ($images->count())
                                    <div class="image-preview-wrapper">
                                        {{-- <div class="image-preview-title">Foto Tersimpan</div> --}}
                                        <div class="image-preview-grid">
                                            @foreach ($images as $media)
                                                @php $src = asset('storage/' . ltrim($media->path, '/')); @endphp
                                                <div class="image-preview-item">
                                                    <button type="button" class="image-preview-button"
                                                        data-photo-modal-open data-src="{{ $src }}"
                                                        data-title="Bukti Pengiriman {{ $loop->iteration }}"
                                                        data-download-name="{{ basename($media->path) }}"
                                                        aria-label="Lihat foto bukti pengiriman {{ $loop->iteration }}">
                                                        <img src="{{ $src }}"
                                                            alt="Bukti Pengiriman {{ $loop->iteration }}">
                                                        <span class="image-preview-zoom" aria-hidden="true">
                                                            <i class="fas fa-search-plus"></i>
                                                        </span>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="photo-modal" id="delivery-photo-modal" role="dialog" aria-modal="true"
                                        aria-hidden="true" aria-labelledby="delivery-photo-modal-title" hidden>
                                        <div class="photo-modal-backdrop" data-photo-modal-close></div>
                                        <div class="photo-modal-dialog" role="document">
                                            <div class="photo-modal-header">
                                                <h4 class="photo-modal-title" id="delivery-photo-modal-title">Bukti
                                                    Pengiriman</h4>
                                                <button type="button" class="photo-modal-close" data-photo-modal-close
                                                    aria-label="Tutup">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                            <div class="photo-modal-body">
                                                <img id="delivery-photo-modal-image" class="photo-modal-image"
                                                    src="" alt="">
                                            </div>
                                            <div class="photo-modal-footer">
                                                <a id="delivery-photo-modal-download" class="btn btn-primary btn-sm"
                                                    href="#" download>
                                                    <i class="fas fa-download"></i> Download
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="text-muted">Belum ada foto bukti yang tersimpan.</div>
                                @endif
                            </div>

                            <div class="form-group mt-4">
                                <label>Lampiran PDF Bukti Pengiriman</label>
                                @if ($sj->deliveryPdfs->isNotEmpty())
                                    <div class="list-group">
                                        @foreach ($sj->deliveryPdfs as $pdf)
                                            @php
                                                $pdfUrl = asset('storage/' . ltrim($pdf->path, '/'));
                                                $pdfName = $pdf->original_name ?: basename($pdf->path);
                                            @endphp
                                            <div
                                                class="list-group-item d-flex justify-content-between align-items-center flex-wrap">
                                                <div class="mr-3">
                                                    <i class="fas fa-file-pdf text-danger mr-2"></i>
                                                    <span>{{ $pdfName }}</span>
                                                    @if ($pdf->size)
                                                        <small class="text-muted ml-2">
                                                            {{ number_format($pdf->size / 1048576, 2) }} MB
                                                        </small>
                                                    @endif
                                                </div>
                                                <a href="{{ $pdfUrl }}" target="_blank" rel="noopener"
                                                    class="btn btn-outline-danger btn-sm mt-2 mt-sm-0">
                                                    <i class="fas fa-eye"></i> Lihat PDF
                                                </a>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-muted">Belum ada lampiran PDF yang tersimpan.</div>
                                @endif
                            </div>

                            {{-- Peta Lokasi Pengiriman --}}
                            @if ($sj->latitude && $sj->longitude)
                                <div class="form-group mt-4">
                                    <label><i class="fas fa-map-marker-alt"></i> Lokasi Pengiriman</label>
                                    <div id="map" style="height: 400px; border-radius: 8px; overflow: hidden;">
                                    </div>
                                    <small class="text-muted d-block mt-2">
                                        Koordinat: {{ $sj->latitude }}, {{ $sj->longitude }}
                                    </small>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Dokumen tambahan: bisa ditambah kapan saja, walau pengiriman sudah selesai --}}
                <div class="card mt-3" id="dokumen-tambahan">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title mb-0"><i class="fas fa-paperclip"></i> Dokumen Tambahan
                            ({{ $sj->dokumenTambahans->count() }})</h3>
                        @can('edit.surat_jalan_customers')
                            <a href="{{ route('surat_jalan_customers.dokumen_tambahan', $sj->id) }}"
                                class="btn btn-primary btn-sm mt-2 mt-sm-0">
                                <i class="fas fa-plus"></i> Tambah Dokumen
                            </a>
                        @endcan
                    </div>
                    <div class="card-body">
                        @if ($sj->dokumenTambahans->isEmpty())
                            <div class="text-muted">Belum ada dokumen tambahan.</div>
                        @else
                            <div class="doc-grid">
                                @foreach ($sj->dokumenTambahans as $doc)
                                    @php
                                        $docUrl = asset('storage/' . ltrim($doc->path, '/'));
                                        $docName = $doc->original_name ?: basename($doc->path);
                                        $docExt = strtolower(pathinfo($doc->path, PATHINFO_EXTENSION));
                                        $docIsPdf = $docExt === 'pdf' || $doc->mime_type === 'application/pdf';
                                    @endphp
                                    <div class="doc-card">
                                        <button type="button" class="doc-thumb" data-doc-open data-src="{{ $docUrl }}"
                                            data-type="{{ $docIsPdf ? 'pdf' : 'image' }}" data-title="{{ $docName }}"
                                            aria-label="Pratinjau {{ $docName }}">
                                            @if ($docIsPdf)
                                                <span class="doc-thumb-pdf">
                                                    <i class="fas fa-file-pdf"></i>
                                                    <span>PDF</span>
                                                </span>
                                            @else
                                                <img src="{{ $docUrl }}" alt="{{ $docName }}" loading="lazy">
                                            @endif
                                            <span class="doc-thumb-zoom" aria-hidden="true"><i
                                                    class="fas fa-search-plus"></i></span>
                                        </button>
                                        <div class="doc-meta">
                                            <div class="doc-name" title="{{ $docName }}">{{ $docName }}</div>
                                            <div class="doc-sub">
                                                @if ($doc->size)
                                                    {{ number_format($doc->size / 1048576, 2) }} MB &middot;
                                                @endif
                                                {{ optional($doc->created_at)->format('d/m/Y H:i') }}
                                            </div>
                                            <div class="doc-actions">
                                                <a href="{{ $docUrl }}" target="_blank" rel="noopener"
                                                    class="btn btn-outline-primary btn-xs">
                                                    <i class="fas fa-eye"></i> Buka
                                                </a>
                                                <a href="{{ $docUrl }}" download="{{ $docName }}"
                                                    class="btn btn-outline-secondary btn-xs">
                                                    <i class="fas fa-download"></i> Unduh
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Daftar barang dari seluruh Pengeluaran yang dipilih --}}
                <div class="card mt-3">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Barang Pengeluaran</h3>
                    </div>
                    <div class="card-body">
                        @if ($outs->isNotEmpty())
                            <div class="mb-3">
                                <strong>Pengeluaran:</strong>
                                @foreach ($outs as $selectedOut)
                                    <span class="badge badge-info mr-1">
                                        {{ $selectedOut->nomor }}
                                        ({{ optional($selectedOut->tanggal)->format('d/m/Y') }})
                                    </span>
                                @endforeach
                            </div>

                            @php $i = 1; @endphp

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:50px;" class="text-center">No</th>
                                            <th style="width:180px;">Nomor Pengeluaran</th>
                                            <th>Barang</th>
                                            <th>Varian</th>
                                            <th class="text-right" style="width:120px;">Qty</th>
                                            <th style="width:120px;">Satuan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($outs as $selectedOut)
                                            @foreach ($selectedOut->barangs->whereNull('parent_id') as $parent)
                                                <tr style="font-weight:600;background:#fafafa;">
                                                    <td class="text-center">{{ $i++ }}</td>
                                                    <td>{{ $selectedOut->nomor }}</td>
                                                    <td>{{ optional($parent->barang)->nama_barang ?? '-' }}</td>
                                                    <td></td>
                                                    <td class="text-right">
                                                        {{ $parent->children->isNotEmpty() ? (int) $parent->children->sum('qty') : (int) $parent->qty }}
                                                    </td>
                                                    <td>{{ $parent->satuan ?? (optional($parent->barang)->satuan ?? '') }}
                                                    </td>
                                                </tr>
                                                @foreach ($parent->children as $child)
                                                    <tr>
                                                        <td></td>
                                                        <td>{{ $selectedOut->nomor }}</td>
                                                        <td>&raquo; {{ optional($parent->barang)->nama_barang ?? '-' }}
                                                        </td>
                                                        <td>{{ optional($child->varianBarang)->nama_varian ?? optional($child->varianBarang)->barcode_varian }}
                                                        </td>
                                                        <td class="text-right">{{ (int) $child->qty }}</td>
                                                        <td>{{ $child->satuan ?? ($parent->satuan ?? (optional($parent->barang)->satuan ?? '')) }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-muted">Pengeluaran terkait tidak ditemukan atau belum ada item.</div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
    @include('outbound.surat_jalan_customers.partials.dokumen_modal')
@endsection

@push('css')
    @include('outbound.surat_jalan_customers.partials.dokumen_style')
    {{-- Leaflet CSS --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

    <style>
        .image-preview-wrapper {
            margin-top: .5rem;
        }

        .image-preview-title {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
            color: #1f2937;
        }

        .image-preview-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .75rem;
        }

        @media (max-width: 992px) {
            .image-preview-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 576px) {
            .image-preview-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .image-preview-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        }

        .image-preview-button {
            position: relative;
            display: block;
            width: 100%;
            padding: 0;
            border: 0;
            background: transparent;
            cursor: zoom-in;
        }

        .image-preview-button:focus {
            outline: 3px solid rgba(59, 130, 246, 0.45);
            outline-offset: 2px;
        }

        .image-preview-button img {
            display: block;
            width: 100%;
        }

        .image-preview-zoom {
            position: absolute;
            right: .5rem;
            bottom: .5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 999px;
            color: #fff;
            background: rgba(15, 23, 42, 0.72);
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.24);
        }

        .selected-photo-count {
            margin-bottom: .5rem;
            font-size: .875rem;
            font-weight: 600;
            color: #374151;
        }

        .selected-photo-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .75rem;
        }

        .selected-photo-item {
            min-width: 0;
            overflow: hidden;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background: #f8f9fa;
        }

        .selected-photo-image-wrapper {
            position: relative;
            height: 140px;
            background: #e9ecef;
        }

        .selected-photo-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .selected-photo-fallback {
            display: none;
            align-items: center;
            justify-content: center;
            height: 100%;
            padding: 1rem;
            color: #6c757d;
            text-align: center;
            font-size: .8rem;
        }

        .selected-photo-item.preview-unavailable .selected-photo-image {
            display: none;
        }

        .selected-photo-item.preview-unavailable .selected-photo-fallback {
            display: flex;
        }

        .selected-photo-name {
            padding: .5rem;
            overflow: hidden;
            color: #495057;
            font-size: .8rem;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        @media (max-width: 576px) {
            .selected-photo-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .selected-photo-image-wrapper {
                height: 120px;
            }
        }

        body.photo-modal-open {
            overflow: hidden;
        }

        .photo-modal {
            position: fixed;
            inset: 0;
            z-index: 1060;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .photo-modal[hidden] {
            display: none;
        }

        .photo-modal-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.78);
        }

        .photo-modal-dialog {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            width: min(1100px, 100%);
            max-height: calc(100vh - 2rem);
            overflow: hidden;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.32);
        }

        .photo-modal-header,
        .photo-modal-footer {
            display: flex;
            align-items: center;
            padding: .75rem 1rem;
            border-color: #e5e7eb;
        }

        .photo-modal-header {
            justify-content: space-between;
            border-bottom: 1px solid #e5e7eb;
        }

        .photo-modal-footer {
            justify-content: flex-end;
            border-top: 1px solid #e5e7eb;
        }

        .photo-modal-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
            color: #111827;
        }

        .photo-modal-close {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            padding: 0;
            border: 0;
            border-radius: 6px;
            color: #374151;
            background: #f3f4f6;
        }

        .photo-modal-close:hover,
        .photo-modal-close:focus {
            color: #111827;
            background: #e5e7eb;
            outline: none;
        }

        .photo-modal-body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 260px;
            padding: 1rem;
            overflow: auto;
            background: #111827;
        }

        .photo-modal-image {
            display: block;
            max-width: 100%;
            max-height: calc(100vh - 190px);
            object-fit: contain;
            cursor: zoom-in;
        }

        .photo-modal-image.is-zoomed {
            max-width: none;
            max-height: none;
            cursor: zoom-out;
        }

        @media (max-width: 576px) {
            .photo-modal {
                padding: .5rem;
            }

            .photo-modal-dialog {
                max-height: calc(100vh - 1rem);
            }

            .photo-modal-body {
                min-height: 220px;
                padding: .5rem;
            }

            .photo-modal-image {
                max-height: calc(100vh - 170px);
            }
        }

        /* Leaflet Map Styling */
        #map {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .leaflet-popup-content-wrapper {
            border-radius: 8px;
        }

        .leaflet-popup-content {
            margin: 12px;
            font-size: 14px;
        }
    </style>
@endpush

@push('js')
    @include('outbound.surat_jalan_customers.partials.dokumen_script')
    {{-- Leaflet JS --}}
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <script>
        (function() {
            const input = document.getElementById('photos');
            const preview = document.getElementById('selected-photo-preview');
            const count = document.getElementById('selected-photo-count');
            const grid = document.getElementById('selected-photo-grid');
            let objectUrls = [];

            if (!input || !preview || !count || !grid) return;

            function clearPreview() {
                objectUrls.forEach(url => URL.revokeObjectURL(url));
                objectUrls = [];
                grid.replaceChildren();
            }

            input.addEventListener('change', function() {
                clearPreview();

                const files = Array.from(input.files || []);
                preview.hidden = files.length === 0;
                count.textContent = files.length === 1 ?
                    '1 foto dipilih' :
                    `${files.length} foto dipilih`;

                files.forEach(function(file) {
                    const item = document.createElement('div');
                    item.className = 'selected-photo-item';

                    const imageWrapper = document.createElement('div');
                    imageWrapper.className = 'selected-photo-image-wrapper';

                    const image = document.createElement('img');
                    image.className = 'selected-photo-image';
                    image.alt = `Preview ${file.name}`;

                    const fallback = document.createElement('div');
                    fallback.className = 'selected-photo-fallback';
                    fallback.textContent =
                    'Preview tidak didukung browser, tetapi file tetap terpilih.';

                    const name = document.createElement('div');
                    name.className = 'selected-photo-name';
                    name.title = file.name;
                    name.textContent = file.name;

                    const objectUrl = URL.createObjectURL(file);
                    objectUrls.push(objectUrl);
                    image.src = objectUrl;
                    image.addEventListener('error', function() {
                        item.classList.add('preview-unavailable');
                    });

                    imageWrapper.append(image, fallback);
                    item.append(imageWrapper, name);
                    grid.appendChild(item);
                });
            });

            window.addEventListener('beforeunload', clearPreview);
        })();

        (function() {
            const modal = document.getElementById('delivery-photo-modal');
            if (!modal) return;

            const modalImage = document.getElementById('delivery-photo-modal-image');
            const modalTitle = document.getElementById('delivery-photo-modal-title');
            const downloadButton = document.getElementById('delivery-photo-modal-download');
            const closeButton = modal.querySelector('.photo-modal-close');
            let zoomed = false;

            function resetZoom() {
                zoomed = false;
                modalImage.classList.remove('is-zoomed');
                modalImage.style.width = '';
            }

            function openPhotoModal(button) {
                const src = button.getAttribute('data-src');
                const title = button.getAttribute('data-title') || 'Bukti Pengiriman';
                const downloadName = button.getAttribute('data-download-name') || 'bukti-pengiriman';

                resetZoom();
                modalTitle.textContent = title;
                modalImage.src = src;
                modalImage.alt = title;
                downloadButton.href = src;
                downloadButton.setAttribute('download', downloadName);
                modal.hidden = false;
                modal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('photo-modal-open');
                closeButton.focus();
            }

            function closePhotoModal() {
                modal.hidden = true;
                modal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('photo-modal-open');
                modalImage.src = '';
                modalImage.alt = '';
                downloadButton.href = '#';
                resetZoom();
            }

            document.querySelectorAll('[data-photo-modal-open]').forEach(button => {
                button.addEventListener('click', () => openPhotoModal(button));
            });

            modal.querySelectorAll('[data-photo-modal-close]').forEach(button => {
                button.addEventListener('click', closePhotoModal);
            });

            modalImage.addEventListener('click', function() {
                if (!modalImage.src) return;

                zoomed = !zoomed;
                modalImage.classList.toggle('is-zoomed', zoomed);
                if (!zoomed) {
                    modalImage.style.width = '';
                    return;
                }

                const zoomWidth = Math.max(
                    modalImage.naturalWidth || 0,
                    Math.round(modalImage.clientWidth * 1.8)
                );

                if (zoomWidth > 0) {
                    modalImage.style.width = `${zoomWidth}px`;
                }
            });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && !modal.hidden) {
                    closePhotoModal();
                }
            });
        })();

        (function ensureSwal(cb) {
            if (typeof Swal !== 'undefined') return cb();
            var s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
            s.onload = cb;
            document.head.appendChild(s);
        })(function() {
            const token = '{{ csrf_token() }}';
            const vUrl = @json(route('surat_jalan_customers.verify', ['id' => ':id']));
            const uUrl = @json(route('surat_jalan_customers.unverify', ['id' => ':id']));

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
            const btnU = document.getElementById('btn-unverify');
            if (btnV) {
                btnV.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    Swal.fire({
                        title: 'Verifikasi dokumen?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, verifikasi',
                        cancelButtonText: 'Batal'
                    }).then(res => {
                        if (!res.isConfirmed) return;
                        const url = vUrl.replace(':id', id);
                        postJson(url).then(() => window.location.reload());
                    });
                });
            }
            if (btnU) {
                btnU.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    Swal.fire({
                        title: 'Batalkan verifikasi?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, batalkan',
                        cancelButtonText: 'Batal'
                    }).then(res => {
                        if (!res.isConfirmed) return;
                        const url = uUrl.replace(':id', id);
                        postJson(url).then(() => window.location.reload());
                    });
                });
            }
        });

        // Initialize Leaflet Map
        @if ($sj->is_terima && $sj->latitude && $sj->longitude)
            (function() {
                const lat = {{ $sj->latitude }};
                const lng = {{ $sj->longitude }};
                const customerName = @json($sj->nama_customer ?? 'Lokasi Pengiriman');
                const deliveryDate = @json(optional($sj->tanggal_terkirim)->format('d/m/Y H:i'));

                // Initialize map
                const map = L.map('map').setView([lat, lng], 15);

                // Add OpenStreetMap tile layer
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                    maxZoom: 19,
                }).addTo(map);

                // Custom marker icon (optional - using default blue marker)
                const customIcon = L.icon({
                    iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
                    iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
                    shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
                    iconSize: [25, 41],
                    iconAnchor: [12, 41],
                    popupAnchor: [1, -34],
                    shadowSize: [41, 41]
                });

                // Add marker
                const marker = L.marker([lat, lng], {
                    icon: customIcon
                }).addTo(map);

                // Add popup with delivery information
                const popupContent = `
                    <div style="min-width: 200px;">
                        <strong style="font-size: 15px; color: #2563eb;">${customerName}</strong><br>
                        <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #e5e7eb;">
                            <small style="color: #6b7280;">
                                <i class="fas fa-calendar-check"></i> ${deliveryDate || 'Tanggal tidak tersedia'}
                            </small><br>
                            <small style="color: #6b7280;">
                                <i class="fas fa-map-pin"></i> ${lat.toFixed(6)}, ${lng.toFixed(6)}
                            </small>
                        </div>
                    </div>
                `;

                marker.bindPopup(popupContent).openPopup();

                // Add circle to show accuracy radius (optional)
                L.circle([lat, lng], {
                    color: '#3b82f6',
                    fillColor: '#93c5fd',
                    fillOpacity: 0.2,
                    radius: 100 // 100 meters radius
                }).addTo(map);

                // Fix map display issues that sometimes occur
                setTimeout(() => {
                    map.invalidateSize();
                }, 100);
            })();
        @endif
    </script>
@endpush
