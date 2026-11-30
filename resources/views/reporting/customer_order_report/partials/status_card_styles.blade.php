    /* Kartu ringkasan status. Warnanya mengikuti badge status di tabel. */
    .warna-semua { --warna-1: #64748b; --warna-2: #334155; }
    .warna-menunggu { --warna-1: #ffd54f; --warna-2: #f5a000; --teks: #3d2c00; --lacak: rgba(61, 44, 0, .15); --isi: rgba(61, 44, 0, .75); --latar-ikon: rgba(255, 255, 255, .45); }
    .warna-sorting { --warna-1: #1fb6cd; --warna-2: #0f7a8a; }
    .warna-kirim { --warna-1: #3b93ff; --warna-2: #0056b3; }
    .warna-selesai { --warna-1: #38b957; --warna-2: #1c7430; }
    /* Merah lampu lalu lintas; dibuat sedikit lebih gelap dari #ff0000 agar teks putih tetap >= 4.5:1. */
    .warna-bast { --warna-1: #e81414; --warna-2: #c40000; }

    /* Kolom ikut tinggi baris, jadi semua kartu sebaris sama tinggi. */
    .kartu-ringkasan > [class*="col-"] { display: flex; margin-bottom: 1rem; }
    .kartu-status {
        display: flex;
        flex: 1 1 auto;
        flex-direction: column;
        min-width: 0;
        padding: .9rem 1rem .85rem;
        border-radius: 14px;
        background: linear-gradient(135deg, var(--warna-1), var(--warna-2));
        color: var(--teks, #fff);
        box-shadow: 0 6px 16px rgba(0, 0, 0, .12);
        transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease, filter .15s ease;
        /* Lebar kartu tidak mengikuti panjang angka, jadi enam kartu tetap sebaris; angka menyesuaikan lebar kartu. */
        container-type: inline-size;
    }
    .kartu-status:hover,
    .kartu-status:focus { color: var(--teks, #fff); text-decoration: none; transform: translateY(-2px); box-shadow: 0 10px 22px rgba(0, 0, 0, .18); }
    .kartu-status:focus-visible { outline: 3px solid var(--warna-2); outline-offset: 3px; }
    .kartu-status .atas { display: flex; align-items: flex-start; justify-content: space-between; gap: .5rem; }
    .kartu-status .angka { font-size: 2rem; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .kartu-status .ikon {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 50%;
        background: var(--latar-ikon, rgba(255, 255, 255, .22));
        font-size: 1.1rem;
    }
    /* Angka siswa sampai lima digit (28.308) lebarnya sekitar 3,2 kali ukuran huruf; ikon dan jaraknya 3rem.
       Di kartu sempit angka mengecil supaya tidak menabrak ikon, dan di kartu yang lebih sempit lagi ikonnya disembunyikan. */
    .kartu-status .angka { font-size: clamp(1.5rem, calc((100cqi - 3rem) / 3.2), 2rem); }
    @container (max-width: 125px) {
        .kartu-status .ikon { display: none; }
        .kartu-status .angka { font-size: clamp(1.25rem, calc(100cqi / 3.2), 2rem); }
    }
    .kartu-status .judul { margin-top: .2rem; font-size: .95rem; font-weight: 600; line-height: 1.25; }
    .kartu-status .jumlah-sekolah { margin-top: .35rem; font-size: .85rem; font-weight: 600; line-height: 1.2; }
    /* Keterangan dan batang selalu di dasar kartu, jadi sejajar antarkartu. */
    .kartu-status .bawah { margin-top: auto; padding-top: .6rem; }
    .kartu-status .keterangan { display: flex; align-items: baseline; justify-content: space-between; gap: .5rem; font-size: .78rem; line-height: 1.3; opacity: .92; }
    .kartu-status .persen { font-size: 1.15rem; font-weight: 700; line-height: 1; white-space: nowrap; }
    .kartu-status .batang { display: flex; gap: 2px; height: 6px; margin-top: .35rem; overflow: hidden; border-radius: 3px; background: var(--lacak, rgba(255, 255, 255, .3)); }
    .kartu-status .batang .isi { border-radius: 3px; background: var(--isi, #fff); }
    .kartu-status .batang .segmen { background: var(--warna-1); }
    .kartu-status.aktif { box-shadow: 0 0 0 3px #fff, 0 0 0 6px var(--warna-2), 0 10px 22px rgba(0, 0, 0, .18); }
    /* Saat tabel disaring ke satu status, kartu lain diredupkan. */
    .kartu-status.redup { opacity: .6; filter: saturate(.75); }
    .kartu-status.redup:hover,
    .kartu-status.redup:focus { opacity: 1; filter: none; }
    @media (prefers-reduced-motion: reduce) {
        .kartu-status { transition: none; }
        .kartu-status:hover,
        .kartu-status:focus { transform: none; }
    }

