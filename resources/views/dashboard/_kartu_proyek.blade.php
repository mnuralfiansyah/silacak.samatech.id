{{-- Kartu per proyek untuk superadmin di mode Semua Proyek. Warna kepala kartu = tahap proyek. --}}
@php
    $angka = fn ($nilai) => number_format((int) $nilai, 0, ',', '.');
    $jumlahStatus = $kartuProyek->countBy('status');
    // Siswa per status, warna sama dengan kartu status di dashboard proyek.
    $kotakStatus = [
        \App\Services\RingkasanOrderSekolahService::MENUNGGU_SORTING => ['Antrian', 'kp-antrian'],
        \App\Services\RingkasanOrderSekolahService::SORTING => ['Sorting', 'kp-sorting'],
        \App\Services\RingkasanOrderSekolahService::PROSES_KIRIM => ['Distribusi', 'kp-distribusi'],
        \App\Services\RingkasanOrderSekolahService::SELESAI => ['Selesai', 'kp-selesai'],
    ];
    // Proyek rakitan (kubar): tahap rakitan dan progres pengiriman.
    $kotakStatusRakitan = [
        \App\Services\RingkasanOrderSekolahService::MENUNGGU_SORTING => ['Antrian', 'kp-antrian'],
        \App\Services\RingkasanOrderSekolahService::SORTING => ['Pengiriman', 'kp-sorting'],
        \App\Services\RingkasanOrderSekolahService::PROSES_KIRIM => ['Tiba', 'kp-distribusi'],
        \App\Services\RingkasanOrderSekolahService::SELESAI => ['Selesai', 'kp-selesai'],
    ];
