<style>
    /* Gaya bersama halaman Laporan Sorting (Kategori Barang dan Sekolah). */
    .filter-baris { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .75rem; }
    .filter-baris .kolom { min-width: 200px; }
    .filter-baris .kolom-lebar { min-width: 260px; }

    .titik-lengkap { background: #28a745; }
    .titik-sebagian { background: #f5a000; }
    .titik-belum { background: #dc3545; }

    .chip-sekolah { display: inline-flex; align-items: center; gap: .3rem; padding: .12rem .55rem; border-radius: 999px; font-size: .76rem; font-weight: 700; white-space: nowrap; }
    a.chip-sekolah:hover { text-decoration: none; filter: brightness(.95); box-shadow: 0 0 0 1px currentColor; }
    .chip-lengkap { background: #d4edda; color: #155724; }
    .chip-sebagian { background: #ffeeba; color: #856404; }
    .chip-belum { background: #f5c6cb; color: #721c24; }
    .chip-tidak { background: #eef1f4; color: #6c757d; }
    .chip-sekolah.nol { background: transparent; color: #adb5bd; font-weight: 500; }

    .progres-mini { display: flex; align-items: center; gap: .5rem; }
    .progres-mini .lacak { flex: 1 1 auto; min-width: 80px; height: 9px; overflow: hidden; border-radius: 5px; background: #e9eef3; }
    .progres-mini .isi { display: block; height: 100%; border-radius: 5px; background: linear-gradient(90deg, #1fb6cd, #0f7a8a); }
    .progres-mini .isi-lengkap { background: linear-gradient(90deg, #38b957, #1c7430); }
    .progres-mini .persen-mini { flex: 0 0 3.6rem; text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }

    .keterangan-status { display: flex; flex-wrap: wrap; gap: .25rem 1.25rem; font-size: .875rem; }
    .keterangan-status .kotak { display: inline-block; width: 1rem; height: 1rem; vertical-align: -.15rem; border: 1px solid #adb5bd; border-radius: 2px; }
    .sel-lengkap, .keterangan-status .sel-lengkap { background-color: #d4edda; }
    .sel-sebagian, .keterangan-status .sel-sebagian { background-color: #fff3cd; }
    .sel-belum, .keterangan-status .sel-belum { background-color: #f8d7da; }
    .sel-tidak { background-color: #f8f9fa; }
</style>
