{{--
    Pemilih tema menu samping. Panel muncul dari kanan, jadi menu samping asli di kiri tetap terlihat dan
    menjadi pratinjau langsung. Tema disaring per keluarga warna dan gaya, dan di tiap keluarga urut dari
    terang ke gelap. Radio-nya bagian dari form proyek: tema baru tersimpan setelah form disimpan.
    Butuh dari form: $pratinjauTema, $temaTersimpan, $temaDipilih, $temaDipakai, $gayaMini.
--}}
@php
    $keluargaTema = \App\Support\TemaSidebar::KELUARGA;
    $gayaTema = \App\Support\TemaSidebar::GAYA;
    $bawaan = $pratinjauTema[''];
@endphp
<div class="tema-tirai" id="tiraiTema"></div>
<div class="panel-tema" id="panelTema" role="dialog" aria-modal="true" aria-labelledby="judulPanelTema" data-tersimpan="{{ $temaTersimpan }}">
    <div class="panel-tema-kepala">
        <div class="d-flex align-items-start">
            <div>
                <h5 class="mb-1" id="judulPanelTema"><i class="fas fa-palette text-primary"></i> Pilih tema menu samping</h5>
                <div class="small text-muted">
                    {{-- Di layar kecil menu samping AdminLTE tersembunyi; contohnya cukup kotak Dipilih. --}}
                    <span class="d-none d-lg-inline">Klik tema untuk mencoba, menu samping di kiri langsung berubah.</span>
                    <span class="d-lg-none">Klik tema untuk mencoba, contohnya tampil di kotak di bawah ini.</span>
                    Tema tersimpan setelah Anda menekan Simpan.
                </div>
            </div>
            <button type="button" class="close ml-2" id="tutupPanelTema" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
        </div>

        <div class="tema-info" id="infoTema">
            <span class="tema-mini tema-mini-besar" id="infoMini"><span></span><span></span><span></span></span>
            <div class="tema-info-teks">
                <div class="tema-info-label" id="infoLabel">Dipilih</div>
                <div class="tema-info-nama" id="infoNama"></div>
                <div class="tema-info-ket" id="infoKet"></div>
                <div class="tema-info-lencana" id="infoLencana"></div>
            </div>
        </div>

        <input type="search" class="form-control form-control-sm mt-3" id="cariTema" autocomplete="off"
            placeholder="Cari tema, misalnya: biru, kuning, gelap" aria-label="Cari tema">
        <div class="tema-saring-warna" role="group" aria-label="Saring menurut warna">
            <button type="button" class="tema-chip-semua" data-keluarga="" aria-pressed="true" title="Semua warna">Semua</button>
            @foreach ($keluargaTema as $kunciKeluarga => [$labelKeluarga, $titikKeluarga])
                <button type="button" class="tema-chip-warna" data-keluarga="{{ $kunciKeluarga }}" style="--titik:{{ $titikKeluarga }}"
                    title="{{ $labelKeluarga }}" aria-label="{{ $labelKeluarga }}" aria-pressed="false"></button>
            @endforeach
        </div>
        <div class="btn-group btn-group-sm d-flex tema-saring-gaya" role="group" aria-label="Saring menurut gaya">
            <button type="button" class="btn btn-outline-secondary active" data-gaya="" aria-pressed="true">Semua gaya</button>
            @foreach ($gayaTema as $kunciGaya => [$labelGaya, $rinciGaya])
                <button type="button" class="btn btn-outline-secondary" data-gaya="{{ $kunciGaya }}" aria-pressed="false"
                    title="{{ ucfirst($rinciGaya) }}"><span class="titik-gaya titik-gaya-{{ $kunciGaya }}"></span>{{ $labelGaya }}</button>
            @endforeach
        </div>
    </div>

    <div class="panel-tema-isi" id="isiPanelTema" role="radiogroup" aria-labelledby="judulPanelTema">
        <label class="tema-pilih tema-bawaan" data-tema="" title="Bawaan · {{ $bawaan['ket'] }}">
            <input type="radio" name="tema_sidebar" value="" @checked($temaDipilih === '')>
            <span class="tema-kotak">
                <span class="tema-mini" style="{{ $gayaMini($bawaan['warna']) }}"><span></span><span></span><span></span></span>
                <span class="tema-centang" aria-hidden="true"><i class="fas fa-check"></i></span>
            </span>
            <span class="tema-bawaan-teks"><strong>Bawaan</strong><small>{{ $bawaan['ket'] }}</small></span>
        </label>

        <div class="tema-hitung">
            <span id="hitungTema">{{ count(\App\Support\TemaSidebar::TEMA) }} tema</span>
            <button type="button" class="btn btn-link btn-sm p-0 ml-2" data-reset-saring hidden>Tampilkan semua</button>
        </div>

        @foreach (\App\Support\TemaSidebar::perKeluarga($pratinjauTema) as $kunciKeluarga => $daftarTema)
            @php
                [$labelKeluarga, $titikKeluarga, $kataLain] = $keluargaTema[$kunciKeluarga];
            @endphp
            <section class="tema-keluarga" data-keluarga="{{ $kunciKeluarga }}">
                <h6 class="tema-keluarga-judul">
                    <span class="tema-titik" style="--titik:{{ $titikKeluarga }}"></span>{{ $labelKeluarga }}
                    <span class="jumlah">{{ count($daftarTema) }}</span>
                </h6>
                <div class="tema-grid">
                    @foreach ($daftarTema as $kunciTema => $t)
                        @php
                            $dipakai = $temaDipakai[$kunciTema] ?? [];
                            $catatanDipakai = $dipakai ? 'sudah dipakai proyek ' . implode(', ', $dipakai) : '';
                        @endphp
                        <label class="tema-pilih" data-tema="{{ $kunciTema }}" data-keluarga="{{ $kunciKeluarga }}" data-gaya="{{ $t['gaya'] }}"
                            data-cari="{{ mb_strtolower($t['nama'] . ' ' . $labelKeluarga . ' ' . $kataLain . ' ' . $gayaTema[$t['gaya']][0]) }}"
                            title="{{ $t['nama'] }} · {{ $t['ket'] }}{{ $catatanDipakai ? ' · ' . $catatanDipakai : '' }}">
                            <input type="radio" name="tema_sidebar" value="{{ $kunciTema }}" @checked($temaDipilih === (string) $kunciTema)>
                            <span class="tema-kotak">
                                <span class="tema-mini" style="{{ $gayaMini($t['warna']) }}"><span></span><span></span><span></span></span>
                                <span class="tema-centang" aria-hidden="true"><i class="fas fa-check"></i></span>
                                @if ($dipakai)
                                    <span class="tema-dipakai" aria-hidden="true">{{ count($dipakai) > 1 ? count($dipakai) . ' proyek' : $dipakai[0] }}</span>
                                @endif
                            </span>
                            <span class="sr-only">{{ $t['nama'] }}, {{ $t['ket'] }}{{ $catatanDipakai ? ', ' . $catatanDipakai : '' }}</span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="tema-kosong" id="temaKosong" hidden>
            <i class="fas fa-search mb-2"></i><br>
            Tidak ada tema yang cocok.<br>
            <button type="button" class="btn btn-link btn-sm p-0" data-reset-saring>Tampilkan semua tema</button>
        </div>
    </div>

    <div class="panel-tema-kaki">
        <button type="button" class="btn btn-light border" id="batalTema" title="Kembali ke tema sebelum panel ini dibuka">Batal</button>
        <button type="button" class="btn btn-primary ml-auto" id="pakaiTema"><i class="fas fa-check"></i> Pakai tema ini</button>
    </div>
