    /* Kartu per proyek di dashboard superadmin (mode Semua Proyek). Warna kepala kartu = tahap proyek;
       teks putih di atasnya minimal 4,5:1. Kotak status memakai warna kartu status dashboard. */
    .status-berjalan { --kp-1: #6d28d9; --kp-2: #3730a3; --kp-pil: #4c1d95; --kp-titik: #8b5cf6; }
    .status-belum_jalan { --kp-1: #c2410c; --kp-2: #7c2d12; --kp-pil: #9a3412; --kp-titik: #f97316; }
    .status-selesai { --kp-1: #047857; --kp-2: #064e3b; --kp-pil: #065f46; --kp-titik: #10b981; }
    .status-arsip { --kp-1: #64748b; --kp-2: #334155; --kp-pil: #334155; --kp-titik: #94a3b8; }

    .kartu-proyek-daftar { margin-bottom: 1.5rem; }
    .kp-kepala-halaman { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .6rem 1rem; }
    .kp-judul { display: flex; align-items: center; gap: .75rem; }
    .kp-judul h2 { margin: 0; font-size: 1.25rem; font-weight: 700; }
    .kp-judul p { margin: 0; font-size: .875rem; color: #5c6670; }
    .kp-ikon-judul {
        display: grid; flex: 0 0 auto; place-items: center; width: 2.5rem; height: 2.5rem; border-radius: 50%;
        background: linear-gradient(135deg, #6d28d9, #3730a3); color: #fff; box-shadow: 0 4px 10px rgba(0, 0, 0, .2);
    }
    .kp-tautan { font-size: .875rem; font-weight: 700; }
    .kp-legenda { display: flex; flex-wrap: wrap; gap: .5rem; margin: .9rem 0; }
    .kp-leg {
        display: inline-flex; align-items: center; gap: .45rem; padding: .3rem .75rem; border: 1px solid #e2e8f0;
        border-radius: 999px; background: #fff; color: #334155; font-size: .8125rem; font-weight: 600;
    }
    .kp-leg i { width: 10px; height: 10px; border-radius: 50%; background: var(--kp-titik); }

    .kp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1.1rem; }
    .kartu-proyek {
        display: flex; flex-direction: column; min-width: 0; overflow: hidden; border-radius: 14px;
        background: #fff; box-shadow: 0 6px 16px rgba(0, 0, 0, .12);
    }
    .kp-kepala {
        display: flex; align-items: flex-start; gap: .875rem; padding: 1rem; color: #fff;
        background: radial-gradient(circle at 92% -20%, rgba(255, 255, 255, .2), transparent 45%), linear-gradient(135deg, var(--kp-1), var(--kp-2));
    }
    .kp-logo {
        display: grid; flex: 0 0 auto; place-items: center; width: 58px; height: 58px; overflow: hidden; border-radius: 50%;
        background: #fff; box-shadow: 0 0 0 3px rgba(255, 255, 255, .35);
    }
    .kp-logo img { width: 100%; height: 100%; padding: 6px; object-fit: contain; }
    .kp-inisial { color: var(--kp-2); font-size: 17px; font-weight: 800; letter-spacing: .02em; }
    .kp-inisial.panjang-4 { font-size: 15px; }
    .kp-inisial.panjang-5 { font-size: 14px; }
    .kp-identitas { display: flex; flex-direction: column; gap: .25rem; min-width: 0; }
    .kp-identitas h3 { margin: 0; font-size: 1.125rem; font-weight: 700; line-height: 1.25; overflow-wrap: anywhere; }
    .kp-identitas p { margin: 0; font-size: .8125rem; overflow-wrap: anywhere; }
    .kp-identitas .kp-alasan { margin-top: .1rem; font-size: .75rem; }
    .kp-lencana { display: flex; flex-wrap: wrap; align-items: center; gap: .375rem; margin-top: .125rem; }
    .kp-kode { padding: 1px 9px; border: 1px solid rgba(255, 255, 255, .35); border-radius: 999px; background: rgba(255, 255, 255, .18); font-size: .75rem; font-weight: 700; }
    .kp-status {
        display: inline-flex; align-items: center; gap: .375rem; padding: 2px 10px; border-radius: 999px;
        background: #fff; color: var(--kp-pil); font-size: .75rem; font-weight: 700; box-shadow: 0 1px 2px rgba(0, 0, 0, .12);
    }
    .kp-status i { width: 8px; height: 8px; border-radius: 50%; background: var(--kp-titik); }

    .kp-pita { display: flex; flex-wrap: wrap; align-items: center; gap: .375rem .5rem; padding: .375rem 1rem; font-size: .75rem; font-weight: 600; }
    .kp-pita a { margin-left: auto; color: inherit; text-decoration: underline; }
    .kp-pita-nama { background: #fff3cd; color: #5c4400; }
    .kp-pita-selesai { background: #d1fae5; color: #064e3b; }
    .kp-pita-lewat { background: #ffedd5; color: #7c2d12; }

    .kp-badan { display: flex; flex-direction: column; gap: .75rem; padding: .875rem 1rem; }
    .kp-label { font-size: .75rem; font-weight: 600; color: #5c6670; }
    .kp-kotak-status { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 6px; margin-top: .375rem; text-align: center; }
    .kp-kotak-status > div { display: flex; flex-direction: column; min-width: 0; padding: 8px 4px; border-radius: 10px; color: #fff; }
    .kp-kotak-status b { font-size: 1.0625rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums; }
    .kp-kotak-status span { font-size: .6875rem; font-weight: 700; }
    .kp-kotak-status .kp-antrian { background: linear-gradient(135deg, #ffd54f, #f5a000); color: #3d2c00; }
    .kp-kotak-status .kp-sorting { background: linear-gradient(135deg, #12808f, #0b5560); }
    .kp-kotak-status .kp-distribusi { background: linear-gradient(135deg, #2a6fd6, #0050a8); }
    .kp-kotak-status .kp-selesai { background: linear-gradient(135deg, #26803f, #1a6b2c); }
    .kp-angka { display: flex; align-items: center; gap: .875rem; }
    .kp-cincin {
        --persen: 0;
        display: grid; flex: 0 0 auto; place-items: center; width: 72px; height: 72px; border-radius: 50%;
        background: conic-gradient(#1fb6cd calc(var(--persen) * 1%), #dff4f7 0);
    }
    .kp-cincin > div {
        display: flex; flex-direction: column; align-items: center; justify-content: center;
        width: 56px; height: 56px; border-radius: 50%; background: #fff; color: #0b5560;
    }
    .kp-cincin b { font-size: .9375rem; font-weight: 800; line-height: 1; white-space: nowrap; }
    .kp-cincin span { font-size: .625rem; font-weight: 700; }
    .kp-ringkas { display: grid; flex: 1 1 auto; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 4px; text-align: center; }
    .kp-ringkas > div { display: flex; flex-direction: column; min-width: 0; }
    .kp-ringkas b { font-size: 1.25rem; font-weight: 800; line-height: 1.2; font-variant-numeric: tabular-nums; }
    .kp-ringkas span { font-size: .75rem; color: #5c6670; }
    .kp-ringkas .kp-bast b { color: #c40000; }
    .kp-chip { align-self: flex-start; padding: 3px 10px; border-radius: 999px; background: #e6f7fa; color: #0b5560; font-size: .75rem; font-weight: 600; }
    .kp-kosong {
        display: flex; flex-direction: column; align-items: center; gap: .25rem; margin: 1rem; padding: 1.4rem .9rem;
        border: 2px dashed #b6c2d1; border-radius: 12px; background: linear-gradient(135deg, #f8fafc, #eef2f7); text-align: center;
    }
    .kp-kosong b { font-size: .9375rem; color: #334155; }
    .kp-kosong span { font-size: .8125rem; color: #5c6670; }

    .kp-kaki { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-top: auto; padding: .625rem 1rem; border-top: 1px solid #eef0f2; }
    .kp-info { display: flex; flex-direction: column; font-size: .75rem; color: #5c6670; }
    .kp-aksi { display: flex; gap: .5rem; }
    .kp-aksi form { margin: 0; }
    .kp-edit {
        display: inline-grid; place-items: center; width: 40px; height: 40px; border: 1px solid #ced4da; border-radius: 50%;
        background: #fff; color: #495057;
    }
    .kp-edit:hover, .kp-edit:focus { background: #f1f3f5; color: #212529; }
    .kp-masuk {
        display: inline-flex; align-items: center; gap: .375rem; min-height: 40px; padding: 0 1rem; border: 0; border-radius: 999px;
        background: linear-gradient(135deg, var(--kp-1), var(--kp-2)); color: #fff; font-size: .875rem; font-weight: 700;
        box-shadow: 0 4px 10px rgba(0, 0, 0, .18); cursor: pointer;
    }
    .kp-masuk:hover, .kp-masuk:focus { filter: brightness(1.1); }
    .kp-masuk:focus-visible, .kp-edit:focus-visible, .kp-tambah:focus-visible { outline: 3px solid var(--kp-titik, #8b5cf6); outline-offset: 2px; }

    .kp-tambah {
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; min-height: 220px; padding: 1rem;
        border: 2px dashed #b6c2d1; border-radius: 14px; background: linear-gradient(135deg, #f8fafc, #eef2f7); color: #334155; text-align: center;
    }
    .kp-tambah:hover, .kp-tambah:focus { border-color: #8b5cf6; color: #334155; text-decoration: none; }
    .kp-tambah > span {
        display: grid; place-items: center; width: 52px; height: 52px; border-radius: 50%;
        background: linear-gradient(135deg, #6d28d9, #3730a3); color: #fff; font-size: 1.25rem; box-shadow: 0 6px 14px rgba(0, 0, 0, .2);
    }
    .kp-tambah b { font-size: 1rem; }
    .kp-tambah small { font-size: .8125rem; color: #5c6670; }
