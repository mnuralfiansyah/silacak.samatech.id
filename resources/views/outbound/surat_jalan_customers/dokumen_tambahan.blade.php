@extends('layouts.app')

@section('title', 'Dokumen Tambahan Surat Jalan')

@section('content')
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0"><i class="fas fa-paperclip text-info"></i> Dokumen Tambahan</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i>
                                    Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('surat_jalan_customers.index') }}">Surat
                                    Jalan</a></li>
                            <li class="breadcrumb-item"><a
                                    href="{{ route('surat_jalan_customers.show', $sj->id) }}">Detail</a></li>
                            <li class="breadcrumb-item active">Dokumen Tambahan</li>
                        </ol>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div>
                                <strong>SJC:</strong> {{ $sj->nomor_surat_jalan ?? '-' }}<br>
                                <strong>Sekolah:</strong>
                                {{ $sj->nama_customer ?? (optional($sj->customer)->nama_customer ?? '-') }}
                            </div>
                            <div class="mt-2 mt-sm-0">
                                <a href="{{ route('surat_jalan_customers.show', $sj->id) }}"
                                    class="btn btn-secondary btn-sm">
                                    <i class="fas fa-arrow-left"></i> Kembali ke Detail
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                @can('edit.surat_jalan_customers')
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-cloud-upload-alt"></i> Upload Dokumen Baru</h3>
                        </div>
                        <form action="{{ route('surat_jalan_customers.dokumen_tambahan.store', $sj->id) }}" method="POST"
                            enctype="multipart/form-data" id="form-upload-dokumen">
                            @csrf
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="dokumen">Pilih Gambar / PDF <span class="text-danger">*</span></label>
                                    <div class="custom-file">
                                        <input type="file"
                                            class="custom-file-input @error('dokumen') is-invalid @enderror" id="dokumen"
                                            name="dokumen[]" multiple
                                            accept=".jpg,.jpeg,.png,.heic,.webp,.pdf,image/*,application/pdf" required>
                                        <label class="custom-file-label" for="dokumen" id="dokumen-label">Belum ada file
                                            dipilih</label>
                                    </div>
                                    <small class="text-muted d-block mt-2">
                                        Format: JPG, JPEG, PNG, HEIC, WEBP, atau PDF. Maksimal 10 MB per file. Bisa pilih
                                        beberapa file sekaligus.
                                    </small>
                                    @error('dokumen')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                    @error('dokumen.*')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div id="upload-preview-wrapper" class="mt-3" hidden>
                                    <label class="d-block">Pratinjau File Dipilih</label>
                                    <div class="doc-grid" id="upload-preview-grid"></div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary" id="btn-upload-dokumen">
                                    <i class="fas fa-upload"></i> Upload Dokumen
                                </button>
                                <a href="{{ route('surat_jalan_customers.show', $sj->id) }}"
                                    class="btn btn-default">Batal</a>
                            </div>
                        </form>
                    </div>
                @endcan

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-folder-open"></i> Dokumen Tersimpan
                            ({{ $sj->dokumenTambahans->count() }})</h3>
                    </div>
                    <div class="card-body">
                        @if ($sj->dokumenTambahans->isEmpty())
                            <div class="text-muted">Belum ada dokumen tambahan yang diunggah.</div>
                        @else
                            <div class="doc-grid">
                                @foreach ($sj->dokumenTambahans as $doc)
                                    @php
                                        $url = asset('storage/' . ltrim($doc->path, '/'));
                                        $name = $doc->original_name ?: basename($doc->path);
                                        $ext = strtolower(pathinfo($doc->path, PATHINFO_EXTENSION));
                                        $isPdf = $ext === 'pdf' || $doc->mime_type === 'application/pdf';
                                    @endphp
                                    <div class="doc-card">
                                        <button type="button" class="doc-thumb" data-doc-open data-src="{{ $url }}"
                                            data-type="{{ $isPdf ? 'pdf' : 'image' }}" data-title="{{ $name }}"
                                            aria-label="Pratinjau {{ $name }}">
                                            @if ($isPdf)
                                                <span class="doc-thumb-pdf">
                                                    <i class="fas fa-file-pdf"></i>
                                                    <span>PDF</span>
                                                </span>
                                            @else
                                                <img src="{{ $url }}" alt="{{ $name }}" loading="lazy">
                                            @endif
                                            <span class="doc-thumb-zoom" aria-hidden="true"><i
                                                    class="fas fa-search-plus"></i></span>
                                        </button>
                                        <div class="doc-meta">
                                            <div class="doc-name" title="{{ $name }}">{{ $name }}</div>
                                            <div class="doc-sub">
                                                @if ($doc->size)
                                                    {{ number_format($doc->size / 1048576, 2) }} MB &middot;
                                                @endif
                                                {{ optional($doc->created_at)->format('d/m/Y H:i') }}
                                            </div>
                                            <div class="doc-actions">
                                                <a href="{{ $url }}" target="_blank" rel="noopener"
                                                    class="btn btn-outline-primary btn-xs">
                                                    <i class="fas fa-eye"></i> Buka
                                                </a>
                                                <a href="{{ $url }}" download="{{ $name }}"
                                                    class="btn btn-outline-secondary btn-xs">
                                                    <i class="fas fa-download"></i> Unduh
                                                </a>
                                                @can('edit.surat_jalan_customers')
                                                    <button type="submit" form="form-hapus-dokumen-{{ $doc->id }}"
                                                        class="btn btn-outline-danger btn-xs btn-hapus-dokumen"
                                                        data-name="{{ $name }}">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </button>
                                                @endcan
                                            </div>
                                        </div>
                                    </div>
                                    @can('edit.surat_jalan_customers')
                                        <form id="form-hapus-dokumen-{{ $doc->id }}"
                                            action="{{ route('surat_jalan_customers.dokumen_tambahan.destroy', [$sj->id, $doc->id]) }}"
                                            method="POST" class="d-none">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                    @endcan
                                @endforeach
                            </div>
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
@endpush

