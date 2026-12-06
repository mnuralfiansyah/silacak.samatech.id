    /* Panel Progres Sorting di bawah kartu status. Warnanya mengikuti kartu Sorting & Gudang Transit.
       Rincian per kategori ada di menu Laporan Sorting. */
    .progres-sorting {
        --ps-teal-1: #1fb6cd;
        --ps-teal-2: #0f7a8a;
        --ps-teal-3: #0b5560;
        margin-bottom: 1.5rem;
    }
    .progres-sorting h2 { margin: 0; font-size: 1.15rem; font-weight: 700; line-height: 1.3; }
    .progres-sorting .panel-kepala { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: .75rem 1rem; }
    .progres-sorting .panel-kepala p { margin: .2rem 0 0; font-size: .85rem; }

    .panel-progres {
        position: relative;
        overflow: hidden;
        padding: 1.25rem 1.4rem 1.3rem;
        border-radius: 14px;
        background:
            radial-gradient(circle at 92% -10%, rgba(255, 255, 255, .16), transparent 45%),
            linear-gradient(135deg, var(--ps-teal-1), var(--ps-teal-2) 55%, var(--ps-teal-3));
        color: #fff;
        box-shadow: 0 6px 16px rgba(0, 0, 0, .12);
    }
    .panel-progres .panel-kepala p { opacity: .85; }
    /* inline-block, bukan inline-flex: flex membuang spasi di antara angka tebal dan teks. */
    .panel-progres .chip-sekolah {
        display: inline-block;
        padding: .35rem .8rem;
        border: 1px solid rgba(255, 255, 255, .28);
        border-radius: 999px;
        background: rgba(255, 255, 255, .14);
        font-size: .85rem;
        white-space: nowrap;
    }
    .panel-progres .panel-isi { display: flex; align-items: center; gap: 1.75rem; margin-top: 1.1rem; }

    .panel-progres .cincin {
        --persen: 0;
        display: grid;
        flex: 0 0 auto;
        place-items: center;
        width: 150px;
        height: 150px;
        border-radius: 50%;
        background: conic-gradient(#fff calc(var(--persen) * 1%), rgba(255, 255, 255, .2) 0);
    }
    .panel-progres .cincin-dalam {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 118px;
        height: 118px;
        border-radius: 50%;
        background: linear-gradient(135deg, #12909f, var(--ps-teal-3));
        box-shadow: inset 0 2px 8px rgba(0, 0, 0, .18);
    }
    .panel-progres .cincin-angka { font-size: 2rem; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .panel-progres .cincin-angka small { margin-left: 1px; font-size: 1.1rem; font-weight: 700; }
    .panel-progres .cincin-label { margin-top: .3rem; font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }

    .panel-progres .ringkas { flex: 1 1 auto; min-width: 0; }
    .panel-progres .stat-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; }
    .panel-progres .stat {
        display: flex;
        flex-direction: column;
        min-width: 0;
        padding: .7rem .9rem;
        border: 1px solid rgba(255, 255, 255, .18);
        border-radius: 12px;
        background: rgba(255, 255, 255, .1);
    }
    .panel-progres .stat-sorting { background: rgba(255, 255, 255, .22); border-color: rgba(255, 255, 255, .35); }
    .panel-progres .stat-label { font-size: .75rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; opacity: .9; }
    .panel-progres .stat-angka { margin-top: .2rem; font-size: 1.65rem; font-weight: 700; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .panel-progres .stat-sisa .stat-angka { color: #ffe08a; }
    .panel-progres .stat-satuan { font-size: .75rem; opacity: .8; }
    .panel-progres .batang-besar { height: 12px; margin-top: 1rem; overflow: hidden; border-radius: 6px; background: rgba(255, 255, 255, .2); }
    .panel-progres .batang-besar .isi { display: block; height: 100%; border-radius: 6px; background: linear-gradient(90deg, #d8fbff, #fff); }
    .panel-progres .batang-keterangan { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .25rem 1rem; margin-top: .45rem; font-size: .8rem; opacity: .9; font-variant-numeric: tabular-nums; }

    /* Tombol menuju menu Laporan Sorting. */
    .panel-progres .tautan-laporan { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1.1rem; padding-top: 1rem; border-top: 1px solid rgba(255, 255, 255, .2); }
    .panel-progres .tautan-laporan a { display: inline-flex; align-items: center; gap: .45rem; padding: .4rem .9rem; border: 1px solid #fff; border-radius: 999px; background: #fff; color: var(--ps-teal-3); font-size: .85rem; font-weight: 700; }
    .panel-progres .tautan-laporan a:hover,
    .panel-progres .tautan-laporan a:focus { text-decoration: none; background: #e6fbfe; color: var(--ps-teal-3); }
    .panel-progres .tautan-laporan a.sekunder { border-color: rgba(255, 255, 255, .35); background: rgba(255, 255, 255, .14); color: #fff; }
    .panel-progres .tautan-laporan a.sekunder:hover,
    .panel-progres .tautan-laporan a.sekunder:focus { background: rgba(255, 255, 255, .24); color: #fff; }

    @media (max-width: 991.98px) {
        .panel-progres .panel-isi { gap: 1.25rem; }
        .panel-progres .stat-angka { font-size: 1.35rem; }
    }
    @media (max-width: 767.98px) {
        .panel-progres { padding: 1rem; }
        .panel-progres .panel-isi { flex-direction: column; align-items: stretch; }
        .panel-progres .cincin { align-self: center; }
        .panel-progres .stat-grid { grid-template-columns: 1fr; gap: .5rem; }
        .panel-progres .stat { flex-direction: row; flex-wrap: wrap; align-items: baseline; gap: .1rem .4rem; padding: .55rem .8rem; }
        .panel-progres .stat-label { flex: 1 1 auto; }
        .panel-progres .stat-angka { margin-top: 0; font-size: 1.3rem; }
        .panel-progres .chip-sekolah { white-space: normal; }
    }
