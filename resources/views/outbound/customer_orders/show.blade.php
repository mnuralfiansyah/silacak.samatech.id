@extends('layouts.app')

@section('title', 'Detail Order Sekolah')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Detail Order Sekolah</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('customer_orders.index') }}">Order Sekolah</a>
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

        <section class="content">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <div>
                            <strong>Order:</strong> {{ $co->nomor ?? '(Auto Number)' }}<br>
                            <strong>Tanggal:</strong>
                            {{ \Carbon\Carbon::parse($co->tanggal)->locale('id')->translatedFormat('d/m/Y') }}
                            @if ($co->tanggal_deadline)
                                <span class="ml-3"><strong>Deadline:</strong>
                                    {{ \Carbon\Carbon::parse($co->tanggal_deadline)->locale('id')->translatedFormat('d/m/Y') }}</span>
                            @endif
                        </div>
                        <div class="mt-2 mt-sm-0">
                            <a href="{{ route('customer_orders.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
                            @if (\Illuminate\Support\Facades\Route::has('customer_orders.print'))
                                <a href="{{ route('customer_orders.print', $co->id) }}" target="_blank"
                                    class="btn btn-outline-primary btn-sm" id="btn-print-pdf"
                                    data-base-url="{{ route('customer_orders.print', $co->id) }}">
                                    <i class="fas fa-print"></i> Cetak PDF
                                </a>
                            @endif
                            @if (!$co->is_verified)
                                @can('edit.customer_orders')
                                    <a href="{{ route('customer_orders.edit', $co->id) }}"
                                        class="btn btn-primary btn-sm">Ubah</a>
                                    @if ($data_siswas->isNotEmpty())
                                        <a href="{{ route('customer_orders.ukuran_siswa.edit', $co->id) }}"
                                            class="btn btn-outline-primary btn-sm"><i class="fas fa-ruler"></i> Ukuran Siswa</a>
                                    @endif
                                @endcan
                            @endif
                            @can('edit.customer_orders')
                                {{-- Proyek rakitan selesai lewat validasi berita acara, bukan form ini. --}}
                                @if (! $co->isRakitan() && $co->status_order === 'proses_kirim')
                                    <a href="#form-penyelesaian-order" class="btn btn-success btn-sm">
                                        <i class="fas fa-flag-checkered"></i> Selesaikan Order
                                    </a>
                                @endif
                            @endcan
                            @can('verifikasi.customer_orders')
                                @if (!$co->is_verified)
                                    <button type="button" class="btn btn-success btn-sm" id="btn-verify"
                                        data-id="{{ $co->id }}">Verifikasi</button>
                                @else
                                    @if (!$co->is_selesai)
                                        <button type="button" class="btn btn-danger btn-sm" id="btn-unverify"
                                            data-id="{{ $co->id }}">Batalkan Verifikasi</button>
                                    @endif
                                @endif
                            @endcan
                            @if ($co->is_verified && (int) $co->active_surat_jalan_count === 0)
                                @if (!$co->is_selesai)
                                    @can('verifikasi.customer_orders')
                                        <button type="button" class="btn btn-info btn-sm" id="btn-complete"
                                            data-id="{{ $co->id }}">
                                            <i class="fas fa-check-double"></i> Tandai Pengeluaran Komplit
                                        </button>
                                    @endcan
                                @else
                                    @can('unverifikasi.customer_orders')
                                        <button type="button" class="btn btn-outline-warning btn-sm" id="btn-uncomplete"
                                            data-id="{{ $co->id }}">
                                            Batalkan Pengeluaran Komplit
                                        </button>
                                    @endcan
                                @endif
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <strong>Status Order:</strong>
                            <span class="badge {{ $co->status_order_badge }} ml-1">
                                {{ $co->status_order_label }}
                            </span>
                            @if ($co->isRakitan())
                                <div class="small text-muted mt-1" data-berita-acara>
                                    Berita acara: {{ \App\Models\CustomerOrder::BUKTI_TERIMA_STATUSES[$co->status_bukti_terima]['label'] }}.
                                    Order selesai saat berita acara dari sekolah divalidasi admin di menu Verifikasi Sekolah.
                                </div>
                            @endif
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6 class="mb-2">Sekolah</h6>
                                <table class="table table-borderless table-sm mb-3">
                                    <tr>
                                        <td style="width:160px;">Nama Sekolah</td>
                                        <td style="width:10px;">:</td>
                                        <td>{{ $co->nama_customer ?? (optional($co->customer)->nama_customer ?? '-') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width:160px;">Jenis Sekolah</td>
                                        <td style="width:10px;">:</td>
                                        <td>{{ $co->jenis_sekolah ?? (optional($co->customer)->jenis_sekolah ?? '-') }}
                                        </td>
                                    </tr>

                                    <tr>
                                        <td style="width:160px;">Jumlah Siswa</td>
                                        <td style="width:10px;">:</td>
                                        <td>{{ $co->jumlah_siswa }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width:160px;">&nbsp;&nbsp;&nbsp; - Pria</td>
                                        <td style="width:10px;">:</td>
                                        <td>{{ $co->jumlah_pria }}</td>
                                    </tr>
                                    <tr>
                                        <td style="width:160px;">&nbsp;&nbsp;&nbsp; - Wanita</td>
                                        <td style="width:10px;">:</td>
                                        <td>{{ $co->jumlah_wanita }}</td>
                                    </tr>


                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-2">Catatan</h6>
                                <div class="border rounded p-2" style="min-height:72px;">{{ $co->catatan ?? '-' }}</div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6 class="mb-2">Status Pengeluaran</h6>
                                <div class="border rounded p-2" style="min-height:72px;">
                                    @if ($co->is_selesai)
                                        <span class="badge badge-success mb-2">
                                            <i class="fas fa-check-double"></i> Pengeluaran Komplit
                                        </span>
                                        <div>
                                            {{ $co->selesai_manual ? 'Ditandai manual' : 'Selesai otomatis berdasarkan Qty Order' }}
                                        </div>
                                        <small class="text-muted">
                                            {{ optional($co->finisher)->name ?? '-' }}
                                            @if ($co->selesai_at)
                                                - {{ $co->selesai_at->format('d/m/Y H:i') }}
                                            @endif
                                        </small>
                                    @else
                                        <span class="badge badge-warning mb-2">
                                            <i class="fas fa-clock"></i> Pengeluaran Belum Komplit
                                        </span>
                                        <div class="text-muted">
                                            {{ (int) $co->verified_pengeluarans_count }} Pengeluaran terverifikasi
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-2">Status Surat Jalan</h6>
                                <div class="border rounded p-2" style="min-height:72px;">
                                    @if ((int) $co->active_surat_jalan_count > 0)
                                        <span class="badge badge-primary"><i class="fas fa-truck"></i> Sudah Dibuatkan Surat
                                            Jalan</span>
                                    @else
                                        <span class="badge badge-secondary"><i class="fas fa-minus-circle"></i> Belum
                                            Dibuatkan Surat Jalan</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h6 class="mb-2">Verifikasi Sekolah</h6>
                                <div class="border rounded p-2" style="min-height:72px;">
                                    @if ($co->is_verified_sekolah)
                                        <span class="badge badge-success mb-2"><i class="fas fa-check-circle"></i> Sudah
                                            Diverifikasi</span>
                                        <div>{{ optional($co->sekolahVerifier)->name ?? '-' }}</div>
                                        <small
                                            class="text-muted">{{ optional($co->verified_sekolah_at)->format('d/m/Y H:i') }}</small>
                                    @else
                                        <span class="badge badge-warning"><i class="fas fa-clock"></i> Belum
                                            Diverifikasi</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-2">Catatan Verifikasi Sekolah</h6>
                                <div class="border rounded p-2" style="min-height:72px;">
                                    {{ $co->catatan_verifikasi_sekolah ?? '-' }}</div>
                            </div>
                        </div>

                        @can('edit.customer_orders')
                            @if (! $co->isRakitan() && $co->status_order === 'proses_kirim')
                                <div class="card card-success card-outline mb-4" id="form-penyelesaian-order">
                                    <div class="card-header">
                                        <h3 class="card-title">Penyelesaian Order</h3>
                                    </div>
                                    <form action="{{ route('customer_orders.complete_delivery', $co->id) }}" method="POST"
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
                                                        <label for="photos">Foto Bukti Penerimaan <span
                                                                class="text-danger">*</span></label>
                                                        <input type="file" id="photos" name="photos[]"
                                                            class="form-control-file @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror"
                                                            accept=".jpeg,.jpg,.png,.heic,image/jpeg,image/png,image/heic"
                                                            multiple required>
                                                        <small class="form-text text-muted">Minimal 1 foto. Maksimal 5 MB per
                                                            foto.</small>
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
                                                        <label for="completion-pdfs">
                                                            Lampiran PDF Bukti Penerimaan <span class="text-danger">*</span>
                                                        </label>
                                                        <input type="file" id="completion-pdfs" name="pdfs[]"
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
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-check"></i> Simpan dan Selesaikan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        @endcan

                        @if (! $co->isRakitan() && $co->status_order === 'selesai')
                            <div class="card card-success card-outline mb-4">
                                <div class="card-header">
                                    <h3 class="card-title">Detail Penyelesaian Order</h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-sm table-borderless">
                                                <tr>
                                                    <th style="width:190px">Nama Penerima</th>
                                                    <td>{{ $co->nama_penerima ?? '-' }}</td>
                                                </tr>
                                                <tr>
                                                    <th>Jabatan Penerima</th>
                                                    <td>{{ $co->nama_jabatan_penerima ?? '-' }}</td>
                                                </tr>
                                                <tr>
                                                    <th>Nomor HP Penerima</th>
                                                    <td>{{ $co->nomor_hp_penerima ?? '-' }}</td>
                                                </tr>
                                                <tr>
                                                    <th>Diselesaikan</th>
                                                    <td>{{ optional($co->diterima_at)->format('d/m/Y H:i') ?? '-' }}</td>
                                                </tr>
                                                <tr>
                                                    <th>Oleh</th>
                                                    <td>{{ optional($co->deliveryCompleter)->name ?? '-' }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <strong>Foto Bukti Penerimaan</strong>
                                            <div class="row mt-2">
                                                @forelse($co->completionPhotos as $photo)
                                                    <div class="col-6 col-lg-4 mb-3">
                                                        <a href="{{ asset('storage/' . ltrim($photo->path, '/')) }}"
                                                            target="_blank">
                                                            <img src="{{ asset('storage/' . ltrim($photo->path, '/')) }}"
                                                                alt="Bukti penerimaan {{ $loop->iteration }}"
                                                                class="img-fluid rounded border">
                                                        </a>
                                                    </div>
                                                @empty
                                                    <div class="col-12 text-muted">Foto bukti tidak ditemukan.</div>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-4">
                                        <strong>Lampiran PDF Bukti Penerimaan</strong>
                                        <div class="list-group mt-2">
                                            @forelse($co->completionPdfs as $pdf)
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
                                                            <small
                                                                class="text-muted ml-2">{{ number_format($pdf->size / 1048576, 2) }}
                                                                MB</small>
                                                        @endif
                                                    </div>
                                                    <a href="{{ $pdfUrl }}" target="_blank" rel="noopener"
                                                        class="btn btn-outline-danger btn-sm mt-2 mt-sm-0">
                                                        <i class="fas fa-eye"></i> Lihat PDF
                                                    </a>
                                                </div>
                                            @empty
                                                <div class="list-group-item text-muted">Lampiran PDF tidak ditemukan.</div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @php
                            $parents = $co->items->whereNull('parent_id')->values();
                            $childrenByParent = $co->items->whereNotNull('parent_id')->groupBy('parent_id');
                        @endphp

                        <div class="col-12 col-sm-12">
                            <div class="card card-primary card-outline card-tabs">
                                <div class="card-header p-0 pt-1 border-bottom-0">
                                    <ul class="nav nav-tabs" id="custom-tabs-three-tab" role="tablist">
                                        <li class="nav-item">
                                            <a class="nav-link active" id="custom-tabs-three-home-tab" data-toggle="pill"
                                                href="#custom-tabs-three-home" role="tab"
                                                aria-controls="custom-tabs-three-home" aria-selected="true">Data
                                                Barang</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link " id="custom-tabs-three-profile-tab"
                                                data-toggle="pill" href="#custom-tabs-three-profile" role="tab"
                                                aria-controls="custom-tabs-three-profile" aria-selected="false">Data
                                                Siswa</a>
                                        </li>

                                    </ul>
                                </div>
                                <div class="card-body">
                                    <div class="tab-content" id="custom-tabs-three-tabContent">
                                        <div class="tab-pane fade  active show" id="custom-tabs-three-home" role="tabpanel"
                                            aria-labelledby="custom-tabs-three-home-tab">
                                            <div class="category-filter mt-2 mb-3">
                                                <div
                                                    class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                                                    <h6 class="mb-1"><i class="fas fa-filter"></i> Filter Kategori
                                                        Barang</h6>
                                                    <small class="text-muted">Kategori yang dicentang akan ditampilkan dan
                                                        dicetak.</small>
                                                </div>
                                                <div class="category-chip-wrap" id="category-filter">
                                                    @foreach ($categorySummaries as $category)
                                                        <button type="button"
                                                            class="category-chip {{ $category['class'] }} is-selected"
                                                            data-category-id="{{ $category['key'] }}"
                                                            aria-pressed="true">
                                                            <span class="category-chip-check"><i
                                                                    class="fas fa-check"></i></span>
                                                            <i class="{{ $category['icon'] }}"></i>
                                                            <span
                                                                class="category-chip-name">{{ $category['name'] }}</span>
                                                            <span class="category-chip-count">Qty
                                                                {{ $category['qty'] }}</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            </div>

                                            <div class="table-responsive mt-2">
                                                <table class="table table-striped table-bordered">
                                                    <thead class="thead-light">
                                                        <tr>
                                                            <th style="width:40px;">No</th>
                                                            <th>Barang</th>
                                                            {{-- <th style="width:160px;">Varian</th> --}}
                                                            {{-- <th style="width:100px;">Gender</th> --}}
                                                            <th style="width:100px;" class="text-right">Qty</th>
                                                            <th style="width:100px;">Satuan</th>
                                                            <th style="width:260px;">Catatan Verifikasi Sekolah</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse($parents as $idx => $item)
                                                            @php
                                                                $childs =
                                                                    $childrenByParent->get($item->id) ?? collect();
                                                                $namaBarang = $item->barang->nama_barang ?? '—';
                                                                $qtyDisplay =
                                                                    $childs->count() > 0
                                                                        ? $childs->sum('qty')
                                                                        : (int) $item->qty;
                                                                $categoryKey =
                                                                    optional($item->barang)->kategori_barang_id ?:
                                                                    'uncategorized';
                                                                $gender = strtoupper(
                                                                    optional($item->barang)->gender ?? '-',
                                                                );
                                                            @endphp
                                                            <tr class="order-item-row order-parent-row"
                                                                data-category-id="{{ $categoryKey }}">
                                                                <td class="align-middle order-row-number">
                                                                    {{ $idx + 1 }}</td>
                                                                <td class="align-middle">
                                                                    <strong>{{ $namaBarang }}</strong>
                                                                </td>
                                                                {{-- <td class="align-middle">—</td> --}}
                                                                {{-- <td class="align-middle">{{ $gender }}</td> --}}
                                                                <td class="align-middle text-right">{{ $qtyDisplay }}
                                                                </td>
                                                                <td class="align-middle">{{ $item->satuan ?? '—' }}</td>
                                                                <td class="align-middle">
                                                                    {{ $item->catatan_verifikasi_sekolah ?? '-' }}</td>
                                                            </tr>
                                                            @foreach ($childs as $ch)
                                                                @php $varLabel = optional($ch->varianBarang)->nama_varian ?? optional($ch->varianBarang)->barcode_varian ?? '—'; @endphp
                                                                <tr class="order-item-row"
                                                                    data-category-id="{{ $categoryKey }}">
                                                                    <td></td>
                                                                    <td class="pl-4">—
                                                                        {{ $ch->barang->nama_barang ?? '—' }}</td>
                                                                    <td>{{ $varLabel }}</td>
                                                                    <td>{{ strtoupper(optional($ch->barang)->gender ?? $gender) }}
                                                                    </td>
                                                                    <td class="text-right">{{ (int) $ch->qty }}</td>
                                                                    <td>{{ $ch->satuan ?? '—' }}</td>
                                                                    <td>{{ $ch->catatan_verifikasi_sekolah ?? '-' }}</td>
                                                                </tr>
                                                            @endforeach
                                                        @empty
                                                            <tr>
                                                                <td colspan="7" class="text-center">Tidak ada item.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                        <tr id="category-filter-empty" class="d-none">
                                                            <td colspan="7" class="text-center text-muted">Tidak ada
                                                                kategori yang dipilih.</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="custom-tabs-three-profile"
                                            role="tabpanel" aria-labelledby="custom-tabs-three-profile-tab">


                                            <table border="1" cellspacing="0" cellpadding="5"
                                                style="border-collapse: collapse; width: 100%; text-align: center;">
                                                <thead>
                                                    <tr>
                                                        <th rowspan="2">No</th>
                                                        <th rowspan="2">Nama Siswa</th>
                                                        <th rowspan="2">Jenis<br>Kelamin</th>
                                                        <th rowspan="2">Kelas</th>

                                                        <th colspan="2">Baju</th>
                                                        <th colspan="2">Celana</th>
                                                        <th colspan="2">Rok</th>

                                                        <th rowspan="2">Sepatu</th>
                                                        <th rowspan="2">Sabuk</th>
                                                        <th rowspan="2">Jilbab</th>
                                                        <th rowspan="2">Topi</th>
                                                        <th rowspan="2">Kaos<br>Kaki</th>
                                                        <th rowspan="2">Dasi</th>
                                                        <th rowspan="2">Tas</th>
                                                    </tr>
                                                    <tr>
                                                        <th>Uk.</th>
                                                        <th>Ket.</th>

                                                        <th>Uk.</th>
                                                        <th>Ket.</th>

                                                        <th>Uk.</th>
                                                        <th>Ket.</th>
                                                    </tr>
                                                </thead>

                                                <tbody>

                                                    @foreach ($data_siswas as $siswa)
                                                        <tr>
                                                            <td>{{$loop->iteration}}</td>
                                                            <td style="text-align: left;"> {{$siswa->nama_siswa}}</td>
                                                            <td>{{$siswa->jenis_kelamin}}</td>
                                                            <td>{{$siswa->tingkat_kelas}}</td>

                                                            <td>{{$siswa->ukuran_baju}}</td>
                                                            <td>{{$siswa->keterangan_baju}}</td>

                                                            <td>{{$siswa->ukuran_celana ?? "-"}}</td>
                                                            <td>{{$siswa->keterangan_celana ?? "-"}}</td>

                                                             <td>{{$siswa->ukuran_rok ?? "-"}}</td>
                                                            <td>{{$siswa->keterangan_rok ?? "-"}}</td>

                                                            <td>{{$siswa->ukuran_sepatu}}</td>
                                                             <td>{{$siswa->is_sabuk == 1 ? "V" : "-"}}</td>
                                                             <td>{{$siswa->is_jilbab == 1 ? "V" : "-"}}</td>
                                                             <td>{{$siswa->is_topi == 1 ? "V" : "-"}}</td>
                                                            <td>{{$siswa->is_kaos_kaki == 1 ? "V" : "-"}}</td>
                                                            <td>{{$siswa->is_dasi == 1 ? "V" : "-"}}</td>
                                                           <td>{{$siswa->is_tas == 1 ? "V" : "-"}}</td>
                                                        </tr>
                                                    @endforeach


                                                </tbody>
                                            </table>
                                        </div>

                                    </div>
                                </div>
                                <!-- /.card -->
                            </div>
                        </div>





                        <div class="row mt-4">
                            <div class="col-md-6">
                                <h6>Informasi Pencatatan</h6>
                                <table class="table table-borderless table-sm">
                                    <tr>
                                        <td style="width:140px;">Dibuat</td>
                                        <td style="width:10px;">:</td>
                                        <td>{{ $co->creator->name ?? '-' }} @if ($co->created_at)
                                                <small
                                                    class="text-muted">({{ \Carbon\Carbon::parse($co->created_at)->locale('id')->translatedFormat('d/m/Y H:i') }}
                                                    WIB)</small>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Diperbarui</td>
                                        <td>:</td>
                                        <td>{{ $co->updater->name ?? '-' }} @if ($co->updated_at)
                                                <small
                                                    class="text-muted">({{ \Carbon\Carbon::parse($co->updated_at)->locale('id')->translatedFormat('d/m/Y H:i') }}
                                                    WIB)</small>
                                            @endif
                                        </td>
                                    </tr>
                                    @if (!empty($co->deleted_at))
                                        <tr>
                                            <td>Dihapus</td>
                                            <td>:</td>
                                            <td>{{ $co->deleter->name ?? '-' }} <small
                                                    class="text-muted">({{ \Carbon\Carbon::parse($co->deleted_at)->locale('id')->translatedFormat('d/m/Y H:i') }}
                                                    WIB)</small></td>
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

@push('css')
    <style>
        .category-chip-wrap {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .category-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            border: 1px solid #adb5bd;
            border-radius: 999px;
            background: #f4f6f9;
            color: #495057;
            cursor: pointer;
            font-weight: 600;
            transition: opacity .15s ease, box-shadow .15s ease;
        }

        .category-chip:not(.is-selected) {
            opacity: .5;
            filter: grayscale(1);
        }

        .category-chip.is-selected {
            border-width: 2px;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, .18);
        }

        .category-chip-check {
            display: inline-flex;
            width: 22px;
            height: 22px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #28a745;
            color: #fff;
            font-size: 11px;
        }

        .category-chip:not(.is-selected) .category-chip-check {
            visibility: hidden;
        }

        .category-chip-count {
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(0, 0, 0, .1);
        }

        .category-chip.chip-baju {
            background: #e6f1fb;
            border-color: #85b7eb;
            color: #0c447c;
        }

        .category-chip.chip-celana {
            background: #e1f5ee;
            border-color: #5dcaa5;
            color: #085041;
        }

        .category-chip.chip-rok {
            background: #fbeaf0;
            border-color: #ed93b1;
            color: #72243e;
        }

        .category-chip.chip-sepatu {
            background: #faeeda;
            border-color: #ef9f27;
            color: #633806;
        }

        .category-chip.chip-tas {
            background: #eeedfe;
            border-color: #afa9ec;
            color: #3c3489;
        }

        .category-chip.chip-baju-olahraga {
            background: #fdede2;
            border-color: #f5a46b;
            color: #7a2e06;
        }

        .category-chip.chip-celana-olahraga {
            background: #eef6df;
            border-color: #9bcb5a;
            color: #3a5a0e;
        }

        .category-chip.chip-batik {
            background: #f5ece3;
            border-color: #c9a27c;
            color: #5c3714;
        }

        .category-chip.chip-rompi {
            background: #eceff6;
            border-color: #a3afcc;
            color: #2f3a5c;
        }
    </style>
@endpush

@push('js')
    <script>
        (() => {
            const filter = document.getElementById('category-filter');
            const printButton = document.getElementById('btn-print-pdf');
            if (!filter) return;

            const chips = Array.from(filter.querySelectorAll('.category-chip'));
            const itemRows = Array.from(document.querySelectorAll('.order-item-row'));
            const emptyRow = document.getElementById('category-filter-empty');

            function selectedCategories() {
                return chips
                    .filter(chip => chip.classList.contains('is-selected'))
                    .map(chip => chip.dataset.categoryId);
            }

            function applyCategoryFilter() {
                const selectedIds = selectedCategories();
                const selected = new Set(selectedIds);
                itemRows.forEach(row => {
                    row.classList.toggle('d-none', !selected.has(row.dataset.categoryId));
                });

                let rowNumber = 0;
                document.querySelectorAll('.order-parent-row').forEach(row => {
                    if (row.classList.contains('d-none')) return;
                    rowNumber++;
                    const numberCell = row.querySelector('.order-row-number');
                    if (numberCell) numberCell.textContent = String(rowNumber);
                });
                if (emptyRow) emptyRow.classList.toggle('d-none', selected.size > 0);

                if (printButton) {
                    const url = new URL(printButton.dataset.baseUrl, window.location.origin);
                    url.searchParams.set('categories', selectedIds.join(','));
                    printButton.href = url.toString();
                }
            }

            chips.forEach(chip => {
                chip.addEventListener('click', () => {
                    const selected = !chip.classList.contains('is-selected');
                    chip.classList.toggle('is-selected', selected);
                    chip.setAttribute('aria-pressed', selected ? 'true' : 'false');
                    applyCategoryFilter();
                });
            });

            applyCategoryFilter();
        })();

        (function ensureSwal(cb) {
            if (typeof Swal !== 'undefined') return cb();
            var s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
            s.onload = cb;
            document.head.appendChild(s);
        })(function() {
            const token = '{{ csrf_token() }}';
            const verifyUrlTmpl = @json(route('customer_orders.verify', ['id' => ':id']));
            const unverifyUrlTmpl = @json(route('customer_orders.unverify', ['id' => ':id']));
            const completeUrlTmpl = @json(route('customer_orders.complete', ['id' => ':id']));
            const uncompleteUrlTmpl = @json(route('customer_orders.uncomplete', ['id' => ':id']));

            function postJson(url, data) {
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
                        throw new Error(js.message || 'Terjadi kesalahan.');
                    }
                    return js;
                });
            }
            const btnVerify = document.getElementById('btn-verify');
            if (btnVerify) {
                btnVerify.addEventListener('click', function() {
                    const id = this.dataset.id;
                    Swal.fire({
                        title: 'Verifikasi Order?',
                        text: 'Order akan ditandai sebagai terverifikasi.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, verifikasi',
                        cancelButtonText: 'Batal'
                    }).then((res) => {
                        if (!res.isConfirmed) return;
                        Swal.showLoading();
                        postJson(verifyUrlTmpl.replace(':id', id), {}).then(js => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: js.message || 'Order diverifikasi.'
                            }).then(() => location.reload());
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
            const btnUnverify = document.getElementById('btn-unverify');
            if (btnUnverify) {
                btnUnverify.addEventListener('click', function() {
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
                    }).then((res) => {
                        if (!res.isConfirmed) return;
                        Swal.showLoading();
                        postJson(unverifyUrlTmpl.replace(':id', id), {
                            reason: res.value || null
                        }).then(js => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: js.message || 'Verifikasi dibatalkan.'
                            }).then(() => location.reload());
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
            const btnComplete = document.getElementById('btn-complete');
            if (btnComplete) {
                btnComplete.addEventListener('click', function() {
                    const id = this.dataset.id;
                    Swal.fire({
                        title: 'Tandai Pengeluaran komplit?',
                        text: 'Gunakan pilihan ini jika Pengeluaran dianggap selesai meskipun barang aktual berbeda dari Qty Order.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, tandai komplit',
                        cancelButtonText: 'Batal'
                    }).then((res) => {
                        if (!res.isConfirmed) return;
                        Swal.showLoading();
                        postJson(completeUrlTmpl.replace(':id', id), {}).then(js => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: js.message || 'Pengeluaran ditandai komplit.'
                            }).then(() => location.reload());
                        }).catch(e => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: e.message ||
                                    'Tidak dapat menandai Pengeluaran komplit.'
                            });
                        });
                    });
                });
            }
            const btnUncomplete = document.getElementById('btn-uncomplete');
            if (btnUncomplete) {
                btnUncomplete.addEventListener('click', function() {
                    const id = this.dataset.id;
                    Swal.fire({
                        title: 'Batalkan status komplit?',
                        text: 'Order tidak akan muncul pada pembuatan Surat Jalan sampai dinyatakan komplit kembali.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, batalkan',
                        cancelButtonText: 'Kembali'
                    }).then((res) => {
                        if (!res.isConfirmed) return;
                        Swal.showLoading();
                        postJson(uncompleteUrlTmpl.replace(':id', id), {}).then(js => {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: js.message || 'Status komplit dibatalkan.'
                            }).then(() => location.reload());
                        }).catch(e => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: e.message ||
                                    'Tidak dapat membatalkan status komplit.'
                            });
                        });
                    });
                });
            }
        });
    </script>
@endpush
