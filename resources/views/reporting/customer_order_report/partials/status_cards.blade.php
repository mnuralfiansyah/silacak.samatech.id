@php
    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    // Angka besar, persen, dan batang kartu dihitung dari jumlah siswa; jumlah sekolah jadi keterangan.
    $totalSiswa = (int) $siswaPerStatus['jumlah_sekolah'];
    $persen = fn (int $siswa): float => $totalSiswa > 0 ? $siswa / $totalSiswa * 100 : 0;
    // Satu angka di belakang koma. 0% dan 100% hanya untuk tepat 0 atau semua siswa,
    // supaya sisa yang sedikit tidak terbulatkan jadi 0% atau 100%.
    $teksPersen = function (int $siswa) use ($totalSiswa, $persen): string {
        if ($siswa <= 0 || $totalSiswa <= 0) {
            return '0';
        }
        if ($siswa >= $totalSiswa) {
            return '100';
        }
        $nilai = $persen($siswa);
        if ($nilai < 0.1) {
            return '<0,1';
        }
        if ($nilai > 99.9) {
            return '>99,9';
        }

        return number_format($nilai, 1, ',', '.');
    };
    // Proyek rakitan (kubar) memakai label dan penjelasan tahap rakitan.
    $rakitan = $rakitan ?? \App\Support\ProyekAktif::rakitan();
    $label = \App\Services\CustomerOrderReportStatusService::label($rakitan);
    $statusTerpilih = $filter['status'] ?? '';
    $kartuAktif = in_array($statusTerpilih, ['selesai', 'selesai_klop', 'selesai_belum_klop'], true)
        ? 'selesai' : $statusTerpilih;
    $parameterFilter = isset($filter) ? array_filter([
        'search' => $filter['search'],
        'kota_id' => $filter['kota_id'],
        'tanggal_from' => $filter['tanggal_from'],
        'tanggal_to' => $filter['tanggal_to'],
        'per_page' => $filter['per_page'] === \App\Http\Controllers\Reporting\CustomerOrderReportController::PER_PAGE[0] ? null : $filter['per_page'],
    ]) : [];
    $kartuStatus = [
        ['status' => 'menunggu_sorting', 'judul' => $label['menunggu_sorting'], 'keterangan' => 'Belum 100%', 'penjelasan' => 'Total qty sorting belum sama dengan total qty order, termasuk sekolah yang belum disortir sama sekali.', 'ikon' => 'fas fa-clock', 'warna' => 'warna-menunggu', 'sekolah' => (int) $ringkasan['menunggu_sorting'], 'siswa' => (int) $siswaPerStatus['menunggu_sorting']],
        ['status' => 'sorting', 'judul' => $label['sorting'], 'keterangan' => 'Sorting 100%', 'penjelasan' => 'Total qty sorting sudah sama dengan total qty order, tapi masih ada qty order yang belum masuk surat jalan.', 'ikon' => 'fas fa-box-open', 'warna' => 'warna-sorting', 'sekolah' => (int) $ringkasan['sorting'], 'siswa' => (int) $siswaPerStatus['sorting']],
        ['status' => 'proses_kirim', 'judul' => $label['proses_kirim'], 'keterangan' => 'SJ belum diterima', 'penjelasan' => 'Total qty sorting dan qty yang masuk surat jalan sudah memenuhi qty order, tapi belum diterima sekolah.', 'ikon' => 'fas fa-truck', 'warna' => 'warna-kirim', 'sekolah' => (int) $ringkasan['proses_kirim'], 'siswa' => (int) $siswaPerStatus['proses_kirim']],
        // Siswa Selesai mencakup order klop dan belum klop, sama seperti jumlah sekolahnya.
        ['status' => 'selesai', 'judul' => 'Selesai (diterima siswa)', 'keterangan' => 'Sudah diterima', 'penjelasan' => 'Total qty sorting sudah sama dengan qty order dan surat jalan sudah diterima sekolah.', 'ikon' => 'fas fa-check-circle', 'warna' => 'warna-selesai', 'sekolah' => (int) $ringkasan['selesai'] + (int) $ringkasan['selesai_belum_klop'], 'siswa' => (int) $siswaPerStatus['selesai']],
    ];
    if ($rakitan) {
        $kartuStatus = [
            ['status' => 'menunggu_sorting', 'judul' => $label['menunggu_sorting'], 'keterangan' => 'Belum dikirim semua', 'penjelasan' => 'Masih ada qty order yang belum masuk surat jalan terverifikasi, termasuk sekolah yang belum dikirim sama sekali.', 'ikon' => 'fas fa-clock', 'warna' => 'warna-menunggu', 'sekolah' => (int) $ringkasan['menunggu_sorting'], 'siswa' => (int) $siswaPerStatus['menunggu_sorting']],
            ['status' => 'sorting', 'judul' => $label['sorting'], 'keterangan' => 'SJ terverifikasi', 'penjelasan' => 'Semua qty order sudah masuk surat jalan terverifikasi, tapi belum semuanya diterima sekolah.', 'ikon' => 'fas fa-truck', 'warna' => 'warna-sorting', 'sekolah' => (int) $ringkasan['sorting'], 'siswa' => (int) $siswaPerStatus['sorting']],
            ['status' => 'proses_kirim', 'judul' => $label['proses_kirim'], 'keterangan' => 'SJ sudah diterima', 'penjelasan' => 'Semua qty order sudah diterima sekolah lewat surat jalan, menunggu berita acara divalidasi.', 'ikon' => 'fas fa-school', 'warna' => 'warna-kirim', 'sekolah' => (int) $ringkasan['proses_kirim'], 'siswa' => (int) $siswaPerStatus['proses_kirim']],
            ['status' => 'selesai', 'judul' => 'Selesai (dirakit)', 'keterangan' => 'Berita acara valid', 'penjelasan' => 'Berita acara yang diunggah sekolah sudah divalidasi admin.', 'ikon' => 'fas fa-check-circle', 'warna' => 'warna-selesai', 'sekolah' => (int) $ringkasan['selesai'] + (int) $ringkasan['selesai_belum_klop'], 'siswa' => (int) $siswaPerStatus['selesai']],
        ];
    }
    $kartuSemua = ['status' => null, 'judul' => 'Jumlah Siswa', 'keterangan' => 'Semua status', 'penjelasan' => 'Semua siswa dari sekolah yang lolos pencarian, kabupaten/kota, dan tanggal.', 'ikon' => 'fas fa-users', 'warna' => 'warna-semua', 'sekolah' => (int) $ringkasan['jumlah_sekolah'], 'siswa' => $totalSiswa];
    $canViewReport = auth()->user()->can('view.laporan_order_sekolah');
    // Proyek rakitan (kubar), di dashboard dan Laporan Order Sekolah: hanya empat kartu tahap (tanpa
    // Jumlah Siswa dan BAST), nama tahap di atas dan jumlah siswa di bawahnya. Proyek standar (srg) tetap.
