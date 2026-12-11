@php
    $ordered = max((int) ($order->report_ordered_qty ?? ($order->jumlah_qty ?? 0)), 0);
    $isCompleted = $order->diterima_at !== null;
    $statusLaporan = $reportStatus ?? $order->status_order;
    $statusSelesaiLaporan = $statusLaporan === 'selesai';
    $statusBadge = match ($statusLaporan) {
        'selesai' => 'badge-success',
        'proses_kirim' => 'badge-primary',
        'sorting' => 'badge-info',
        default => 'badge-warning',
    };
    // Klop: qty order sama dengan qty surat jalan yang sudah diterima.
    $periksa = $periksa ?? null;
    $belumKlop = $isCompleted && $periksa !== null && ! $periksa['klop'];
    // Barang yang qty diterimanya belum sama dengan order; dibuka otomatis di filter belum klop.
    $rincian = $belumKlop ? ($rincian ?? null) : null;
    $idRincian = 'rincian-barang-' . $order->id;
    $rincianTerbuka = request('status') === 'selesai_belum_klop';
    $shipped = $statusSelesaiLaporan ? $ordered : max((int) ($order->shipped_qty ?? 0), 0);
    $received = $statusSelesaiLaporan ? $ordered : max((int) ($order->received_qty ?? 0), 0);
    $pending = $statusSelesaiLaporan ? 0 : max($ordered - $shipped, 0);
    $rowNumber = $rowNumber ?? 1;
    $koli = $koli ?? ['dikirim' => 0, 'diterima' => 0];
    // Satu order idealnya satu surat jalan; jika lebih dari satu, ambil yang terbaru.
    // Laporan sudah mengambil id-nya di kueri utama, jadi tidak ada kueri per baris.
    $latestSuratJalanId = array_key_exists('latest_surat_jalan_id', $order->getAttributes())
        ? $order->latest_surat_jalan_id
        : $order->suratJalanCustomers()->orderByDesc('tanggal')->orderByDesc('id')->value('id');
@endphp
<tr>
    <td>{{ $rowNumber }}</td>
    <td>{{ optional($order->tanggal)->format('Y-m-d') }}</td>
    @php $namaKecamatan = $order->customer?->kecamatan?->nama_kecamatan; @endphp
    <td>{{ $order->customer?->kota?->nama_kota ?? '—' }}@if ($namaKecamatan)<div class="small text-muted">{{ $namaKecamatan }}</div>@endif</td>
    <td>{{ $order->nama_customer ?? ($order->customer->nama_customer ?? '-') }}</td>
    <td class="text-right">{{ number_format((int) ($order->jumlah_siswa ?? 0)) }}</td>
    <td class="text-right">{{ number_format($ordered) }}</td>
    <td class="text-right">
        {{ number_format($shipped) }}
        <div class="small text-muted">{{ number_format($koli['dikirim']) }} koli</div>
    </td>
    <td class="text-right">
        {{ number_format($received) }}
        <div class="small text-muted">{{ number_format($koli['diterima']) }} koli</div>
    </td>
    <td class="text-right">{{ number_format($pending) }}</td>
    <td class="text-center">
        <span class="badge {{ $statusBadge }}">
            @if ($rakitan ?? false)
                <i class="fas {{ \App\Services\StatusOrderRakitanService::IKON[$statusLaporan] }}"></i>
            @elseif ($statusLaporan === 'selesai')
                <i class="fas fa-check-circle"></i>
            @elseif($statusLaporan === 'proses_kirim')
                <i class="fas fa-truck"></i>
            @elseif($statusLaporan === 'sorting')
                <i class="fas fa-box-open"></i>
            @else
                <i class="fas fa-clock"></i>
            @endif
            {{ $statusLabel ?? $order->status_order_label }}
        </span>
        @if ($belumKlop)
            <div class="small text-danger mt-1 text-nowrap">
                <i class="fas fa-exclamation-triangle"></i> Qty SJ belum sama
                <br>Diterima {{ number_format($periksa['diterima']) }} dari {{ number_format($periksa['order']) }}
                @if ($periksa['diterima'] < $periksa['order'])
                    <br>(kurang {{ number_format($periksa['order'] - $periksa['diterima']) }})
                @elseif ($periksa['diterima'] > $periksa['order'])
                    <br>(lebih {{ number_format($periksa['diterima'] - $periksa['order']) }})
                @elseif (! $periksa['masih_dikirim'])
                    <br>(barang/ukuran tertukar)
                @endif
                @if ($periksa['masih_dikirim'])
                    <br>Masih ada SJ belum diterima
                @endif
            </div>
            @if ($rincian !== null)
                <button type="button" class="btn btn-xs btn-outline-danger mt-1" data-toggle="collapse"
                        data-target="#{{ $idRincian }}" aria-expanded="{{ $rincianTerbuka ? 'true' : 'false' }}" aria-controls="{{ $idRincian }}">
                    <i class="fas fa-list"></i> Lihat barang ({{ count($rincian) }})
                </button>
            @endif
        @endif
    </td>
    <td class="text-center">
        <div class="aksi-laporan">
            <a class="btn btn-sm btn-primary" href="{{ route('reports.customer_order.show', $order->id) }}"
               title="Barang yang diorder, disortir, dikirim, dan diterima">
                <i class="fas fa-list-alt" aria-hidden="true"></i> Detail
            </a>
            @if ($latestSuratJalanId)
                <a class="btn btn-sm btn-info" href="{{ route('surat_jalan_customers.show', $latestSuratJalanId) }}">
                    <i class="fas fa-file" aria-hidden="true"></i> Surat Jalan
                </a>
            @endif
        </div>
    </td>
