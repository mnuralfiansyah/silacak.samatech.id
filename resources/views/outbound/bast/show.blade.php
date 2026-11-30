@extends('layouts.app')

@section('title', 'Detail Serah Terima BAST')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-file-signature text-primary"></i> Detail Serah Terima BAST</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('basts.index') }}">Serah Terima BAST</a></li>
                        <li class="breadcrumb-item active">Detail</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-info-circle"></i> Informasi Penyerahan</h3>
                    <div class="card-tools">
                        @can('edit.basts')
                            <a href="{{ route('basts.edit', $bast->id) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                        @endcan
                        <a href="{{ route('basts.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 col-md-3">Diserahkan pada</dt>
                        <dd class="col-sm-8 col-md-9">{{ $bast->tanggal_serah->format('d-m-Y') }}, {{ $bast->jam_singkat }} WIB</dd>

                        <dt class="col-sm-4 col-md-3">Diterima oleh</dt>
                        <dd class="col-sm-8 col-md-9">{{ $bast->diterima_oleh }}</dd>

                        <dt class="col-sm-4 col-md-3">Dokumen</dt>
                        <dd class="col-sm-8 col-md-9">
                            <a href="#kartuDokumen"><i class="far fa-copy"></i> {{ $bast->dokumens->count() }} file</a>
                        </dd>

                        <dt class="col-sm-4 col-md-3">Diinput oleh</dt>
                        <dd class="col-sm-8 col-md-9">{{ $bast->creator?->name ?? '-' }} &middot; {{ $bast->created_at?->format('d-m-Y H:i') }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card" id="kartuDokumen">
                <div class="card-header">
                    <h3 class="card-title"><i class="far fa-copy"></i> Dokumen BAST ({{ $bast->dokumens->count() }})</h3>
                </div>
                <div class="card-body">
                    @if ($bast->dokumens->isEmpty())
                        <p class="text-muted mb-0">Belum ada dokumen.</p>
                    @else
                        {{-- Tanpa JavaScript tetap tampil sebagai daftar tautan; skrip menggantinya jadi kartu pratinjau. --}}
                        <ul class="bast-file-grid" id="gridDokumen" aria-label="Dokumen BAST">
                            @foreach ($bast->dokumens as $dokumen)
                                <li><a href="{{ route('basts.dokumen', [$bast->id, $dokumen->id]) }}" target="_blank" rel="noopener"><i class="far fa-file-alt"></i> {{ $dokumen->nama }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-school"></i> Sekolah ({{ $bast->customers->count() }})</h3>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>NPSN</th>
                                    <th>Nama Sekolah</th>
                                    <th>Kota</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($bast->customers->sortBy('nama_customer')->values() as $customer)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $customer->npsn ?: '-' }}</td>
                                        <td class="font-weight-bold">{{ $customer->nama_customer }}</td>
                                        <td>{{ $customer->kota?->nama_kota ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada sekolah.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('outbound.bast._dokumen')
</div>
@endsection

@push('js')
<script>
(function () {
    const B = window.BastDokumen;
    const grid = document.getElementById('gridDokumen');
    const dokumen = @json($bast->dokumens->map->dataPratinjau()->values())
        .map((d) => Object.assign({ kunci: 'd' + d.id }, d));
    if (!grid || !dokumen.length) return;

    const opsi = { onBuka: (item) => B.pratinjau(dokumen, dokumen.indexOf(item)) };
    grid.replaceChildren(...dokumen.map((item) => B.buatTile(item, opsi)));
    dokumen.forEach((item) => B.siapkanThumbnail(item, (siap) => {
        const kartu = grid.querySelector('[data-kunci="' + siap.kunci + '"]');
        if (kartu) kartu.replaceWith(B.buatTile(siap, opsi));
    }));
})();
</script>
@endpush