</div>
<script type="application/json" id="dataTemaSidebar">@json($pratinjauTema)</script>
<script type="application/json" id="dataTemaDipakai">@json((object) $temaDipakai)</script>

@push('css')
<style>
    /* Ringkasan tema di kartu Aplikasi */
    .tema-ringkas { display: flex; align-items: center; gap: 12px; width: 100%; text-align: left; background: #fff; border: 1px solid #ced4da;
        border-radius: 10px; padding: 8px 10px; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
    .tema-ringkas:hover, .tema-ringkas:focus { border-color: #80bdff; box-shadow: 0 0 0 .2rem rgba(0, 123, 255, .15); outline: 0; }
    .tema-ringkas.is-invalid { border-color: #dc3545; }
    .tema-ringkas-teks { flex: 1; min-width: 0; }
    .tema-ringkas-nama { display: block; font-weight: 600; line-height: 1.3; }
    .tema-ringkas-ket { display: block; font-size: .8rem; color: #6c757d; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tema-ringkas-aksi { flex: none; font-size: .8rem; font-weight: 600; color: #0062cc; background: #e7f1ff; border-radius: 14px; padding: 4px 10px; }
    .tema-belum-simpan { display: flex; align-items: center; gap: 6px; margin-top: 6px; padding: 4px 8px; border-radius: 6px;
        font-size: .8rem; color: #856404; background: #fff3cd; }

    /* Contoh mini menu samping: latar, dua garis teks, dan satu garis menu aktif */
    .tema-mini { display: flex; flex-direction: column; justify-content: center; gap: 4px; width: 100%; height: 42px; padding: 0 7px;
        border-radius: 8px; background: var(--latar); box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .1); transition: box-shadow .12s; }
    .tema-mini > span { display: block; height: 4px; width: 72%; border-radius: 2px; background: var(--teks); opacity: .8; }
    .tema-mini > span:nth-child(2) { height: 7px; width: 100%; background: var(--aksen); opacity: 1; }
    .tema-mini > span:nth-child(3) { width: 50%; }
    .tema-mini-sedang { flex: none; width: 56px; height: 46px; }
    .tema-mini-besar { flex: none; width: 72px; height: 58px; gap: 6px; padding: 0 9px; }
    .tema-mini-besar > span { height: 5px; }
    .tema-mini-besar > span:nth-child(2) { height: 9px; }

    /* Panel dari kanan; tirai meredupkan halaman kecuali menu samping (pratinjau) */
    .tema-tirai { position: fixed; top: 0; right: 0; bottom: 0; left: 0; z-index: 1040; opacity: 0; visibility: hidden;
        background: linear-gradient(to right, transparent var(--tepi, 0px), rgba(0, 0, 0, .3) var(--tepi, 0px));
        transition: opacity .2s, visibility 0s linear .2s; }
    .tema-tirai.terbuka { opacity: 1; visibility: visible; transition: opacity .2s; }
    .panel-tema { position: fixed; top: 0; right: 0; bottom: 0; z-index: 1041; display: flex; flex-direction: column; width: 420px; max-width: 100vw;
        background: #fff; box-shadow: -8px 0 24px rgba(0, 0, 0, .18); transform: translateX(100%); visibility: hidden;
        transition: transform .22s ease, visibility 0s linear .22s; }
    .panel-tema.terbuka { transform: none; visibility: visible; transition: transform .22s ease; }
    body.panel-tema-terbuka { overflow: hidden; }
    .panel-tema-kepala { padding: 14px 16px 12px; border-bottom: 1px solid #e9ecef; box-shadow: 0 2px 4px rgba(0, 0, 0, .04); }
    .panel-tema-kepala h5 { font-size: 1.05rem; font-weight: 600; }
    .panel-tema-isi { position: relative; flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 0 16px 20px; }
    .panel-tema-kaki { display: flex; padding: 10px 16px; border-top: 1px solid #e9ecef; }

    .tema-info { display: flex; align-items: center; gap: 12px; margin-top: 12px; padding: 10px; border-radius: 10px; background: #f4f6f9; }
    .tema-info-teks { min-width: 0; }
    .tema-info-label { font-size: .68rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: #6c757d; }
    .tema-info.sedang-dilihat .tema-info-label { color: #007bff; }
    .tema-info-nama { font-size: 1rem; font-weight: 700; line-height: 1.25; }
    .tema-info-ket { font-size: .8rem; color: #495057; }
    .tema-info-lencana .badge { margin: 4px 4px 0 0; font-weight: 500; }

    .tema-saring-warna { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 10px 0; }
    .tema-chip-semua { height: 25px; padding: 0 9px; border: 1px solid #ced4da; border-radius: 13px; background: #fff; font-size: .78rem; cursor: pointer; }
    .tema-chip-semua[aria-pressed="true"] { border-color: #343a40; background: #343a40; color: #fff; }
    .tema-chip-warna { width: 25px; height: 25px; padding: 0; border: 0; border-radius: 50%; background: var(--titik); cursor: pointer;
        box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .15); transition: transform .1s; }
    .tema-chip-warna:hover { transform: scale(1.12); }
    .tema-chip-warna[aria-pressed="true"] { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #343a40; }
    .tema-saring-gaya .btn { flex: 1; font-size: .78rem; white-space: nowrap; }
    .titik-gaya { display: inline-block; width: 10px; height: 10px; margin-right: 5px; border-radius: 50%; vertical-align: -1px;
        box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .2); }
    .titik-gaya-lembut { background: #e8f1fb; }
    .titik-gaya-cerah { background: linear-gradient(160deg, #ffd54f, #1f6fe8); }
    .titik-gaya-gelap { background: #1b4332; }

    .tema-hitung { margin: 2px 0 4px; font-size: .78rem; color: #6c757d; }
    .tema-keluarga + .tema-keluarga { margin-top: 10px; }
    .tema-keluarga-judul { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; gap: 8px; margin: 0 -16px 8px; padding: 8px 16px 6px;
        background: rgba(255, 255, 255, .96); font-size: .78rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #495057; }
    .tema-keluarga-judul .jumlah { font-weight: 400; color: #adb5bd; }
    .tema-titik { width: 12px; height: 12px; border-radius: 50%; background: var(--titik); box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .15); }
    .tema-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(50px, 1fr)); gap: 14px 8px; padding: 4px 2px 6px; }

    /* Satu pilihan tema */
    .tema-pilih { position: relative; display: block; margin: 0; cursor: pointer; }
    .tema-pilih > input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .tema-kotak { position: relative; display: block; transition: transform .12s; }
    .tema-pilih:hover .tema-kotak { transform: translateY(-2px); }
    .tema-pilih:hover .tema-mini { box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .1), 0 4px 10px rgba(0, 0, 0, .18); }
    .tema-pilih > input:checked + .tema-kotak .tema-mini { box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .1), 0 0 0 2px #fff, 0 0 0 4px #007bff; }
    .tema-pilih > input:focus-visible + .tema-kotak .tema-mini { outline: 2px dashed #007bff; outline-offset: 5px; }
    .tema-centang { position: absolute; top: -7px; right: -7px; display: none; align-items: center; justify-content: center; width: 18px; height: 18px;
        border-radius: 50%; background: #007bff; color: #fff; font-size: 9px; box-shadow: 0 0 0 2px #fff; }
    .tema-pilih > input:checked + .tema-kotak .tema-centang { display: flex; }
    .tema-dipakai { position: absolute; left: 50%; bottom: -8px; max-width: calc(100% + 8px); padding: 0 5px; transform: translateX(-50%);
        border-radius: 7px; background: #343a40; color: #fff; font-size: 9px; line-height: 14px; white-space: nowrap; overflow: hidden;
        text-overflow: ellipsis; box-shadow: 0 0 0 1.5px #fff; }
    .tema-bawaan { display: flex; align-items: center; gap: 12px; margin: 12px 0 6px; padding: 8px 10px; border: 1px solid #e9ecef; border-radius: 10px; }
    .tema-bawaan:hover { background: #f8f9fa; }
    .tema-bawaan .tema-kotak { flex: none; width: 56px; }
    .tema-bawaan-teks strong { display: block; font-size: .9rem; }
    .tema-bawaan-teks small { color: #6c757d; }
    .tema-kosong { padding: 32px 8px; text-align: center; color: #6c757d; }

    @media (prefers-reduced-motion: reduce) {
        .tema-tirai, .panel-tema, .tema-kotak, .tema-mini, .tema-chip-warna { transition: none; }
    }
</style>
@endpush

<script>
    // Pemilih tema menu samping. Selama panel terbuka, menu samping asli mengikuti tema yang disorot atau
    // dipilih. Setelah ditutup, menu samping tetap menunjukkan pilihan yang belum disimpan, atau kembali
    // seperti semula bila pilihannya sama dengan yang tersimpan.
    (function () {
        var panel = document.getElementById('panelTema');
        var data = document.getElementById('dataTemaSidebar');
        if (!panel || !data) { return; }
        var TEMA = JSON.parse(data.textContent);
        var DIPAKAI = JSON.parse(document.getElementById('dataTemaDipakai').textContent);
        var tersimpan = panel.dataset.tersimpan || '';
        var tirai = document.getElementById('tiraiTema');
        var tombolBuka = document.getElementById('bukaPilihTema');
        var isi = document.getElementById('isiPanelTema');
        var cari = document.getElementById('cariTema');
        var aside = document.querySelector('aside.main-sidebar');
        var kelasAsli = aside ? aside.className : '';
        var kelasDasar = kelasAsli.replace(/\b(sidebar-(light|dark)-[\w-]+|tema-sidebar[\w-]*)\b/g, '').replace(/\s+/g, ' ').trim();
        var gayaSidebar = document.createElement('style');
        document.head.appendChild(gayaSidebar);
        var saring = { keluarga: '', gaya: '' };
        var terbuka = false;
        var nilaiSaatBuka = '';

        function el(id) { return document.getElementById(id); }
        function tema(kunci) { return TEMA[kunci] || TEMA['']; }
        function radios() { return panel.querySelectorAll('input[name="tema_sidebar"]'); }
        function dipilih() {
            var r = panel.querySelector('input[name="tema_sidebar"]:checked');
            return r ? r.value : '';
        }
        function isiMini(kotak, w) {
            kotak.style.setProperty('--latar', w.latar_css || w.latar);
            kotak.style.setProperty('--teks', w.teks);
            kotak.style.setProperty('--aksen', w.aksen);
        }
        function lencana(kelas, teks, judul) {
            var b = document.createElement('span');
            b.className = 'badge ' + kelas;
            b.textContent = teks;
            if (judul) { b.title = judul; }
            return b;
        }

        // null = kembalikan menu samping seperti saat halaman dibuka.
        function terapkanSidebar(kunci) {
            if (!aside) { return; }
            if (kunci === null) {
                aside.className = kelasAsli;
                gayaSidebar.textContent = '';
                return;
            }
            var t = tema(kunci);
            aside.className = kelasDasar + ' ' + t.kelas;
            gayaSidebar.textContent = t.css;
        }

        function tampilkanInfo(kunci, dilihat) {
            var t = tema(kunci);
            var k = t.kontras;
            isiMini(el('infoMini'), t.warna);
            el('infoTema').classList.toggle('sedang-dilihat', !!dilihat);
            el('infoLabel').textContent = dilihat ? 'Pratinjau (belum dipilih)' : 'Dipilih';
            el('infoNama').textContent = t.nama;
            el('infoKet').textContent = t.ket;
            var daftar = [lencana(t.lolos ? 'badge-success' : 'badge-warning', t.lolos ? 'Terbaca baik' : 'Kontras di bawah standar',
                'Kontras teks ' + k.teks + ':1, menu aktif ' + k.aktif + ':1, submenu ' + k.sub + ':1 (standar minimal 4.5:1)')];
            if (DIPAKAI[kunci]) { daftar.push(lencana('badge-dark', 'Sudah dipakai proyek ' + DIPAKAI[kunci].join(', '))); }
            if (kunci === tersimpan) { daftar.push(lencana('badge-light border', 'Tersimpan sekarang')); }
            el('infoLencana').replaceChildren.apply(el('infoLencana'), daftar);
        }

        function tampilkan(kunci, dilihat) {
            tampilkanInfo(kunci, dilihat);
            terapkanSidebar(kunci);
        }

        function perbaruiRingkas() {
            var kunci = dipilih();
            var t = tema(kunci);
            isiMini(el('ringkasMini'), t.warna);
            el('ringkasNama').textContent = t.nama;
            el('ringkasKet').textContent = t.ket;
            el('ringkasBelumSimpan').hidden = kunci === tersimpan;
        }

        function sidebarSaatTertutup() {
            terapkanSidebar(dipilih() !== tersimpan ? dipilih() : null);
        }

        function terapkanSaring() {
            var kata = cari.value.toLowerCase().split(/\s+/).filter(Boolean);
            var total = 0;
            panel.querySelectorAll('.tema-keluarga').forEach(function (bagian) {
                var jumlah = 0;
                bagian.querySelectorAll('.tema-pilih').forEach(function (opsi) {
                    var d = opsi.dataset;
                    var cocok = (!saring.keluarga || d.keluarga === saring.keluarga) && (!saring.gaya || d.gaya === saring.gaya)
                        && kata.every(function (k) { return d.cari.indexOf(k) !== -1; });
                    opsi.hidden = !cocok;
                    if (cocok) { jumlah++; }
                });
                bagian.hidden = jumlah === 0;
                bagian.querySelector('.jumlah').textContent = jumlah;
                total += jumlah;
            });
            var adaSaring = !!(saring.keluarga || saring.gaya || kata.length);
            el('hitungTema').textContent = total + (adaSaring ? ' tema cocok' : ' tema');
            panel.querySelectorAll('[data-reset-saring]').forEach(function (b) { b.hidden = !adaSaring; });
            el('temaKosong').hidden = total > 0;
            panel.querySelectorAll('.tema-saring-warna button').forEach(function (b) {
                b.setAttribute('aria-pressed', b.dataset.keluarga === saring.keluarga ? 'true' : 'false');
            });
            panel.querySelectorAll('.tema-saring-gaya button').forEach(function (b) {
                var aktif = b.dataset.gaya === saring.gaya;
                b.classList.toggle('active', aktif);
                b.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });
        }

        function resetSaring() {
            saring.keluarga = '';
            saring.gaya = '';
            cari.value = '';
            terapkanSaring();
        }

        function gulirKe(opsi) {
            isi.scrollTop = Math.max(0, opsi.offsetTop - isi.clientHeight / 2 + opsi.offsetHeight / 2);
        }

        function buka() {
            if (terbuka) { return; }
            terbuka = true;
            nilaiSaatBuka = dipilih();
            // Tirai tidak menutupi menu samping supaya pratinjaunya tetap terang.
            var tepi = aside ? Math.max(0, Math.round(aside.getBoundingClientRect().right)) : 0;
            tirai.style.setProperty('--tepi', tepi + 'px');
            tirai.classList.add('terbuka');
            panel.classList.add('terbuka');
            document.body.classList.add('panel-tema-terbuka');
            tampilkan(dipilih());

            var r = panel.querySelector('input[name="tema_sidebar"]:checked') || radios()[0];
            var opsi = r.closest('.tema-pilih');
            if (opsi.hidden) { resetSaring(); }
            gulirKe(opsi);
            r.focus({ preventScroll: true });
        }

        // batal = kembali ke pilihan saat panel dibuka.
        function tutup(batal) {
            if (!terbuka) { return; }
            if (batal) {
                radios().forEach(function (r) { r.checked = r.value === nilaiSaatBuka; });
            }
            terbuka = false;
            tirai.classList.remove('terbuka');
            panel.classList.remove('terbuka');
            document.body.classList.remove('panel-tema-terbuka');
            perbaruiRingkas();
            sidebarSaatTertutup();
            tombolBuka.focus();
        }

        function pilih(r) {
            r.checked = true;
            r.focus({ preventScroll: true });
            gulirKe(r.closest('.tema-pilih'));
            tampilkan(r.value);
            perbaruiRingkas();
        }

        tombolBuka.addEventListener('click', buka);
        el('tutupPanelTema').addEventListener('click', function () { tutup(false); });
        el('pakaiTema').addEventListener('click', function () { tutup(false); });
        el('batalTema').addEventListener('click', function () { tutup(true); });
        tirai.addEventListener('click', function () { tutup(false); });

        panel.querySelectorAll('.tema-pilih').forEach(function (opsi) {
            opsi.addEventListener('mouseenter', function () { tampilkan(opsi.dataset.tema, opsi.dataset.tema !== dipilih()); });
            opsi.addEventListener('mouseleave', function () { tampilkan(dipilih()); });
        });
        panel.addEventListener('change', function (e) {
            if (e.target.name === 'tema_sidebar') {
                tampilkan(dipilih());
                perbaruiRingkas();
            }
        });

        panel.querySelectorAll('.tema-saring-warna button').forEach(function (b) {
            b.addEventListener('click', function () {
                saring.keluarga = saring.keluarga === b.dataset.keluarga ? '' : b.dataset.keluarga;
                terapkanSaring();
                isi.scrollTop = 0;
            });
        });
        panel.querySelectorAll('.tema-saring-gaya button').forEach(function (b) {
            b.addEventListener('click', function () {
                saring.gaya = b.dataset.gaya;
                terapkanSaring();
                isi.scrollTop = 0;
            });
        });
        panel.querySelectorAll('[data-reset-saring]').forEach(function (b) { b.addEventListener('click', resetSaring); });
        cari.addEventListener('input', function () {
            terapkanSaring();
            isi.scrollTop = 0;
        });

        panel.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                if (e.target === cari && cari.value) {
                    cari.value = '';
                    terapkanSaring();
                } else {
                    tutup(false);
                }
            } else if (e.key === 'Enter' && e.target.tagName === 'INPUT') {
                // Jangan sampai Enter mengirim form proyek. Di kotak cari: pilih hasil pertama.
                e.preventDefault();
                if (e.target === cari) {
                    var pertama = panel.querySelector('.tema-keluarga:not([hidden]) .tema-pilih:not([hidden]) input');
                    if (pertama) { pilih(pertama); }
                } else {
                    tutup(false);
                }
            }
        });
        // Fokus keyboard tetap di dalam panel selama terbuka.
        document.addEventListener('focusin', function (e) {
            if (terbuka && !panel.contains(e.target)) { el('tutupPanelTema').focus(); }
        });

        terapkanSaring();
        perbaruiRingkas();
        sidebarSaatTertutup();
    })();
</script>
