@php
    $layanan = \App\Services\LaporanSortingService::class;
    $angka = fn (int $nilai): string => number_format($nilai, 0, ',', '.');
    $sekolah = $progresSorting['sekolah'];
    $teksPersen = $layanan::teksPersen($progresSorting['sudah'], $progresSorting['order']);
    $lebar = $layanan::lebar($progresSorting['sudah'], $progresSorting['order']);
    // Mode Semua Proyek: angka adalah total semua proyek. Laporan Sorting selalu milik satu
    // proyek (lihat PastikanProyekDipilih), jadi tautannya baru muncul setelah memilih proyek.
    $semuaProyek = \App\Support\ProyekAktif::modeSemuaProyek();
    $bolehKategori = ! $semuaProyek && \App\Helpers\MenuHelper::can('view.laporan_sorting_kategori');
    $bolehSekolah = ! $semuaProyek && \App\Helpers\MenuHelper::can('view.laporan_sorting_sekolah');
@endphp
<div class="progres-sorting">
    <section class="panel-progres" aria-labelledby="judul-progres-sorting">
        <div class="panel-kepala">
            <div>
                <h2 id="judul-progres-sorting"><i class="fas fa-box-open mr-2" aria-hidden="true"></i>Progres Sorting</h2>
                <p>Qty yang sudah disortir dibanding qty order, semua sekolah{{ $semuaProyek ? ' di semua proyek' : '' }}.</p>
            </div>
            <span class="chip-sekolah" title="Sekolah yang total qty sortingnya sudah sama dengan total qty order">
                <i class="fas fa-school mr-1" aria-hidden="true"></i>
                <strong>{{ $angka($sekolah['lengkap']) }}</strong> dari {{ $angka($sekolah['semua']) }} sekolah sorting 100%
            </span>
        </div>
        <div class="panel-isi">
            <div class="cincin" style="--persen: {{ $lebar }}" role="img" aria-label="{{ $teksPersen }}% qty order sudah disortir">
                <div class="cincin-dalam">
                    <span class="cincin-angka">{{ $teksPersen }}<small>%</small></span>
                    <span class="cincin-label">tersortir</span>
                </div>
            </div>
            <div class="ringkas">
                <div class="stat-grid">
                    <div class="stat">
                        <span class="stat-label"><i class="fas fa-clipboard-list mr-1" aria-hidden="true"></i>Qty Order</span>
                        <span class="stat-angka">{{ $angka($progresSorting['order']) }}</span>
                        <span class="stat-satuan">pcs</span>
                    </div>
                    <div class="stat stat-sorting">
                        <span class="stat-label"><i class="fas fa-check mr-1" aria-hidden="true"></i>Sudah Disortir</span>
                        <span class="stat-angka">{{ $angka($progresSorting['sudah']) }}</span>
                        <span class="stat-satuan">pcs</span>
                    </div>
                    <div class="stat stat-sisa">
                        <span class="stat-label"><i class="fas fa-hourglass-half mr-1" aria-hidden="true"></i>Belum Disortir</span>
                        <span class="stat-angka">{{ $angka($progresSorting['sisa']) }}</span>
                        <span class="stat-satuan">pcs</span>
                    </div>
                </div>
                <div class="batang-besar" aria-hidden="true">
                    <span class="isi" style="width: {{ $lebar }}%"></span>
                </div>
                <div class="batang-keterangan">
                    <span>{{ $angka($progresSorting['sudah']) }} dari {{ $angka($progresSorting['order']) }} pcs sudah disortir</span>
                    <span>sisa {{ $angka($progresSorting['sisa']) }} pcs</span>
                </div>
            </div>
        </div>
        @if ($bolehKategori || $bolehSekolah)
            <div class="tautan-laporan">
                @if ($bolehKategori)
                    <a href="{{ route('laporan_sorting.kategori') }}"><i class="fas fa-tags"></i> Lihat per Kategori Barang <i class="fas fa-arrow-right"></i></a>
                @endif
                @if ($bolehSekolah)
                    <a href="{{ route('laporan_sorting.sekolah') }}" class="{{ $bolehKategori ? 'sekunder' : '' }}"><i class="fas fa-school"></i> Lihat per Sekolah <i class="fas fa-arrow-right"></i></a>
                @endif
            </div>
        @endif
    </section>
</div>
