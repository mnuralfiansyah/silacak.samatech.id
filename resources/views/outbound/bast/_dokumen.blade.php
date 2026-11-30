{{--
    Kartu dan jendela pratinjau dokumen BAST (PDF/JPG/PNG), dipakai form tambah/edit, detail, dan daftar BAST.
    Sertakan sekali per halaman, sebelum @push('js') milik halaman yang memakai window.BastDokumen.
    Satu item dokumen: { kunci, nama, jenis: 'pdf'|'gambar', ukuran, url, file? (File dari input, untuk file baru) }.
--}}
<div class="modal fade" id="modalDokumenBast" tabindex="-1" role="dialog" aria-labelledby="bastPvJudul" aria-hidden="true">
    <div class="modal-dialog modal-xl bast-pv-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div class="bast-pv-head">
                    <span class="bast-pv-ikon" id="bastPvIkon" aria-hidden="true"></span>
                    <div class="bast-pv-judul">
                        <h5 class="modal-title" id="bastPvJudul">Pratinjau Dokumen</h5>
                        <div class="bast-pv-meta" id="bastPvMeta"></div>
                    </div>
                </div>
                <button type="button" class="close" id="bastPvTutup" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body bast-pv-body">
                <button type="button" class="bast-pv-nav bast-pv-prev" id="bastPvPrev" aria-label="File sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <div class="bast-pv-stage" id="bastPvStage"></div>
                <button type="button" class="bast-pv-nav bast-pv-next" id="bastPvNext" aria-label="File berikutnya"><i class="fas fa-chevron-right"></i></button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger btn-sm" id="bastPvHapus" hidden><i class="fas fa-trash-alt"></i> Hapus file ini</button>
                <a href="#" class="btn btn-default btn-sm" id="bastPvBuka" target="_blank" rel="noopener" hidden><i class="fas fa-external-link-alt"></i> Buka di tab baru</a>
                <div class="bast-pv-pager" id="bastPvPager">
                    <button type="button" class="btn btn-default btn-sm" id="bastPvPrev2" aria-label="File sebelumnya"><i class="fas fa-chevron-left"></i></button>
                    <span class="bast-pv-counter" id="bastPvCounter"></span>
                    <button type="button" class="btn btn-default btn-sm" id="bastPvNext2" aria-label="File berikutnya"><i class="fas fa-chevron-right"></i></button>
                </div>
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('css')
<style>
    /* Kotak upload */
    .bast-upload { position: relative; }
    .bast-input-tersembunyi { position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; clip: rect(0 0 0 0); pointer-events: none; }
    .bast-dropzone { display: flex; flex-direction: column; align-items: center; gap: .5rem; padding: 1.75rem 1rem; text-align: center; background: #f8f9fa; border: 2px dashed #ced4da; border-radius: .25rem; cursor: pointer; transition: border-color .15s, background-color .15s; }
    .bast-dropzone:hover { border-color: #9fc5f8; }
    .bast-dropzone.is-dragover { border-color: #007bff; background: #e8f2ff; }
    .bast-dropzone.is-invalid { border-color: #dc3545; background: #fbe9eb; }
    .bast-dropzone.is-full { cursor: default; }
    .bast-dropzone.is-compact { flex-direction: row; flex-wrap: wrap; gap: .5rem .75rem; padding: .65rem .85rem; text-align: left; }
    .bast-dz-ikon { font-size: 2.5rem; line-height: 1; color: #8c99a6; }
    .bast-dropzone.is-dragover .bast-dz-ikon { color: #007bff; }
    .bast-dropzone.is-compact .bast-dz-ikon { font-size: 1.5rem; }
    .bast-dz-teks { display: flex; flex-direction: column; gap: .15rem; min-width: 0; }
    .bast-dropzone.is-compact .bast-dz-teks { flex: 1 1 12rem; }
    .bast-dz-judul { font-weight: 600; color: #1f2d3d; }
    .bast-dz-batas { font-size: .8125rem; color: #6c757d; }
    .bast-sentuh { display: none; }
    .bast-pesan { margin-top: .5rem; padding: .5rem .75rem; font-size: .875rem; color: #8a1c27; background: #fbe9eb; border: 1px solid #f1b8bf; border-radius: .25rem; }
    .bast-pesan .close { font-size: 1.25rem; color: inherit; }
    .bast-info-dihapus { margin-top: .5rem; padding: .4rem .75rem; font-size: .875rem; color: #6b4e00; background: #fff8e1; border: 1px solid #ffe08a; border-radius: .25rem; }
    .bast-ringkasan { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .25rem .75rem; margin-top: .75rem; font-size: .875rem; }
    .bast-error { display: block; margin-top: .25rem; font-size: 80%; color: #dc3545; }

    /* Kartu dokumen */
    .bast-file-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(148px, 1fr)); gap: .75rem; margin: .5rem 0 0; padding: 0; list-style: none; }
    .bast-file-grid:empty { display: none; }
    .bast-tile { position: relative; display: flex; flex-direction: column; min-width: 0; overflow: hidden; background: #fff; border: 1px solid #dee2e6; border-radius: .25rem; transition: border-color .15s, box-shadow .15s; }
    .bast-tile:hover { border-color: #b8c2cc; box-shadow: 0 2px 6px rgba(0, 0, 0, .08); }
    .bast-tile-thumb { position: relative; display: block; width: 100%; aspect-ratio: 3 / 4; padding: 0; overflow: hidden; background: #e9edf1; border: 0; cursor: zoom-in; }
    .bast-tile-thumb:focus { outline: 0; }
    .bast-tile-thumb:focus-visible { outline: 3px solid rgba(0, 123, 255, .6); outline-offset: -3px; }
    .bast-tile-thumb img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: center top; }
    .bast-tile-tags { position: absolute; left: .4rem; bottom: .4rem; display: flex; flex-wrap: wrap; gap: .25rem; }
    .bast-tile-tags > span { padding: .1em .45em; font-size: .6875rem; font-weight: 700; line-height: 1.5; color: #fff; border-radius: .2rem; }
    .bast-tile-tags .is-pdf { background: #dc3545; }
    .bast-tile-tags .is-gambar { background: #117a8b; }
    .bast-tile-tags .is-halaman { font-weight: 400; background: rgba(31, 45, 61, .85); }
    .bast-tile-tags .is-baru { background: #1e7e34; }
    .bast-tile-hover { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; gap: .35rem; font-size: .875rem; font-weight: 600; color: #fff; background: rgba(31, 45, 61, .5); opacity: 0; transition: opacity .15s; }
    .bast-tile-thumb:hover .bast-tile-hover, .bast-tile-thumb:focus-visible .bast-tile-hover { opacity: 1; }
    .bast-tile-status { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; padding: .5rem; font-size: .75rem; color: #6c757d; text-align: center; }
    .bast-tile-status .bast-ikon-besar { font-size: 2.5rem; }
    .bast-tile-hapus { position: absolute; top: .35rem; right: .35rem; display: flex; align-items: center; justify-content: center; width: 2rem; height: 2rem; font-size: .875rem; color: #495057; background: rgba(255, 255, 255, .95); border: 0; border-radius: 50%; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); cursor: pointer; }
    .bast-tile-hapus::after { content: ""; position: absolute; inset: -6px; }
    .bast-tile-hapus:hover { color: #fff; background: #dc3545; }
    .bast-tile-hapus:focus { outline: 0; box-shadow: 0 0 0 .2rem rgba(220, 53, 69, .5); }
    .bast-tile-info { min-width: 0; padding: .4rem .5rem .5rem; }
    .bast-tile-nama { overflow: hidden; font-size: .8125rem; font-weight: 600; white-space: nowrap; text-overflow: ellipsis; }
    .bast-tile-meta { font-size: .75rem; color: #6c757d; }

    /* Jendela pratinjau */
    .bast-pv-dialog { height: calc(100% - 3.5rem); }
    .bast-pv-dialog .modal-content { height: 100%; }
    .bast-pv-head { display: flex; align-items: center; gap: .65rem; min-width: 0; }
    .bast-pv-ikon { flex: none; font-size: 1.6rem; line-height: 1; }
    .bast-pv-judul { min-width: 0; }
    .bast-pv-judul .modal-title { font-size: 1.1rem; font-weight: 600; line-height: 1.3; overflow-wrap: anywhere; }
    .bast-pv-meta { font-size: .8125rem; color: #6c757d; }
    .bast-pv-body { display: flex; min-height: 0; padding: 0; background: #dfe3e8; }
    .bast-pv-stage { flex: 1; display: flex; flex-direction: column; align-items: center; gap: 1rem; min-width: 0; min-height: 0; padding: 1rem 3.75rem; overflow: auto; }
    .bast-pv-stage.is-tengah { justify-content: center; }
    .bast-pv-stage > img { max-width: 100%; max-height: 100%; object-fit: contain; background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .25); }
    .bast-pv-halaman { display: flex; flex-direction: column; align-items: center; gap: .35rem; max-width: 100%; margin: 0; }
    .bast-pv-halaman canvas { display: block; max-width: 100%; height: auto; background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .25); }
    .bast-pv-halaman figcaption { font-size: .75rem; color: #6c757d; }
    .bast-pv-pesan { display: flex; flex-direction: column; align-items: center; gap: .6rem; max-width: 26rem; margin: auto; padding: 2rem 1rem; color: #6c757d; text-align: center; }
    .bast-pv-pesan-ikon { font-size: 2.5rem; color: #b5bec7; }
    .bast-pv-nav { position: absolute; top: 50%; z-index: 2; display: flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; color: #343a40; background: rgba(255, 255, 255, .95); border: 0; border-radius: 50%; box-shadow: 0 1px 4px rgba(0, 0, 0, .3); transform: translateY(-50%); }
    .bast-pv-nav:hover:not(:disabled) { color: #007bff; background: #fff; }
    .bast-pv-nav:disabled { opacity: .35; }
    .bast-pv-prev { left: .6rem; }
    .bast-pv-next { right: .6rem; }
    .bast-pv-pager { display: inline-flex; align-items: center; gap: .5rem; margin-left: auto !important; }
    .bast-pv-counter { font-size: .875rem; color: #6c757d; white-space: nowrap; }

    @media (hover: none) { .bast-tile-hover { display: none; } }
    @media (min-width: 576px) { .bast-pv-dialog { max-width: calc(100% - 3.5rem); } }
    @media (min-width: 1200px) { .bast-pv-dialog { max-width: 1140px; } }
    @media (max-width: 575.98px) {
        .bast-lebar { display: none; }
        .bast-sentuh { display: inline; }
        .bast-file-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .6rem; }
        .bast-pv-dialog { height: calc(100% - 1rem); }
        .bast-pv-stage { padding: .75rem; }
        .bast-pv-nav { display: none; }
    }
</style>
@endpush

@push('js')
<script>
window.BastDokumen = (function () {
    'use strict';

    const URL_PDFJS = @json(\URL::to('/') . '/plugins/pdfjs/pdf.min.js');
    const URL_WORKER = @json(\URL::to('/') . '/plugins/pdfjs/pdf.worker.min.js');
    const BATAS_HALAMAN = 30;
    const $m = (id) => document.getElementById(id);
    const modal = $m('modalDokumenBast');
    const stage = $m('bastPvStage');

    function ukuran(b) {
        if (!b) return '';
        if (b < 1024) return b + ' B';
        if (b < 1048576) return Math.max(1, Math.round(b / 1024)).toLocaleString('id-ID') + ' KB';
        return (b / 1048576).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' MB';
    }

    function ekstensi(nama) {
        const teks = String(nama || '');
        const i = teks.lastIndexOf('.');
        return i < 0 ? '' : teks.slice(i + 1).toLowerCase();
    }

    function labelTipe(item) {
        if (item.jenis === 'pdf') return 'PDF';
        return ekstensi(item.nama) === 'png' ? 'PNG' : 'JPG';
    }

    function el(tag, kelas, teks) {
        const e = document.createElement(tag);
        if (kelas) e.className = kelas;
        if (teks != null) e.textContent = teks;
        return e;
    }

    function ikon(kelas) {
        const i = el('i', kelas);
        i.setAttribute('aria-hidden', 'true');
        return i;
    }

    /* ---------- pdf.js dimuat saat pertama kali ada PDF yang perlu dipratinjau ---------- */
    let janjiPdfjs = null;
    function muatPdfjs() {
        if (!janjiPdfjs) {
            janjiPdfjs = new Promise((selesai, gagal) => {
                if (window.pdfjsLib) return selesai(window.pdfjsLib);
                const s = document.createElement('script');
                s.src = URL_PDFJS;
                s.onload = () => (window.pdfjsLib ? selesai(window.pdfjsLib) : gagal(new Error('pdf.js tidak tersedia')));
                s.onerror = () => gagal(new Error('pdf.js gagal dimuat'));
                document.head.appendChild(s);
            }).then((lib) => {
                lib.GlobalWorkerOptions.workerSrc = URL_WORKER;
                return lib;
            });
        }
        return janjiPdfjs;
    }

    function bukaPdf(item) {
        if (!item.pdf) {
            item.pdf = muatPdfjs().then(async (lib) => {
                const sumber = item.file ? { data: new Uint8Array(await item.file.arrayBuffer()) } : { url: item.url };
                const doc = await lib.getDocument(Object.assign({ isEvalSupported: false }, sumber)).promise;
                item.halaman = doc.numPages;
                return doc;
            });
            item.pdf.catch(() => {});
        }
        return item.pdf;
    }

    // Lepaskan memori file baru yang dibuang dari daftar.
    function lepas(item) {
        item.dibuang = true;
        if (item.pdf) item.pdf.then((doc) => doc.destroy(), () => {});
        item.pdf = null;
        if (item.file && item.url) URL.revokeObjectURL(item.url);
    }

    async function gambarHalaman(page, lebarCss, kanvas, rasio) {
        const dasar = page.getViewport({ scale: 1 });
        const skala = lebarCss / dasar.width;
        const vp = page.getViewport({ scale: skala * rasio });
        kanvas.width = Math.floor(vp.width);
        kanvas.height = Math.floor(vp.height);
        kanvas.style.width = Math.floor(dasar.width * skala) + 'px';
        const ctx = kanvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, kanvas.width, kanvas.height);
        await page.render({ canvasContext: ctx, viewport: vp }).promise;
    }

    /* ---------- Thumbnail kartu, dibuat satu per satu supaya HP tetap ringan ---------- */
    let antrean = Promise.resolve();
    function siapkanThumbnail(item, selesai) {
        if (item.thumb || item.status) return;
        item.status = 'memuat';
        antrean = antrean.then(async () => {
            if (item.dibuang) return;
            try {
                item.thumb = item.jenis === 'pdf' ? await thumbnailPdf(item) : await thumbnailGambar(item);
                item.status = 'siap';
            } catch (err) {
                item.status = 'gagal';
                item.galat = item.jenis !== 'pdf'
                    ? 'Gambar tidak bisa dibaca'
                    : (err && err.name === 'PasswordException' ? 'PDF dikunci kata sandi' : 'Pratinjau PDF tidak tersedia');
            }
            if (!item.dibuang) selesai(item);
        });
    }

    async function thumbnailPdf(item) {
        const doc = await bukaPdf(item);
        const page = await doc.getPage(1);
        const kanvas = el('canvas');
        await gambarHalaman(page, 360, kanvas, 1);
        return kanvas.toDataURL('image/jpeg', 0.85);
    }

    // Foto HP bisa sampai 12 MP. Kartu cukup memakai salinan kecil; gambar asli hanya dibuka di pratinjau.
    function thumbnailGambar(item) {
        return new Promise((selesai, gagal) => {
            const img = new Image();
            img.onload = () => {
                try {
                    const lebar = Math.min(360, img.naturalWidth || 360);
                    const tinggi = Math.max(1, Math.round(lebar * (img.naturalHeight / (img.naturalWidth || 1))));
                    const kanvas = el('canvas');
                    kanvas.width = lebar;
                    kanvas.height = tinggi;
                    const ctx = kanvas.getContext('2d');
                    ctx.fillStyle = '#fff';
                    ctx.fillRect(0, 0, lebar, tinggi);
                    ctx.drawImage(img, 0, 0, lebar, tinggi);
                    selesai(kanvas.toDataURL('image/jpeg', 0.85));
                } catch (e) {
                    gagal(e);
                }
            };
            img.onerror = () => gagal(new Error('Gambar tidak bisa dibaca'));
            img.src = item.url;
        });
    }

    /* ---------- Kartu dokumen ---------- */
    // opsi: { onBuka(item), onHapus(item) (tanpa ini tombol hapus tidak tampil), tanda: teks label tambahan }
    function buatTile(item, opsi) {
        opsi = opsi || {};
        const li = el('li', 'bast-tile');
        li.dataset.kunci = item.kunci;

        const thumb = el('button', 'bast-tile-thumb');
        thumb.type = 'button';
        thumb.setAttribute('aria-label', 'Lihat pratinjau ' + item.nama);
        if (opsi.onBuka) thumb.addEventListener('click', () => opsi.onBuka(item));

        if (item.thumb) {
            const img = el('img');
            img.alt = '';
            img.src = item.thumb;
            thumb.append(img);
        } else if (item.status === 'gagal') {
            const status = el('span', 'bast-tile-status');
            const besar = el('span', 'bast-ikon-besar');
            besar.append(ikon(item.jenis === 'pdf' ? 'far fa-file-pdf text-danger' : 'far fa-file-image text-info'));
            status.append(besar, el('span', null, item.galat));
            thumb.append(status);
        } else {
            const status = el('span', 'bast-tile-status');
            status.append(el('span', 'spinner-border spinner-border-sm text-secondary'), el('span', null, 'Membuat pratinjau…'));
            thumb.append(status);
        }

        const tags = el('span', 'bast-tile-tags');
        tags.append(el('span', item.jenis === 'pdf' ? 'is-pdf' : 'is-gambar', labelTipe(item)));
        if (item.halaman) tags.append(el('span', 'is-halaman', item.halaman + ' hal.'));
        if (opsi.tanda) tags.append(el('span', 'is-baru', opsi.tanda));
        thumb.append(tags);

        const hover = el('span', 'bast-tile-hover');
        hover.append(ikon('fas fa-search-plus'), el('span', null, 'Lihat'));
        thumb.append(hover);
        li.append(thumb);

        if (opsi.onHapus) {
            const hapus = el('button', 'bast-tile-hapus');
            hapus.type = 'button';
            hapus.title = 'Hapus dari daftar';
            hapus.setAttribute('aria-label', 'Hapus ' + item.nama + ' dari daftar');
            hapus.append(ikon('fas fa-times'));
            hapus.addEventListener('click', () => opsi.onHapus(item));
            li.append(hapus);
        }

        const info = el('div', 'bast-tile-info');
        const nama = el('div', 'bast-tile-nama', item.nama);
        nama.title = item.nama;
        const meta = [ukuran(item.ukuran), item.halaman ? item.halaman + ' halaman' : ''].filter(Boolean).join(' · ');
        info.append(nama, el('div', 'bast-tile-meta', meta || ' '));
        li.append(info);
        return li;
    }

    /* ---------- Jendela pratinjau ---------- */
    let daftar = [];
    let posisi = 0;
    let opsiPratinjau = {};
    let token = 0;

    // opsi: { onHapus(item) → daftar dokumen yang tersisa (tanpa ini tombol hapus tidak tampil) }
    function pratinjau(items, index, opsi) {
        if (!items || !items.length) return;
        daftar = items;
        posisi = Math.max(0, Math.min(index || 0, items.length - 1));
        opsiPratinjau = opsi || {};
        kepala();
        stage.replaceChildren();
        if (modal.classList.contains('show')) isi();
        else window.jQuery(modal).modal('show');
    }

    function kepala() {
        const item = daftar[posisi];
        const pdf = item.jenis === 'pdf';
        $m('bastPvJudul').textContent = item.nama;
        $m('bastPvMeta').textContent = [pdf ? 'PDF' : 'Gambar ' + labelTipe(item), item.halaman ? item.halaman + ' halaman' : '', ukuran(item.ukuran)]
            .filter(Boolean).join(' · ');
        $m('bastPvIkon').replaceChildren(ikon(pdf ? 'far fa-file-pdf text-danger' : 'far fa-file-image text-info'));
        $m('bastPvCounter').textContent = 'File ' + (posisi + 1) + ' dari ' + daftar.length;
        const satu = daftar.length < 2;
        $m('bastPvPager').hidden = satu;
        ['bastPvPrev', 'bastPvPrev2'].forEach((id) => { $m(id).disabled = posisi === 0; });
        ['bastPvNext', 'bastPvNext2'].forEach((id) => { $m(id).disabled = posisi === daftar.length - 1; });
        $m('bastPvPrev').hidden = satu;
        $m('bastPvNext').hidden = satu;
        $m('bastPvHapus').hidden = !opsiPratinjau.onHapus;
        const buka = $m('bastPvBuka');
        buka.hidden = !!item.file;
        if (!item.file) buka.href = item.url;
    }

    function pesan(kelasIkon, teks, memuat) {
        const box = el('div', 'bast-pv-pesan');
        if (memuat) {
            box.append(el('span', 'spinner-border text-secondary'));
        } else if (kelasIkon) {
            const besar = el('span', 'bast-pv-pesan-ikon');
            besar.append(ikon(kelasIkon));
            box.append(besar);
        }
        box.append(el('p', 'mb-0', teks));
        return box;
    }

    function tampilkanPesan(t, kelasIkon, teks) {
        if (t !== token) return;
        stage.classList.add('is-tengah');
        stage.replaceChildren(pesan(kelasIkon, teks));
    }

    function isi() {
        const item = daftar[posisi];
        if (!item) return;
        const t = ++token;
        stage.replaceChildren();
        stage.scrollTop = 0;
        stage.classList.add('is-tengah');

        if (item.jenis !== 'pdf') {
            const img = el('img');
            img.alt = 'Pratinjau ' + item.nama;
            img.addEventListener('error', () => tampilkanPesan(t, 'far fa-file-image', 'Gambar tidak bisa ditampilkan.'));
            img.src = item.url;
            stage.append(img);
            return;
        }

        stage.append(pesan(null, 'Menyiapkan pratinjau PDF…', true));
        bukaPdf(item).then(async (doc) => {
            if (t !== token) return;
            kepala();
            stage.replaceChildren();
            stage.classList.remove('is-tengah');
            const gaya = getComputedStyle(stage);
            const tersedia = stage.clientWidth - parseFloat(gaya.paddingLeft) - parseFloat(gaya.paddingRight);
            const lebar = Math.max(200, Math.min(900, tersedia));
            const rasio = Math.min(window.devicePixelRatio || 1, 2);
            const batas = Math.min(doc.numPages, BATAS_HALAMAN);
            for (let n = 1; n <= batas; n++) {
                const page = await doc.getPage(n);
                if (t !== token) return;
                const fig = el('figure', 'bast-pv-halaman');
                const kanvas = el('canvas');
                kanvas.setAttribute('role', 'img');
                kanvas.setAttribute('aria-label', 'Halaman ' + n + ' dari ' + doc.numPages);
                fig.append(kanvas, el('figcaption', null, 'Halaman ' + n + ' dari ' + doc.numPages));
                stage.append(fig);
                await gambarHalaman(page, lebar, kanvas, rasio);
            }
            if (t === token && doc.numPages > batas) {
                stage.append(pesan(null, 'Pratinjau menampilkan ' + batas + ' halaman pertama dari ' + doc.numPages + '.'));
            }
        }).catch((err) => {
            const sebab = err && err.name === 'PasswordException' ? 'PDF ini dikunci kata sandi' : 'Pratinjau PDF tidak bisa ditampilkan';
            tampilkanPesan(t, 'far fa-file-pdf', sebab + (item.file ? '. File tetap bisa disimpan.' : '. Gunakan tombol Buka di tab baru.'));
        });
    }

    function geser(arah) {
        const n = posisi + arah;
        if (n < 0 || n >= daftar.length) return;
        posisi = n;
        kepala();
        isi();
        if (!modal.contains(document.activeElement) || document.activeElement.disabled) $m('bastPvTutup').focus();
    }

    ['bastPvPrev', 'bastPvPrev2'].forEach((id) => $m(id).addEventListener('click', () => geser(-1)));
    ['bastPvNext', 'bastPvNext2'].forEach((id) => $m(id).addEventListener('click', () => geser(1)));
    $m('bastPvHapus').addEventListener('click', () => {
        const sisa = opsiPratinjau.onHapus ? opsiPratinjau.onHapus(daftar[posisi]) : null;
        if (!sisa || !sisa.length) {
            window.jQuery(modal).modal('hide');
            return;
        }
        daftar = sisa;
        posisi = Math.min(posisi, sisa.length - 1);
        kepala();
        isi();
        $m('bastPvHapus').focus();
    });
    document.addEventListener('keydown', (e) => {
        if (!modal.classList.contains('show') || e.altKey || e.ctrlKey || e.metaKey) return;
        if (e.key === 'ArrowLeft') { e.preventDefault(); geser(-1); }
        if (e.key === 'ArrowRight') { e.preventDefault(); geser(1); }
    });
    // Lebar area pratinjau baru diketahui setelah modal tampil.
    window.jQuery(modal).on('shown.bs.modal', isi);
    window.jQuery(modal).on('hidden.bs.modal', () => {
        token++;
        stage.replaceChildren();
        daftar = [];
        opsiPratinjau = {};
    });

    return { ukuran, ekstensi, buatTile, siapkanThumbnail, pratinjau, lepas };
})();
</script>
@endpush