</tr>
@if ($rincian !== null)
    <tr class="collapse {{ $rincianTerbuka ? 'show' : '' }}" id="{{ $idRincian }}">
        <td colspan="11" class="bg-light">
            <div class="font-weight-bold mb-2">
                <i class="fas fa-exclamation-triangle text-danger"></i>
                Barang yang belum sama: {{ $order->nomor }} &middot; {{ $order->nama_customer ?? ($order->customer->nama_customer ?? '-') }}
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered bg-white mb-1">
                    <thead class="thead-light">
                        <tr>
                            <th rowspan="2" class="align-middle">Barang / Ukuran</th>
                            <th rowspan="2" class="text-right align-middle">Qty Order</th>
                            <th rowspan="2" class="text-right align-middle">Diterima Sekolah</th>
                            <th rowspan="2" class="text-right align-middle">Kurang</th>
                            <th rowspan="2" class="text-right align-middle">Lebih</th>
                            <th colspan="3" class="text-center">Barang yang belum diterima ada di</th>
                        </tr>
                        <tr>
                            <th class="text-right">SJ belum diterima</th>
                            <th class="text-right">Disortir, belum masuk SJ</th>
                            <th class="text-right">Belum disortir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rincian as $barang)
                            <tr>
                                <td>{{ $barang['nama'] }}</td>
                                <td class="text-right">{{ number_format($barang['order']) }}</td>
                                <td class="text-right">{{ number_format($barang['diterima']) }}</td>
                                <td class="text-right {{ $barang['kurang'] > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">{{ number_format($barang['kurang']) }}</td>
                                <td class="text-right {{ $barang['lebih'] > 0 ? 'text-danger font-weight-bold' : 'text-muted' }}">
                                    {{ number_format($barang['lebih']) }}
                                    @if ($barang['order'] === 0)
                                        <div class="small">tidak ada di order</div>
                                    @endif
                                </td>
                                <td class="text-right">{{ $barang['dikirim'] ? number_format($barang['dikirim']) : '-' }}</td>
                                <td class="text-right">{{ $barang['disortir'] ? number_format($barang['disortir']) : '-' }}</td>
                                <td class="text-right">{{ $barang['belum_disortir'] ? number_format($barang['belum_disortir']) : '-' }}</td>
                            </tr>
                        @endforeach
                        @if ($rincian === [])
                            <tr>
                                <td colspan="8" class="text-center text-muted">Qty setiap barang sudah sama; masih ada surat jalan yang belum diterima.</td>
                            </tr>
                        @endif
                    </tbody>
                    @if ($rincian !== [])
                        @php $total = fn (string $kolom) => number_format(array_sum(array_column($rincian, $kolom))); @endphp
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th class="text-right">{{ $total('order') }}</th>
                                <th class="text-right">{{ $total('diterima') }}</th>
                                <th class="text-right text-danger">{{ $total('kurang') }}</th>
                                <th class="text-right text-danger">{{ $total('lebih') }}</th>
                                <th class="text-right">{{ $total('dikirim') }}</th>
                                <th class="text-right">{{ $total('disortir') }}</th>
                                <th class="text-right">{{ $total('belum_disortir') }}</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div class="small text-muted">Hanya barang yang qty-nya belum sama; barang lain di order ini sudah sesuai.</div>
        </td>
    </tr>
@endif
