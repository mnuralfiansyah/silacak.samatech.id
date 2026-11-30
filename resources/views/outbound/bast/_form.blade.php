{{--
    Form bersama tambah/edit BAST.
    Variabel: $bast (Bast), $terpilih (koleksi [id, npsn, nama, kota]), $kotas, $action, $method,
    $dokumenLama (dokumen tersimpan, lihat BastDokumen::dataPratinjau), $batasUpload (lihat BastController::batasUpload).
--}}
@php
    $errorDokumen = $errors->first('dokumen') ?: $errors->first('dokumen.*');
    $mbPerFile = rtrim(rtrim(number_format($batasUpload['maks_ukuran'] / 1048576, 1, ',', ''), '0'), ',');
    $hapusDokumenLama = collect((array) old('hapus_dokumen', []))->map(fn ($id) => (int) $id)->values();
    $fileBaruHilang = $errors->any() ? (int) old('jumlah_file_baru', 0) : 0;
@endphp
<form action="{{ $action }}" method="POST" enctype="multipart/form-data" id="formBast">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Periksa kembali isian berikut:</strong>
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 1. Sekolah --}}
        <div class="form-group">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                <label class="mb-0">1. Sekolah <span class="text-danger">*</span>
                    <span class="font-weight-normal text-muted">(<span id="jumlahTerpilih">0</span> dipilih)</span>
                </label>
                <button type="button" class="btn btn-primary btn-sm" id="btnPilihSekolah">
                    <i class="fas fa-plus"></i> Pilih Sekolah
                </button>
            </div>
            <div class="table-responsive border rounded @error('customer_ids') border-danger @enderror">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>NPSN</th>
                            <th>Nama Sekolah</th>
                            <th>Kota</th>
                            <th style="width: 80px;"></th>
                        </tr>
                    </thead>
                    <tbody id="tabelTerpilih"></tbody>
                </table>
                <div id="kosongTerpilih" class="text-center text-muted py-3">
                    Belum ada sekolah dipilih. Klik <strong>Pilih Sekolah</strong>.
                </div>
            </div>
            <div id="inputTerpilih"></div>
        </div>

        {{-- 2. Dokumen: boleh banyak file PDF/foto, tiap file bisa dipratinjau sebelum disimpan --}}
        <div class="form-group bast-upload" id="grupDokumen">
            <label for="dokumen">2. Upload Dokumen BAST <span class="text-danger">*</span>
                <span class="font-weight-normal text-muted">(boleh lebih dari satu file)</span>
            </label>
            <input type="file" id="dokumen" name="dokumen[]" multiple tabindex="-1" class="bast-input-tersembunyi"
                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
            <input type="hidden" name="jumlah_file_baru" id="jumlahFileBaru" value="0">
            <div id="inputHapusDokumen"></div>

            <div class="bast-dropzone {{ $errorDokumen ? 'is-invalid' : '' }}" id="dropzone">
                <span class="bast-dz-ikon" aria-hidden="true"><i class="fas fa-cloud-upload-alt"></i></span>
                <div class="bast-dz-teks">
                    <div class="bast-dz-judul">
                        <span class="bast-lebar" id="dzJudulLebar">Seret file PDF atau gambar ke sini</span>
                        <span class="bast-sentuh" id="dzJudulSentuh">Unggah file PDF atau foto dokumen</span>
                    </div>
                    <div class="bast-dz-batas">PDF, JPG, atau PNG · maks. {{ $mbPerFile }} MB per file · maks. {{ $batasUpload['maks_file'] }} file</div>
                </div>
                <button type="button" class="btn btn-primary btn-sm" id="btnPilihFile"><i class="fas fa-folder-open"></i> <span id="txtPilihFile">Pilih File</span></button>
            </div>

            <div class="bast-pesan" id="pesanDitolak" role="status" hidden>
                <div class="d-flex justify-content-between align-items-start">
                    <strong><i class="fas fa-exclamation-triangle mr-1"></i><span id="judulDitolak"></span></strong>
                    <button type="button" class="close" id="tutupDitolak" aria-label="Tutup pesan"><span aria-hidden="true">&times;</span></button>
                </div>
                <ul class="mb-0 pl-3" id="daftarDitolak"></ul>
            </div>

            <div class="bast-info-dihapus" id="infoDihapus" hidden>
                <i class="fas fa-info-circle mr-1"></i><span id="teksDihapus"></span>
                <button type="button" class="btn btn-link btn-sm p-0 ml-1 align-baseline" id="btnKembalikan">Kembalikan</button>
            </div>

            <div class="bast-ringkasan" id="ringkasanDokumen" aria-live="polite" hidden>
                <span><strong id="jumlahDokumen">0</strong> file · total <span id="totalUkuran"></span>
                    <span class="text-muted">· klik file untuk melihat pratinjau</span></span>
                <button type="button" class="btn btn-link btn-sm text-danger p-0" id="btnHapusSemua"><i class="fas fa-trash-alt"></i> Hapus semua</button>
            </div>

            <ul class="bast-file-grid" id="gridDokumen" aria-label="Dokumen BAST"></ul>

            <span class="bast-error" id="errDokumen" @unless ($errorDokumen) hidden @endunless>{{ $errorDokumen ?: 'Dokumen BAST wajib diunggah.' }}</span>
            @if ($fileBaruHilang > 0)
                <small class="form-text text-danger">
                    {{ $fileBaruHilang }} file baru yang tadi dipilih belum tersimpan karena ada isian yang perlu diperbaiki. Pilih ulang file tersebut.
                </small>
            @endif
        </div>

        {{-- 3. Keterangan penyerahan --}}
        <div class="form-group mb-0">
            <label class="d-block">3. Dokumen telah diserahkan pada</label>
            <div class="row">
                <div class="col-6 col-md-4">
                    <div class="form-group">
                        <label for="tanggal_serah" class="font-weight-normal">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" id="tanggal_serah" name="tanggal_serah" required
                            value="{{ old('tanggal_serah', optional($bast->tanggal_serah)->format('Y-m-d')) }}"
                            class="form-control @error('tanggal_serah') is-invalid @enderror">
                        @error('tanggal_serah')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-6 col-md-4">
                    <div class="form-group">
                        <label for="jam_serah" class="font-weight-normal">Jam <span class="text-danger">*</span></label>
                        <input type="time" id="jam_serah" name="jam_serah" required
                            value="{{ old('jam_serah', $bast->jam_singkat) }}"
                            class="form-control @error('jam_serah') is-invalid @enderror">
                        @error('jam_serah')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="form-group">
                        <label for="diterima_oleh" class="font-weight-normal">Diterima oleh <span class="text-danger">*</span></label>
                        <input type="text" id="diterima_oleh" name="diterima_oleh" required maxlength="255"
                            value="{{ old('diterima_oleh', $bast->diterima_oleh) }}" placeholder="Nama penerima"
                            class="form-control @error('diterima_oleh') is-invalid @enderror">
                        @error('diterima_oleh')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card-footer d-flex justify-content-end">
        <a href="{{ route('basts.index') }}" class="btn btn-secondary mr-2"><i class="fas fa-times"></i> Batal</a>
        <button type="submit" class="btn btn-primary" id="btnSimpan"><i class="fas fa-save"></i> Simpan</button>
    </div>
