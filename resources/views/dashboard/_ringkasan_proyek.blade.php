{{-- Ringkasan per proyek untuk superadmin di mode Semua Proyek. --}}
@php

    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $warnaStatus = [
        \App\Services\RingkasanOrderSekolahService::MENUNGGU_SORTING => '#f5a000',
        \App\Services\RingkasanOrderSekolahService::SORTING => '#1fb6cd',
        \App\Services\RingkasanOrderSekolahService::PROSES_KIRIM => '#3b93ff',
        \App\Services\RingkasanOrderSekolahService::SELESAI => '#38b957',
    ];
@endphp
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-layer-group"></i> Ringkasan per Proyek</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Proyek</th>
                        <th class="text-right">Sekolah</th>
                        <th class="text-right">Siswa</th>
                        <th style="min-width:180px">Progres siswa</th>
                        <th class="text-right" title="Qty sudah disortir dibanding qty order">Tersortir</th>
                        <th class="text-right">Selesai</th>
                        <th class="text-right">BAST</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ringkasanProyek as $baris)
                        @php
                            $proyek = $baris['proyek'];
                            $totalSiswa = (int) $baris['siswa']['jumlah_sekolah'];
                            $persen = fn ($status) => $totalSiswa > 0 ? ((int) ($baris['siswa'][$status] ?? 0)) / $totalSiswa * 100 : 0;
                        @endphp
                        <tr>
                            <td>
                                <i class="fas fa-circle mr-1" style="font-size:.6rem;vertical-align:middle;color:{{ $proyek->warna ?: '#3d9970' }}"></i>
                                <b>{{ $proyek->namaTampil() }}</b><br>
                                <small class="text-muted">{{ $proyek->nama_perusahaan }} &middot; {{ \App\Models\Proyek::STATUS[$proyek->status] ?? $proyek->status }}</small>
                            </td>
                            <td class="text-right">{{ $angka($baris['ringkasan']['jumlah_sekolah']) }}</td>
                            <td class="text-right">{{ $angka($totalSiswa) }}</td>
                            <td class="align-middle">
                                <div class="progress progress-sm mb-0">
                                    @foreach ($warnaStatus as $status => $warna)
                                        <div class="progress-bar" style="width: {{ $persen($status) }}%; background: {{ $warna }}"
                                            title="{{ \App\Services\CustomerOrderReportStatusService::LABEL[$status] ?? $status }}"></div>
                                    @endforeach
                                </div>
                            </td>
                            @php $sorting = $baris['sorting']; @endphp
                            <td class="text-right" style="white-space:nowrap">
                                {{ \App\Services\LaporanSortingService::teksPersen($sorting['sudah'], $sorting['order']) }}%<br>
                                <small class="text-muted">{{ $angka($sorting['sekolah']['lengkap']) }}/{{ $angka($sorting['sekolah']['semua']) }} sekolah 100%</small>
                            </td>
                            <td class="text-right">{{ number_format($persen(\App\Services\RingkasanOrderSekolahService::SELESAI), 1, ',', '.') }}%</td>
                            <td class="text-right">{{ $angka($baris['bast']) }}</td>
                            <td class="text-right" style="white-space:nowrap">
                                <form action="{{ route('proyek.pilih') }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" name="proyek_id" value="{{ $proyek->id }}" class="btn btn-xs btn-outline-primary">
                                        <i class="fas fa-sign-in-alt"></i> Masuk sebagai
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">
                                Belum ada proyek. <a href="{{ route('proyek.create') }}">Tambah proyek</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
