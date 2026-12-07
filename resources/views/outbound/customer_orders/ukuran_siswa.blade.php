{{--
    Edit ukuran siswa (Data Siswa) sebuah order sekolah. Qty barang berukuran ikut disesuaikan.
    $co: order, $jenis: jenis ukuran dari master barang, $siswa: baris customer_order_siswas + nama siswa.
--}}
@extends('layouts.app')

@section('title', 'Edit Ukuran Siswa - ' . $co->nomor)

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-7">
                    <h1 class="m-0"><i class="fas fa-ruler text-primary"></i> Edit Ukuran Siswa</h1>
                    <div class="text-muted">{{ $co->nomor }} &middot; {{ $co->nama_customer ?? optional($co->customer)->nama_customer }}</div>
                </div>
                <div class="col-sm-5">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('customer_orders.index') }}">Order Sekolah</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('customer_orders.show', $co->id) }}">{{ $co->nomor }}</a></li>
                        <li class="breadcrumb-item active">Ukuran Siswa</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            @foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $flash => $warna)
                @if (session($flash))
                    <div class="alert alert-{{ $warna }}">{{ session($flash) }}</div>
                @endif
            @endforeach

            <div class="card card-primary card-outline">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0">{{ $siswa->count() }} siswa</h3>
                    <input type="search" id="cariSiswa" class="form-control form-control-sm ml-auto" style="max-width: 260px" placeholder="Cari nama siswa...">
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">
                        Ubah ukuran yang salah lalu tekan Simpan. Qty barang berukuran di order ikut disesuaikan per perubahan
                        (misalnya celana 4 menjadi 9: qty CELANA UK. 4 berkurang 1, CELANA UK. 9 bertambah 1). Qty yang sudah
                        Anda ubah lewat <em>Ubah</em> order tidak ditimpa. Kosongkan ukuran bila siswa tidak memesan barang itu.
                    </p>

                    @if ($siswa->isEmpty())
                        <div class="alert alert-info mb-0">Order ini tidak punya Data Siswa.</div>
                    @elseif (! $jenis)
                        <div class="alert alert-warning mb-0">Tidak ada barang berukuran (BAJU/CELANA/ROK/SEPATU UK. n) di master barang proyek ini.</div>
                    @else
                        <form action="{{ route('customer_orders.ukuran_siswa.update', $co->id) }}" method="POST" id="formUkuran">
                            @csrf
                            @method('PUT')
                            <div class="table-responsive" style="max-height: 65vh; overflow-y: auto;">
                                <table class="table table-sm table-bordered table-hover mb-0">
                                    <thead class="thead-light" style="position: sticky; top: 0; z-index: 1;">
                                        <tr>
                                            <th style="width: 50px">No</th>
                                            <th>Nama Siswa</th>
                                            <th style="width: 50px">L/P</th>
                                            @foreach ($jenis as $u)
                                                <th style="width: 120px">{{ $u['judul'] }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($siswa as $s)
                                            <tr class="baris-siswa" data-nama="{{ mb_strtolower($s->nama_siswa) }}">
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $s->nama_siswa }}</td>
                                                <td>{{ $s->jenis_kelamin }}</td>
                                                @foreach ($jenis as $u)
                                                    @php
                                                        $sekarang = \App\Imports\OrderSekolah\ImportOrderSekolah::ukuran($s->{$u['pivot']});
                                                        $nilai = old('ukuran.' . $s->id . '.' . $u['jenis'], $sekarang);
                                                        $asing = $sekarang !== null && ! array_key_exists($sekarang, $u['ukuran']);
                                                    @endphp
                                                    <td>
                                                        <select name="ukuran[{{ $s->id }}][{{ $u['jenis'] }}]" class="form-control form-control-sm {{ $asing ? 'is-invalid' : '' }}"
                                                            data-awal="{{ $sekarang }}">
                                                            <option value="">-</option>
                                                            @if ($asing)
                                                                <option value="{{ $sekarang }}" selected>{{ $sekarang }} (tidak ada di master)</option>
                                                            @endif
                                                            @foreach (array_keys($u['ukuran']) as $ukuran)
                                                                <option value="{{ $ukuran }}" @selected((string) $nilai === (string) $ukuran)>{{ $ukuran }}</option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    @endif
                </div>
                <div class="card-footer d-flex align-items-center">
                    @if ($siswa->isNotEmpty() && $jenis)
                        <button type="submit" form="formUkuran" class="btn btn-success" id="btnSimpanUkuran">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                        <span class="text-muted ml-3" id="jumlahUbah"></span>
                    @endif
                    <a href="{{ route('customer_orders.show', $co->id) }}" class="btn btn-secondary ml-auto">Kembali</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('js')
<script>
    (function () {
        var cari = document.getElementById('cariSiswa');
        if (cari) {
            cari.addEventListener('input', function () {
                var kunci = cari.value.trim().toLowerCase();
                document.querySelectorAll('.baris-siswa').forEach(function (baris) {
                    baris.style.display = !kunci || baris.dataset.nama.indexOf(kunci) !== -1 ? '' : 'none';
                });
            });
        }

        // Tandai ukuran yang diubah dan hitung jumlahnya.
        var info = document.getElementById('jumlahUbah');
        function hitung() {
            var n = 0;
            document.querySelectorAll('#formUkuran select').forEach(function (sel) {
                var ubah = sel.value !== (sel.dataset.awal || '');
                sel.classList.toggle('border-warning', ubah);
                sel.style.backgroundColor = ubah ? '#fff3cd' : '';
                if (ubah) { n++; }
            });
            if (info) { info.textContent = n ? n + ' ukuran diubah' : ''; }
        }
        document.querySelectorAll('#formUkuran select').forEach(function (sel) { sel.addEventListener('change', hitung); });
        hitung();

        var form = document.getElementById('formUkuran');
        if (form) {
            form.addEventListener('submit', function () {
                var btn = document.getElementById('btnSimpanUkuran');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            });
        }
    })();
</script>
@endpush