@endphp
<div class="row kartu-ringkasan{{ $rakitan ? ' kartu-judul-atas' : '' }}">
    @foreach ($rakitan ? $kartuStatus : [$kartuSemua, ...$kartuStatus] as $kartu)
        @php
            $aktif = ($kartu['status'] ?? '') === $kartuAktif;
            $semua = $kartu['status'] === null;
            $persenKartu = $persen($kartu['siswa']);
            $kelasKartu = 'kartu-status '.$kartu['warna'].($aktif ? ' aktif' : '').($statusTerpilih !== '' && ! $aktif ? ' redup' : '');
        @endphp
        <div class="{{ $rakitan ? 'col-6 col-lg-3' : 'col-6 col-md-4 col-xl' }}">
            @if ($canViewReport)
                <a href="{{ route('reports.customer_order', array_merge($parameterFilter, array_filter(['status' => $kartu['status']]))) }}" data-status="{{ $kartu['status'] }}" title="{{ $kartu['penjelasan'] }}" class="{{ $kelasKartu }}" @if ($aktif) aria-current="true" @endif>
            @else
                <div data-status="{{ $kartu['status'] }}" title="{{ $kartu['penjelasan'] }}" class="{{ $kelasKartu }}">
            @endif
            @if ($rakitan)
                <span class="atas">
                    <span class="judul">@if ($aktif)<i class="fas fa-check-circle mr-1"></i>@endif{{ $kartu['judul'] }}</span>
                    <span class="ikon"><i class="{{ $kartu['ikon'] }}"></i></span>
                </span>
                <span class="angka">{{ $angka($kartu['siswa']) }} <span class="satuan">siswa</span></span>
            @else
                <span class="atas">
                    <span class="angka">{{ $angka($kartu['siswa']) }}</span>
                    <span class="ikon"><i class="{{ $kartu['ikon'] }}"></i></span>
                </span>
                <span class="judul">@if ($aktif)<i class="fas fa-check-circle mr-1"></i>@endif{{ $kartu['judul'] }}</span>
            @endif
                <span class="jumlah-sekolah"><i class="fas fa-school mr-1" aria-hidden="true"></i>{{ $angka($kartu['sekolah']) }} sekolah</span>
                <span class="bawah">
                    <span class="keterangan">
                        <span>{{ $kartu['keterangan'] }}</span>
                        @unless ($semua)
                            <span class="persen">{{ $teksPersen($kartu['siswa']) }}%</span>
                        @endunless
                    </span>
                    <span class="batang">
                        @if ($semua)
                            @foreach ($kartuStatus as $bagian)
                                @continue($bagian['siswa'] === 0)
                                <span class="segmen {{ $bagian['warna'] }}" style="width: {{ max($persen($bagian['siswa']), 2) }}%" title="{{ $bagian['judul'] }}: {{ $angka($bagian['siswa']) }} siswa"></span>
                            @endforeach
                        @else
                            <span class="isi" style="width: {{ $persenKartu > 0 ? max($persenKartu, 2) : 0 }}%"></span>
                        @endif
                    </span>
                </span>
            @if ($canViewReport)
                </a>
            @else
                </div>
            @endif
        </div>
    @endforeach
    @if (isset($kartuBast) && ! $rakitan)
        {{-- Total BAST yang telah diserahkan ke penyedia, sama di dashboard dan laporan. --}}
        <div class="col-6 col-md-4 col-xl">
            @if ($kartuBast['url'])
                <a href="{{ $kartuBast['url'] }}" title="Jumlah sekolah yang BAST dan tanda terimanya telah diserahkan ke penyedia." class="kartu-status warna-bast">
            @else
                <div title="Jumlah sekolah yang BAST dan tanda terimanya telah diserahkan ke penyedia." class="kartu-status warna-bast">
            @endif
                <span class="atas">
                    <span class="angka">{{ $angka($kartuBast['angka']) }}</span>
                    <span class="ikon"><i class="fas fa-file-signature"></i></span>
                </span>
                <span class="judul">BAST</span>
                <span class="judul mt-3">Diterima User</span>
            @if ($kartuBast['url'])
                </a>
            @else
                </div>
            @endif
        </div>
    @endif
</div>