</form>

{{-- Modal pilih sekolah: hanya sekolah yang belum punya BAST dan belum ada di daftar form. --}}
<div class="modal fade" id="modalSekolah" tabindex="-1" role="dialog" aria-labelledby="modalSekolahLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalSekolahLabel">Pilih Sekolah</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12 col-md-5">
                        <div class="form-group">
                            <label for="cariSekolah">Cari sekolah</label>
                            <input type="text" id="cariSekolah" class="form-control" placeholder="Nama sekolah atau NPSN...">
                        </div>
                    </div>
                    <div class="col-6 col-md-4">
                        <div class="form-group">
                            <label for="kotaSekolah">Kota</label>
                            <select id="kotaSekolah" class="form-control">
                                <option value="">Semua Kota</option>
                                @foreach ($kotas as $kota)
                                    <option value="{{ $kota->id }}">{{ $kota->nama_kota }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="form-group">
                            <label for="perPageSekolah">Per halaman</label>
                            <select id="perPageSekolah" class="form-control">
                                @foreach (\App\Http\Controllers\Outbound\BastController::PER_PAGE as $pilihan)
                                    <option value="{{ $pilihan }}">{{ $pilihan }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="alert alert-light border small py-2">
                    <i class="fas fa-info-circle text-primary"></i>
                    Hanya menampilkan sekolah yang belum dipilih dan belum tercatat di BAST lain.
                </div>
                <div class="table-responsive border rounded">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 44px;">
                                    <input type="checkbox" id="centangSemua" aria-label="Centang semua sekolah di halaman ini">
                                </th>
                                <th>NPSN</th>
                                <th>Nama Sekolah</th>
                                <th>Kota</th>
                            </tr>
                        </thead>
                        <tbody id="tabelSekolah"></tbody>
                    </table>
                    <div id="statusSekolah" class="text-center text-muted py-3"></div>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center mt-2">
                    <small class="text-muted" id="infoHalaman"></small>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Halaman">
                        <button type="button" class="btn btn-default" id="halamanSebelum" aria-label="Halaman sebelumnya">&laquo;</button>
                        <button type="button" class="btn btn-default" disabled id="halamanSekarang">1</button>
                        <button type="button" class="btn btn-default" id="halamanSesudah" aria-label="Halaman berikutnya">&raquo;</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <span><strong id="jumlahDicentang">0</strong> sekolah dicentang</span>
                <div>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="btnTambahkan" disabled>Tambahkan ke Daftar</button>
                </div>
            </div>
        </div>
    </div>
</div>

@include('outbound.bast._dokumen')

@push('js')
<script>
(function () {
    const urlSekolah = @json(route('basts.sekolah'));
    const bastId = @json($bast->id);
    // Map menjaga urutan sekolah sesuai urutan dipilih.
    const terpilih = new Map(@json($terpilih).map((s) => [String(s.id), s]));
    const dicentang = new Map();
    let halaman = 1;
    let halamanTerakhir = 1;
    let barisHalaman = [];
    let timerCari = null;
    let permintaan = 0;

    const $ = (id) => document.getElementById(id);

    function sel(teks, kelas) {
        const td = document.createElement('td');
        td.textContent = teks;
        if (kelas) td.className = kelas;
        return td;
    }

    function renderTerpilih() {
        const tbody = $('tabelTerpilih');
        const input = $('inputTerpilih');
        tbody.innerHTML = '';
        input.innerHTML = '';
        let no = 1;
        terpilih.forEach((s, id) => {
            const tr = document.createElement('tr');
            tr.append(sel(no++), sel(s.npsn), sel(s.nama, 'font-weight-bold'), sel(s.kota));
            const tdAksi = document.createElement('td');
            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'btn btn-outline-danger btn-xs';
            hapus.innerHTML = '<i class="fas fa-times"></i> Hapus';
            hapus.setAttribute('aria-label', 'Hapus ' + s.nama + ' dari daftar');
            hapus.addEventListener('click', () => { terpilih.delete(id); renderTerpilih(); });
            tdAksi.append(hapus);
            tr.append(tdAksi);
            tbody.append(tr);

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'customer_ids[]';
            hidden.value = id;
            input.append(hidden);
        });
        $('jumlahTerpilih').textContent = terpilih.size;
        $('kosongTerpilih').style.display = terpilih.size ? 'none' : '';
    }

    function renderDicentang() {
        $('jumlahDicentang').textContent = dicentang.size;
        $('btnTambahkan').disabled = dicentang.size === 0;
        const semua = barisHalaman.length > 0 && barisHalaman.every((s) => dicentang.has(String(s.id)));
        $('centangSemua').checked = semua;
    }

    function renderSekolah() {
        const tbody = $('tabelSekolah');
        tbody.innerHTML = '';
        barisHalaman.forEach((s) => {
            const id = String(s.id);
            const tr = document.createElement('tr');
            const tdCek = document.createElement('td');
            const cek = document.createElement('input');
            cek.type = 'checkbox';
            cek.id = 'cek-sekolah-' + id;
            cek.checked = dicentang.has(id);
            cek.addEventListener('change', () => {
                cek.checked ? dicentang.set(id, s) : dicentang.delete(id);
                tr.classList.toggle('table-primary', cek.checked);
                renderDicentang();
            });
            tdCek.append(cek);
            const tdNama = document.createElement('td');
            const label = document.createElement('label');
            label.htmlFor = cek.id;
            label.className = 'mb-0 font-weight-bold';
            label.style.cursor = 'pointer';
            label.textContent = s.nama;
            tdNama.append(label);
            tr.append(tdCek, sel(s.npsn), tdNama, sel(s.kota));
            tr.classList.toggle('table-primary', cek.checked);
            tbody.append(tr);
        });
        renderDicentang();
    }

    async function muatSekolah() {
        const nomor = ++permintaan;
        const params = new URLSearchParams({
            search: $('cariSekolah').value.trim(),
            kota_id: $('kotaSekolah').value,
            per_page: $('perPageSekolah').value,
            page: halaman,
        });
        if (bastId) params.append('bast_id', bastId);
        terpilih.forEach((_, id) => params.append('kecuali[]', id));

        $('statusSekolah').textContent = 'Memuat...';
        $('statusSekolah').style.display = '';
        try {
            const res = await fetch(urlSekolah + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) throw new Error('Gagal memuat data sekolah.');
            const json = await res.json();
            if (nomor !== permintaan) return; // abaikan respons lama saat user mengetik cepat
            barisHalaman = json.data;
            halaman = json.meta.current_page;
            halamanTerakhir = json.meta.last_page;
            $('infoHalaman').textContent = 'Menampilkan ' + json.meta.from + '–' + json.meta.to + ' dari ' + json.meta.total + ' sekolah';
            $('halamanSekarang').textContent = halaman + ' / ' + halamanTerakhir;
            $('halamanSebelum').disabled = halaman <= 1;
            $('halamanSesudah').disabled = halaman >= halamanTerakhir;
            $('statusSekolah').textContent = barisHalaman.length ? '' : 'Tidak ada sekolah yang cocok, atau semua sekolah sudah dipilih.';
            $('statusSekolah').style.display = barisHalaman.length ? 'none' : '';
            renderSekolah();
        } catch (e) {
            if (nomor !== permintaan) return;
            barisHalaman = [];
            renderSekolah();
            $('statusSekolah').textContent = e.message;
            $('statusSekolah').style.display = '';
        }
    }

    function muatUlangDariAwal() {
        halaman = 1;
        muatSekolah();
    }

    $('btnPilihSekolah').addEventListener('click', () => {
        dicentang.clear();
        $('cariSekolah').value = '';
        $('kotaSekolah').value = '';
        muatUlangDariAwal();
        window.jQuery('#modalSekolah').modal('show');
    });
    $('cariSekolah').addEventListener('input', () => {
        clearTimeout(timerCari);
        timerCari = setTimeout(muatUlangDariAwal, 350);
    });
    $('cariSekolah').addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
    $('kotaSekolah').addEventListener('change', muatUlangDariAwal);
    $('perPageSekolah').addEventListener('change', muatUlangDariAwal);
    $('halamanSebelum').addEventListener('click', () => { if (halaman > 1) { halaman--; muatSekolah(); } });
    $('halamanSesudah').addEventListener('click', () => { if (halaman < halamanTerakhir) { halaman++; muatSekolah(); } });
    $('centangSemua').addEventListener('change', (e) => {
        barisHalaman.forEach((s) => e.target.checked ? dicentang.set(String(s.id), s) : dicentang.delete(String(s.id)));
        renderSekolah();
    });
    $('btnTambahkan').addEventListener('click', () => {
        dicentang.forEach((s, id) => terpilih.set(id, s));
        dicentang.clear();
        renderTerpilih();
        window.jQuery('#modalSekolah').modal('hide');
    });
    /* ---------- Dokumen BAST: banyak file PDF/foto dengan pratinjau ---------- */
    const B = window.BastDokumen;
    const batas = @json($batasUpload);
    const JENIS = { pdf: 'pdf', jpg: 'gambar', jpeg: 'gambar', png: 'gambar' };
    const inputDokumen = $('dokumen');
    const dropzone = $('dropzone');
    // Dokumen yang sudah tersimpan (halaman edit). Yang ditandai hapus dikirim sebagai hapus_dokumen[].
    const lama = @json($dokumenLama).map((d) => Object.assign({ kunci: 'd' + d.id }, d));
    const dihapus = new Set(@json($hapusDokumenLama).filter((id) => lama.some((d) => d.id === id)));
    const baru = [];
    let ditolak = [];
    let urutFile = 0;
    // Input file diisi ulang dari daftar supaya file yang dihapus tidak ikut terkirim.
    const bisaSinkron = (() => {
        try { return typeof DataTransfer === 'function' && !!new DataTransfer().items; } catch (e) { return false; }
    })();

    function semuaDokumen() {
        return lama.filter((d) => !dihapus.has(d.id)).concat(baru);
    }

    function tambahFile(files) {
        ditolak = [];
        // Browser tanpa DataTransfer: pilihan baru menggantikan file baru sebelumnya.
        if (!bisaSinkron) baru.splice(0).forEach(B.lepas);
        let jumlah = semuaDokumen().length;
        Array.from(files).forEach((file) => {
            const jenis = JENIS[B.ekstensi(file.name)];
            if (!jenis) return ditolak.push([file.name, 'format harus PDF, JPG, atau PNG']);
            if (file.size > batas.maks_ukuran) {
                return ditolak.push([file.name, 'ukurannya ' + B.ukuran(file.size) + ', melebihi batas ' + B.ukuran(batas.maks_ukuran)]);
            }
            if (baru.some((d) => d.file.name === file.name && d.file.size === file.size)) return ditolak.push([file.name, 'sudah ada di daftar']);
            if (jumlah >= batas.maks_file) return ditolak.push([file.name, 'batas ' + batas.maks_file + ' file per BAST sudah tercapai']);
            jumlah++;
            const item = { kunci: 'f' + (++urutFile), file: file, nama: file.name, jenis: jenis, ukuran: file.size, url: URL.createObjectURL(file) };
            baru.push(item);
        });
        render();
    }

    // Dipakai kartu dan tombol "Hapus file ini" di pratinjau; mengembalikan daftar yang tersisa.
    function hapusDokumen(item) {
        if (item.file) {
            const i = baru.indexOf(item);
            if (i >= 0) {
                baru.splice(i, 1);
                B.lepas(item);
            }
        } else {
            dihapus.add(item.id);
        }
        render();
        return semuaDokumen();
    }

    function hapusDariKartu(item) {
        const posisi = semuaDokumen().indexOf(item);
        hapusDokumen(item);
        const kartu = $('gridDokumen').children;
        const target = kartu[Math.min(posisi, kartu.length - 1)];
        const tombol = target ? target.querySelector('.bast-tile-hapus') : null;
        (tombol || $('btnPilihFile')).focus();
    }

    function opsiKartu(item) {
        return {
            onBuka: (it) => B.pratinjau(semuaDokumen(), semuaDokumen().indexOf(it), { onHapus: hapusDokumen }),
            onHapus: item.file && !bisaSinkron ? null : hapusDariKartu,
            tanda: item.file && lama.length ? 'Baru' : '',
        };
    }

    function perbaruiKartu(item) {
        const kartu = $('gridDokumen').querySelector('[data-kunci="' + item.kunci + '"]');
        if (!kartu) return;
        const fokusThumb = kartu.querySelector('.bast-tile-thumb') === document.activeElement;
        const pengganti = B.buatTile(item, opsiKartu(item));
        kartu.replaceWith(pengganti);
        if (fokusThumb) pengganti.querySelector('.bast-tile-thumb').focus();
    }

    function sinkronInput() {
        if (!bisaSinkron) return;
        const dt = new DataTransfer();
        baru.forEach((d) => dt.items.add(d.file));
        inputDokumen.files = dt.files;
    }

    function renderDitolak() {
        $('pesanDitolak').hidden = ditolak.length === 0;
        $('judulDitolak').textContent = ditolak.length + ' file tidak ditambahkan';
        $('daftarDitolak').replaceChildren(...ditolak.map(([nama, alasan]) => {
            const li = document.createElement('li');
            const tebal = document.createElement('strong');
            tebal.textContent = nama;
            li.append(tebal, document.createTextNode(': ' + alasan + '.'));
            return li;
        }));
    }

    function render() {
        const daftar = semuaDokumen();
        const ada = daftar.length > 0;
        const penuh = daftar.length >= batas.maks_file;
        $('gridDokumen').replaceChildren(...daftar.map((item) => B.buatTile(item, opsiKartu(item))));
        daftar.forEach((item) => B.siapkanThumbnail(item, perbaruiKartu));

        $('ringkasanDokumen').hidden = !ada;
        $('jumlahDokumen').textContent = daftar.length;
        $('totalUkuran').textContent = B.ukuran(daftar.reduce((t, d) => t + (d.ukuran || 0), 0)) || '-';
        dropzone.classList.toggle('is-compact', ada);
        dropzone.classList.toggle('is-full', penuh);
        if (ada) {
            dropzone.classList.remove('is-invalid');
            $('errDokumen').hidden = true;
        }
        $('dzJudulLebar').textContent = penuh ? 'Batas ' + batas.maks_file + ' file tercapai'
            : (ada ? 'Seret file lain ke sini untuk menambah' : 'Seret file PDF atau gambar ke sini');
        $('dzJudulSentuh').textContent = penuh ? 'Batas ' + batas.maks_file + ' file tercapai'
            : (ada ? 'Tambah file PDF atau foto lain' : 'Unggah file PDF atau foto dokumen');
        $('txtPilihFile').textContent = ada ? 'Tambah File' : 'Pilih File';
        $('btnPilihFile').disabled = penuh;

        const wadah = $('inputHapusDokumen');
        wadah.innerHTML = '';
        dihapus.forEach((id) => {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'hapus_dokumen[]';
            hidden.value = id;
            wadah.append(hidden);
        });
        $('infoDihapus').hidden = dihapus.size === 0;
        $('teksDihapus').textContent = dihapus.size + ' dokumen tersimpan akan dihapus saat Anda menekan Simpan.';

        renderDitolak();
        sinkronInput();
    }

    function bukaPemilih() {
        if (semuaDokumen().length < batas.maks_file) inputDokumen.click();
    }

    $('btnPilihFile').addEventListener('click', bukaPemilih);
    dropzone.addEventListener('click', (e) => { if (!e.target.closest('button')) bukaPemilih(); });
    inputDokumen.addEventListener('change', () => tambahFile(Array.from(inputDokumen.files)));

    let lapisanSeret = 0;
    const bawaFile = (e) => !!e.dataTransfer && Array.from(e.dataTransfer.types || []).includes('Files');
    const grupDokumen = $('grupDokumen');
    grupDokumen.addEventListener('dragenter', (e) => {
        if (!bawaFile(e)) return;
        e.preventDefault();
        lapisanSeret++;
        dropzone.classList.add('is-dragover');
    });
    grupDokumen.addEventListener('dragover', (e) => {
        if (!bawaFile(e)) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = 'copy';
    });
    grupDokumen.addEventListener('dragleave', (e) => {
        if (!bawaFile(e)) return;
        lapisanSeret = Math.max(0, lapisanSeret - 1);
        if (!lapisanSeret) dropzone.classList.remove('is-dragover');
    });
    grupDokumen.addEventListener('drop', (e) => {
        if (!bawaFile(e)) return;
        e.preventDefault();
        lapisanSeret = 0;
        dropzone.classList.remove('is-dragover');
        tambahFile(Array.from(e.dataTransfer.files));
    });
    // File yang terlepas di luar kotak upload tidak membuat browser membuka file itu.
    ['dragover', 'drop'].forEach((jenis) => window.addEventListener(jenis, (e) => { if (bawaFile(e)) e.preventDefault(); }));

    $('btnHapusSemua').addEventListener('click', () => {
        baru.splice(0).forEach(B.lepas);
        lama.forEach((d) => dihapus.add(d.id));
        ditolak = [];
        render();
        $('btnPilihFile').focus();
    });
    $('btnKembalikan').addEventListener('click', () => {
        // Kembalikan dokumen tersimpan selama masih muat dalam batas jumlah file.
        const ruang = batas.maks_file - semuaDokumen().length;
        Array.from(dihapus).slice(0, Math.max(0, ruang)).forEach((id) => dihapus.delete(id));
        render();
    });
    $('tutupDitolak').addEventListener('click', () => {
        ditolak = [];
        renderDitolak();
    });

    function tolakDokumen(e, pesan) {
        e.preventDefault();
        $('errDokumen').textContent = pesan;
        $('errDokumen').hidden = false;
        dropzone.classList.add('is-invalid');
        dropzone.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    $('formBast').addEventListener('submit', (e) => {
        if (terpilih.size === 0) {
            e.preventDefault();
            alert('Pilih minimal satu sekolah.');
            return;
        }
        if (semuaDokumen().length === 0) {
            tolakDokumen(e, 'Dokumen BAST wajib diunggah.');
            return;
        }
        const totalBaru = baru.reduce((t, d) => t + d.ukuran, 0);
        if (batas.maks_kiriman && totalBaru > batas.maks_kiriman) {
            tolakDokumen(e, 'Total ukuran file baru ' + B.ukuran(totalBaru) + ' melebihi batas kirim server '
                + B.ukuran(batas.maks_kiriman) + '. Simpan sebagian file dulu, lalu tambahkan sisanya lewat Edit.');
            return;
        }
        sinkronInput();
        $('jumlahFileBaru').value = baru.length;
        $('btnSimpan').disabled = true;
        $('btnSimpan').innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + (baru.length ? 'Mengunggah dokumen…' : 'Menyimpan…');
    });

    renderTerpilih();
    render();
})();
</script>
@endpush
