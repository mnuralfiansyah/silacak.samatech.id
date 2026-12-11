{{-- Proyek rakitan (kubar): qty yang sudah masuk surat jalan terverifikasi dibanding qty order.
     Tampilannya sama dengan Progres Sorting (gaya dari progres_sorting_styles). --}}
@php
    $layanan = \App\Services\LaporanSortingService::class;
    $angka = fn (int $nilai): string => number_format($nilai, 0, ',', '.');
    $sekolah = $progresPengiriman['sekolah'];
    $teksPersen = $layanan::teksPersen($progresPengiriman['sudah'], $progresPengiriman['order']);
    $lebar = $layanan::lebar($progresPengiriman['sudah'], $progresPengiriman['order']);
    $bolehLaporan = \App\Helpers\MenuHelper::can('view.laporan_order_sekolah');
@endphp
<div class="progres-sorting progres-pengiriman">
    <section class="panel-progres" aria-labelledby="judul-progres-pengiriman">
        <div class="panel-kepala">
            <div>
                <h2 id="judul-progres-pengiriman"><i class="fas fa-truck mr-2" aria-hidden="true"></i>Progres Pengiriman</h2>
                <p>Qty yang sudah masuk surat jalan terverifikasi dibanding qty order, semua sekolah.</p>
            </div>
            <span class="chip-sekolah" title="Sekolah yang semua qty ordernya sudah masuk surat jalan terverifikasi">
                <i class="fas fa-school mr-1" aria-hidden="true"></i>
                <strong>{{ $angka($sekolah['lengkap']) }}</strong> dari {{ $angka($sekolah['semua']) }} sekolah terkirim 100%
            </span>
        </div>
        <div class="panel-isi">
            <div class="cincin" style="--persen: {{ $lebar }}" role="img" aria-label="{{ $teksPersen }}% qty order sudah dikirim">
                <div class="cincin-dalam">
                    <span class="cincin-angka">{{ $teksPersen }}<small>%</small></span>
                    <span class="cincin-label">terkirim</span>
                </div>
            </div>
            <div class="ringkas">
                <div class="stat-grid">
                    <div class="stat">
                        <span class="stat-label"><i class="fas fa-clipboard-list mr-1" aria-hidden="true"></i>Qty Order</span>
                        <span class="stat-angka">{{ $angka($progresPengiriman['order']) }}</span>
                        <span class="stat-satuan">pcs</span>
                    </div>
                    <div class="stat stat-sorting">
                        <span class="stat-label"><i class="fas fa-truck mr-1" aria-hidden="true"></i>Sudah Dikirim</span>
                        <span class="stat-angka">{{ $angka($progresPengiriman['sudah']) }}</span>
                        <span class="stat-satuan">pcs</span>
                    </div>
                    <div class="stat stat-sisa">
                        <span class="stat-label"><i class="fas fa-hourglass-half mr-1" aria-hidden="true"></i>Belum Dikirim</span>
                        <span class="stat-angka">{{ $angka($progresPengiriman['sisa']) }}</span>
                        <span class="stat-satuan">pcs</span>
                    </div>
                </div>
                <div class="batang-besar" aria-hidden="true">
                    <span class="isi" style="width: {{ $lebar }}%"></span>
                </div>
                <div class="batang-keterangan">
                    <span>{{ $angka($progresPengiriman['sudah']) }} dari {{ $angka($progresPengiriman['order']) }} pcs sudah dikirim</span>
                    <span>sisa {{ $angka($progresPengiriman['sisa']) }} pcs</span>
                </div>
            </div>
        </div>
        @if ($bolehLaporan)
            <div class="tautan-laporan">
                <a href="{{ route('reports.customer_order', ['status' => 'sorting']) }}"><i class="fas fa-truck"></i> Lihat sekolah dalam Pengiriman <i class="fas fa-arrow-right"></i></a>
            </div>
        @endif
    </section>
</div>