@endphp
<section class="kartu-proyek-daftar" aria-labelledby="judul-proyek">
    <div class="kp-kepala-halaman">
        <div class="kp-judul">
            <span class="kp-ikon-judul"><i class="fas fa-layer-group" aria-hidden="true"></i></span>
            <div>
                <h2 id="judul-proyek">Proyek</h2>
                <p>Masuk untuk membuka Activity dan Master Data proyek itu.</p>
            </div>
        </div>
        <a href="{{ route('proyek.index') }}" class="kp-tautan">Kelola Proyek</a>
    </div>

    <div class="kp-legenda">
        @foreach (\App\Models\Proyek::STATUS_KARTU as $kunci => $label)
            <span class="kp-leg status-{{ $kunci }}"><i aria-hidden="true"></i>{{ $label }} <b>{{ $jumlahStatus[$kunci] ?? 0 }}</b></span>
        @endforeach
    </div>

    <div class="kp-grid">
        @foreach ($kartuProyek as $kartu)
            @php
                $proyek = $kartu['proyek'];
                $nama = $proyek->namaTampil();
                $ringkasan = $kartu['ringkasan'];
                $siswa = $kartu['siswa'];
                $rakitan = $kartu['rakitan'] ?? false;
                $sorting = $rakitan ? $kartu['pengiriman'] : $kartu['sorting'];
                $logo = $proyek->logoUrl();
                $inisial = $proyek->inisial();
            @endphp
            <article class="kartu-proyek status-{{ $kartu['status'] }}" data-kode="{{ $proyek->kode }}">
                <div class="kp-kepala">
                    <div class="kp-logo">
                        @if ($logo)
                            <img src="{{ $logo }}" alt="Logo {{ $nama }}">
                        @else
                            <span class="kp-inisial panjang-{{ mb_strlen($inisial) }}" aria-hidden="true">{{ $inisial }}</span>
                        @endif
                    </div>
                    <div class="kp-identitas">
                        <h3>{{ $nama }}</h3>
                        @if ($proyek->nama_perusahaan)
                            <p>{{ $proyek->nama_perusahaan }}</p>
                        @endif
                        <div class="kp-lencana">
                            <span class="kp-kode">{{ $proyek->kode }}</span>
                            <span class="kp-status"><i aria-hidden="true"></i>{{ \App\Models\Proyek::STATUS_KARTU[$kartu['status']] }}</span>
                        </div>
                        @if ($kartu['alasan'])
                            <p class="kp-alasan">{{ $kartu['alasan'] }}</p>
                        @endif
                    </div>
                </div>

                @if ($kartu['namaSama'])
                    <div class="kp-pita kp-pita-nama">
                        <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                        <span>Nama sama dengan proyek {{ implode(', ', $kartu['namaSama']) }}</span>
                    </div>
                @endif
                @foreach ($kartu['pita'] as $pita)
                    <div class="kp-pita kp-pita-{{ $pita['jenis'] }}">
                        <i class="fas {{ $pita['jenis'] === 'selesai' ? 'fa-check' : 'fa-clock' }}" aria-hidden="true"></i>
                        <span>{{ $pita['teks'] }}</span>
                        <a href="{{ route('proyek.edit', $proyek) }}">Edit proyek</a>
                    </div>
                @endforeach

                @if ((int) $ringkasan['jumlah_sekolah'] > 0)
                    @php
                        $teksPersen = \App\Services\LaporanSortingService::teksPersen((int) $sorting['sudah'], (int) $sorting['order']);
                        $lebar = \App\Services\LaporanSortingService::lebar((int) $sorting['sudah'], (int) $sorting['order']);
                    @endphp
                    <div class="kp-badan">
                        <div>
                            <span class="kp-label">Siswa per status</span>
                            <div class="kp-kotak-status">
                                @foreach ($rakitan ? $kotakStatusRakitan : $kotakStatus as $status => [$label, $kelas])
                                    <div class="{{ $kelas }}"><b>{{ $angka($siswa[$status] ?? 0) }}</b><span>{{ $label }}</span></div>
                                @endforeach
                            </div>
                        </div>
                        <div class="kp-angka">
                            <div class="kp-cincin" style="--persen: {{ $lebar }}" role="img" aria-label="{{ $teksPersen }}% qty order sudah {{ $rakitan ? 'dikirim' : 'disortir' }}">
                                <div><b>{{ $teksPersen }}%</b><span>{{ $rakitan ? 'kirim' : 'sortir' }}</span></div>
                            </div>
                            <div class="kp-ringkas">
                                <div><b>{{ $angka($ringkasan['jumlah_sekolah']) }}</b><span>Sekolah</span></div>
                                <div><b>{{ $angka($siswa['jumlah_sekolah']) }}</b><span>Siswa</span></div>
                                <div class="kp-bast"><b>{{ $angka($kartu['bast']) }}</b><span>BAST</span></div>
                            </div>
                        </div>
                        <span class="kp-chip">{{ $angka($sorting['sekolah']['lengkap']) }} dari {{ $angka($sorting['sekolah']['semua']) }} sekolah {{ $rakitan ? 'terkirim' : 'sorting' }} 100%</span>
                    </div>
                @else
                    <div class="kp-kosong">
                        <b>Belum ada order sekolah</b>
                        <span>{{ $kartu['status'] === 'arsip' ? 'Proyek ini diarsipkan tanpa data order.' : 'Angka muncul setelah order sekolah diimpor.' }}</span>
                    </div>
                @endif

                <div class="kp-kaki">
                    <span class="kp-info">
                        <span>Mulai {{ $kartu['mulai'] }}</span>
                        <span>{{ $angka($proyek->users_count) }} pengguna</span>
                    </span>
                    <span class="kp-aksi">
                        <a href="{{ route('proyek.edit', $proyek) }}" class="kp-edit" title="Edit proyek"
                            aria-label="Edit proyek {{ $nama }} ({{ $proyek->kode }})"><i class="fas fa-pen" aria-hidden="true"></i></a>
                        <form action="{{ route('proyek.pilih') }}" method="POST">
                            @csrf
                            <button type="submit" name="proyek_id" value="{{ $proyek->id }}" class="kp-masuk"
                                aria-label="Masuk ke proyek {{ $nama }} ({{ $proyek->kode }})">Masuk <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                        </form>
                    </span>
                </div>
            </article>
        @endforeach

        <a href="{{ route('proyek.create') }}" class="kp-tambah">
            <span><i class="fas fa-plus" aria-hidden="true"></i></span>
            <b>Tambah proyek</b>
            <small>Buka form Kelola Proyek</small>
        </a>
    </div>
</section>