@push('js')
    @include('outbound.surat_jalan_customers.partials.dokumen_script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const input = document.getElementById('dokumen');
            const label = document.getElementById('dokumen-label');
            const wrapper = document.getElementById('upload-preview-wrapper');
            const grid = document.getElementById('upload-preview-grid');

            if (input) {
                input.addEventListener('change', function() {
                    const files = Array.from(input.files || []);
                    grid.innerHTML = '';

                    if (!files.length) {
                        label.textContent = 'Belum ada file dipilih';
                        wrapper.hidden = true;
                        return;
                    }

                    label.textContent = files.length === 1 ? files[0].name : files.length + ' file dipilih';
                    wrapper.hidden = false;

                    files.forEach(function(file) {
                        const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);

                        const card = document.createElement('div');
                        card.className = 'doc-card';

                        const thumb = document.createElement('div');
                        thumb.className = 'doc-thumb doc-thumb-static';

                        if (isPdf) {
                            thumb.innerHTML =
                                '<span class="doc-thumb-pdf"><i class="fas fa-file-pdf"></i><span>PDF</span></span>';
                        } else {
                            const img = document.createElement('img');
                            img.alt = file.name;
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                img.src = e.target.result;
                            };
                            reader.readAsDataURL(file);
                            thumb.appendChild(img);
                        }

                        const meta = document.createElement('div');
                        meta.className = 'doc-meta';

                        const nameEl = document.createElement('div');
                        nameEl.className = 'doc-name';
                        nameEl.title = file.name;
                        nameEl.textContent = file.name;

                        const subEl = document.createElement('div');
                        subEl.className = 'doc-sub';
                        subEl.textContent = (file.size / 1048576).toFixed(2) + ' MB';

                        meta.appendChild(nameEl);
                        meta.appendChild(subEl);
                        card.appendChild(thumb);
                        card.appendChild(meta);
                        grid.appendChild(card);
                    });
                });
            }

            document.querySelectorAll('.btn-hapus-dokumen').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    const name = btn.getAttribute('data-name') || 'dokumen ini';
                    if (!confirm('Hapus ' + name + ' ?')) {
                        e.preventDefault();
                    }
                });
            });

            const form = document.getElementById('form-upload-dokumen');
            if (form) {
                form.addEventListener('submit', function() {
                    const btn = document.getElementById('btn-upload-dokumen');
                    if (btn) {
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengunggah...';
                    }
                });
            }
        });
    </script>
@endpush
