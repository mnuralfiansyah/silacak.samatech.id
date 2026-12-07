<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SchoolVerificationNotificationController;
use App\Http\Routes\DashboardRoute;
use App\Http\Routes\GenerateQrRoute;
use App\Http\Routes\InboundRoute;
use App\Http\Routes\MasterDataRoute;
use App\Http\Routes\OutboundRoute;
use App\Http\Routes\RepackingRoute;
use App\Http\Routes\ReportingRoute;
use App\Http\Routes\StockRoute;
use App\Http\Routes\TrackingRoute;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Inbound\EkstraOrderController;
use App\Http\Controllers\Inbound\PurchaseOrderController;
use App\Http\Controllers\Inbound\VendorLabelingController;
use App\Http\Controllers\Inbound\SuratJalanVendorController;
use App\Http\Controllers\Inbound\ReceivingBarangController;
use App\Http\Controllers\Inbound\InboundSummaryController;
use App\Http\Controllers\Outbound\BastController;
use App\Http\Controllers\Outbound\CustomerOrderController;
use App\Http\Controllers\Outbound\ImportOrderSekolahController;
use App\Http\Controllers\Outbound\UkuranSiswaOrderController;
use App\Http\Controllers\Outbound\CocokkanOrderSekolahController;
use App\Http\Controllers\Outbound\VerifikasiSekolahController;
use App\Http\Controllers\Outbound\PickingPackingController;
use App\Http\Controllers\Outbound\SuratJalanCustomerController;
use App\Http\Controllers\Outbound\DeliveryTrackingController;
use App\Http\Controllers\Outbound\DeliveryVerificationController;
use App\Http\Controllers\Outbound\OutboundSummaryController;
use App\Http\Controllers\Repacking\PecahKoliController;
use App\Http\Controllers\Repacking\RepackingController;
use App\Http\Controllers\QRCodeController;
use App\Http\Controllers\Master\BarangController;
use App\Http\Controllers\Master\SatuanBarangController;
use App\Http\Controllers\Master\VendorController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\GudangController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\Master\ProyekController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\KotaController;
use App\Http\Controllers\Master\KecamatanController;
use App\Http\Controllers\Master\SiswaController;
use App\Http\Controllers\Stock\StockController;
use App\Http\Controllers\Stock\PengeluaranAntarGudangController;
use App\Http\Controllers\Stock\PenerimaanAntarGudangController;
use App\Http\Controllers\Tracking\TrackingController;
use App\Http\Controllers\Laporan\LaporanController;
use App\Http\Controllers\Master\EkspedisiController;
use App\Http\Controllers\Master\KategoriBarangController;
use App\Http\Controllers\Master\KurirController;
use App\Http\Controllers\Master\PenyediaController;
use App\Http\Controllers\Master\PerusahaanController;
use App\Http\Controllers\Master\SettingController;
use App\Http\Controllers\Outbound\PengeluaranBarangController;
use App\Http\Controllers\PengirimanController;

DashboardRoute::register();
InboundRoute::register();
OutboundRoute::register();
RepackingRoute::register();
GenerateQrRoute::register();
MasterDataRoute::register();
StockRoute::register();
TrackingRoute::register();
ReportingRoute::register();

Route::get('/tes_kurir_1', function () {
    return view('kurir');
})->name('tes_kurir_1');

Route::get('/tes_kurir_2', function () {
    return view('kurir2');
})->name('tes_kurir_2');

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/notifications', [SchoolVerificationNotificationController::class, 'index'])
        ->name('verification_notifications.index');
});




// Route::get('/dashboardindex', function () {
//     return view('dashboard');
// })->name('dashboardindex');





/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/


Route::get('/master/barangs/{id}/barcode/print', [BarangController::class, 'barcodeAutoPrint'])
     ->name('barangs.barcode.autoprint');

     
// Dashboard
Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard')
    ->middleware(['auth', 'school.no.dashboard']);

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboardHome')
    ->middleware(['auth', 'school.no.dashboard', 'permission:view.dashboard']);

// PROYEK: superadmin semua proyek memilih proyek dan mengelola daftar proyek.
Route::middleware(['auth', 'superadmin.global'])->group(function () {
    Route::post('/proyek/pilih', [ProyekController::class, 'pilih'])->name('proyek.pilih');
    Route::resource('admin/proyek', ProyekController::class)
        ->parameters(['proyek' => 'proyek'])
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->names('proyek');
});

// INBOUND ROUTES
Route::prefix('inbound')->middleware(['auth'])->group(function () {
    // Purchase Order
    Route::resource('purchase_orders', PurchaseOrderController::class)
        ->middleware('permission:view.purchase_orders,create.purchase_orders,edit.purchase_orders,delete.purchase_orders');


        Route::get('purchase_orders/{id}/barcode', [PurchaseOrderController::class, 'barcode'])
        ->name('purchase_orders.barcode')->middleware('permission:view.purchase_orders');



    Route::get('purchase_orders/{id}/print', [PurchaseOrderController::class, 'printPdf'])
        ->name('purchase_orders.print')
        ->middleware('permission:view.purchase_orders');


        Route::resource('ekstra_orders', EkstraOrderController::class)
        ->middleware('permission:view.ekstra_orders,create.ekstra_orders,edit.ekstra_orders,delete.ekstra_orders');


    

        // Route::get('ajax/barangs/modal', [\App\Http\Controllers\Inbound\PurchaseOrderController::class, 'ajaxBarangModal'])->name('ajax.barangs.modal');
    Route::get('ajax/barangs/lookup', [PurchaseOrderController::class, 'ajaxLookupBarcode'])->name('ajax.barangs.lookup');
    Route::get('ajax/barangs/{barang}/varians', [PurchaseOrderController::class, 'ajaxVarians'])->name('ajax.barangs.varians');


     Route::post('purchase_orders/{id}/verify', [PurchaseOrderController::class, 'verify'])->name('purchase_orders.verify');
    Route::post('purchase_orders/{id}/unverify', [PurchaseOrderController::class, 'unverify'])->name('purchase_orders.unverify');


           Route::get('ajax/barangs/modal', [PurchaseOrderController::class, 'ajaxBarangModal'])->name('ajax.barangs.modal');

    // Receiving AJAX - Purchase Orders helper
    Route::get('ajax/purchase-orders/by-vendor', [ReceivingBarangController::class, 'ajaxPOByVendor'])->name('ajax.purchase_orders.by_vendor');
    Route::get('ajax/purchase-orders/{po}/items', [ReceivingBarangController::class, 'ajaxPOItems'])->name('ajax.purchase_orders.items');

    // Vendor Labeling
    Route::resource('vendor_labelings', VendorLabelingController::class)
        ->middleware('permission:view.vendor_labelings,create.vendor_labelings,edit.vendor_labelings,delete.vendor_labelings');
    
    // Surat Jalan Vendor
    Route::resource('surat_jalan_vendors', SuratJalanVendorController::class)
        ->middleware('permission:view.surat_jalan_vendors,create.surat_jalan_vendors,edit.surat_jalan_vendors,delete.surat_jalan_vendors');
    
    // Receiving Barang
    Route::resource('receiving_barangs', ReceivingBarangController::class)
        ->middleware('permission:view.receiving_barangs,create.receiving_barangs,edit.receiving_barangs,delete.receiving_barangs');
    Route::post('receiving_barangs/{id}/verify', [ReceivingBarangController::class, 'verify'])
        ->middleware('permission:verifikasi.receiving_barangs')
        ->name('receiving_barangs.verify');
    Route::post('receiving_barangs/{id}/unverify', [ReceivingBarangController::class, 'unverify'])
        ->middleware('permission:unverifikasi.receiving_barangs')
        ->name('receiving_barangs.unverify');
    Route::get('receiving_barangs/{id}/print', [ReceivingBarangController::class, 'printPdf'])
        ->middleware('permission:view.receiving_barangs')
        ->name('receiving_barangs.print');
    
    // Inbound Summary
    Route::get('summary', [InboundSummaryController::class, 'index'])
        ->name('inbound.summary')
        ->middleware('permission:view.inbound_summary');
});

// OUTBOUND ROUTES
Route::prefix('outbound')->middleware(['auth'])->group(function () {
    // Customer Order
    Route::get('customer_orders/template', [CustomerOrderController::class, 'template'])
        ->name('customer_orders.template')
        ->middleware('permission:view.customer_orders');
    Route::get('customer_orders/export', [CustomerOrderController::class, 'export'])
        ->name('customer_orders.export')
        ->middleware('permission:view.customer_orders');
    // Import Order Sekolah: didaftarkan sebelum Route::resource supaya "import" tidak dianggap {id}.
    Route::middleware('permission:create.customer_orders')->group(function () {
        Route::get('customer_orders/import', [ImportOrderSekolahController::class, 'form'])
            ->name('customer_orders.import');
        Route::get('customer_orders/import/template', [ImportOrderSekolahController::class, 'template'])
            ->name('customer_orders.import.template');
        Route::post('customer_orders/import/pratinjau', [ImportOrderSekolahController::class, 'pratinjau'])
            ->name('customer_orders.import.pratinjau');
        Route::post('customer_orders/import/simpan', [ImportOrderSekolahController::class, 'simpan'])
            ->name('customer_orders.import.simpan');
        Route::post('customer_orders/import/batal', [ImportOrderSekolahController::class, 'batal'])
            ->name('customer_orders.import.batal');
    });
    // Cek data sistem terhadap data manual: cocokkan file Excel dan rekap barang per order.
    Route::middleware('permission:view.customer_orders')->group(function () {
        Route::get('customer_orders/cocokkan', [CocokkanOrderSekolahController::class, 'form'])
            ->name('customer_orders.cocokkan');
        Route::post('customer_orders/cocokkan', [CocokkanOrderSekolahController::class, 'cocokkan'])
            ->name('customer_orders.cocokkan.proses');
        Route::get('customer_orders/rekap-barang', [CocokkanOrderSekolahController::class, 'rekap'])
            ->name('customer_orders.rekap_barang');
    });

    // Edit ukuran siswa (Data Siswa) order; qty barang berukuran ikut disesuaikan.
    Route::get('customer_orders/{id}/ukuran-siswa', [UkuranSiswaOrderController::class, 'edit'])
        ->whereNumber('id')
        ->name('customer_orders.ukuran_siswa.edit');
    Route::put('customer_orders/{id}/ukuran-siswa', [UkuranSiswaOrderController::class, 'update'])
        ->whereNumber('id')
        ->name('customer_orders.ukuran_siswa.update');
    Route::resource('customer_orders', CustomerOrderController::class)
        ->middleware('permission:view.customer_orders,create.customer_orders,edit.customer_orders,delete.customer_orders');
    Route::post('customer_orders/{id}/verify', [CustomerOrderController::class, 'verify'])
        ->middleware('permission:verifikasi.customer_orders')
        ->name('customer_orders.verify');
    Route::post('customer_orders/{id}/unverify', [CustomerOrderController::class, 'unverify'])
        ->middleware('permission:unverifikasi.customer_orders')
        ->name('customer_orders.unverify');
    Route::post('customer_orders/{id}/complete', [CustomerOrderController::class, 'complete'])
        ->middleware('permission:verifikasi.customer_orders')
        ->name('customer_orders.complete');
    Route::post('customer_orders/{id}/uncomplete', [CustomerOrderController::class, 'uncomplete'])
        ->middleware('permission:unverifikasi.customer_orders')
        ->name('customer_orders.uncomplete');
    Route::post('customer_orders/{id}/complete-delivery', [CustomerOrderController::class, 'completeDelivery'])
        ->middleware('permission:edit.customer_orders')
        ->name('customer_orders.complete_delivery');
    Route::get('customer_orders/{id}/print', [CustomerOrderController::class, 'printPdf'])
        ->middleware('permission:view.customer_orders')
        ->name('customer_orders.print');
    // Cetak BAST per kategori barang yang dipesan, langsung dari Order Sekolah.
    Route::get('customer_orders/{id}/bast', [CustomerOrderController::class, 'printBast'])
        ->middleware('permission:view.customer_orders')
        ->name('customer_orders.print_bast');

    // Serah Terima BAST & tanda terima ke penyedia
    Route::get('basts/sekolah', [BastController::class, 'sekolah'])
        ->name('basts.sekolah')
        ->middleware('permission:create.basts,edit.basts');
    Route::get('basts/{bast}/dokumen/{dokumen?}', [BastController::class, 'dokumen'])
        ->name('basts.dokumen')
        ->middleware('permission:view.basts');
    Route::resource('basts', BastController::class)
        ->middleware('permission:view.basts,create.basts,edit.basts,delete.basts');

    Route::get('verifikasi_sekolah', [VerifikasiSekolahController::class, 'index'])
        ->name('verifikasi_sekolah.index')
        ->middleware('permission:view.verifikasi_sekolah');
    Route::get('verifikasi_sekolah/{id}', [VerifikasiSekolahController::class, 'show'])
        ->name('verifikasi_sekolah.show')
        ->middleware('permission:view.verifikasi_sekolah');
    Route::put('verifikasi_sekolah/{id}', [VerifikasiSekolahController::class, 'update'])
        ->name('verifikasi_sekolah.update')
        ->middleware('permission:verifikasi.verifikasi_sekolah');
    Route::post('verifikasi_sekolah/{id}/notes', [VerifikasiSekolahController::class, 'storeNote'])
        ->name('verifikasi_sekolah.notes.store')
        ->middleware('permission:verifikasi.verifikasi_sekolah');
    Route::get('verifikasi_sekolah/{id}/notes/{noteId}/files/{mediaId}', [VerifikasiSekolahController::class, 'showNoteAttachment'])
        ->name('verifikasi_sekolah.notes.file')
        ->middleware('permission:view.verifikasi_sekolah');
    Route::post('verifikasi_sekolah/{id}/bukti-terima', [VerifikasiSekolahController::class, 'uploadBuktiTerima'])
        ->name('verifikasi_sekolah.bukti_terima.upload')
        ->middleware('permission:verifikasi.verifikasi_sekolah');
    Route::post('verifikasi_sekolah/{id}/bukti-terima/validasi', [VerifikasiSekolahController::class, 'validateBuktiTerima'])
        ->name('verifikasi_sekolah.bukti_terima.validate')
        ->middleware('permission:verifikasi.verifikasi_sekolah');
    Route::get('verifikasi_sekolah/{id}/bukti-terima/{mediaId}', [VerifikasiSekolahController::class, 'showBuktiTerima'])
        ->name('verifikasi_sekolah.bukti_terima.file')
        ->middleware('permission:view.verifikasi_sekolah');
    
    // Picking & Packing
    Route::resource('picking_packings', PickingPackingController::class)
        ->middleware('permission:view.picking_packings,create.picking_packings,edit.picking_packings,delete.picking_packings');
    
    // Pengeluaran Barang (Outbound Goods Issue)
    Route::get('pengeluaran_barangs/export', [\App\Http\Controllers\Outbound\PengeluaranBarangController::class, 'export'])
        ->middleware('permission:view.pengeluaran_barangs')->name('pengeluaran_barangs.export');
    Route::resource('pengeluaran_barangs', \App\Http\Controllers\Outbound\PengeluaranBarangController::class)
        ->middleware('permission:view.pengeluaran_barangs,create.pengeluaran_barangs,edit.pengeluaran_barangs,delete.pengeluaran_barangs');
    Route::patch('pengeluaran_barangs/{id}/koli', [\App\Http\Controllers\Outbound\PengeluaranBarangController::class, 'updateKoli'])
        ->middleware('permission:edit.pengeluaran_barangs')->name('pengeluaran_barangs.update_koli');
    Route::post('pengeluaran_barangs/{id}/verify', [\App\Http\Controllers\Outbound\PengeluaranBarangController::class, 'verify'])
        ->middleware('permission:verifikasi.pengeluaran_barangs')->name('pengeluaran_barangs.verify');
    Route::post('pengeluaran_barangs/{id}/unverify', [\App\Http\Controllers\Outbound\PengeluaranBarangController::class, 'unverify'])
        ->middleware('permission:unverifikasi.pengeluaran_barangs')->name('pengeluaran_barangs.unverify');
    Route::get('pengeluaran_barangs/{id}/print', [\App\Http\Controllers\Outbound\PengeluaranBarangController::class, 'printPdf'])
        ->middleware('permission:view.pengeluaran_barangs')->name('pengeluaran_barangs.print');

    Route::get('pengeluaran_barangs/{id}/print_label_koli', [\App\Http\Controllers\Outbound\PengeluaranBarangController::class, 'printLabelKoli'])
        ->middleware('permission:view.pengeluaran_barangs')->name('pengeluaran_barangs.print_label_koli');
    // AJAX helper for Customer Orders
    Route::get('ajax/customer-orders/by-customer', [\App\Http\Controllers\Outbound\PengeluaranBarangController::class, 'ajaxCOByCustomer'])->name('ajax.customer_orders.by_customer');
    Route::get('ajax/customer-orders/{co}/items', [\App\Http\Controllers\Outbound\PengeluaranBarangController::class, 'ajaxCOItems'])->name('ajax.customer_orders.items');
    
        Route::resource('pengeluaran_barangs', PengeluaranBarangController::class)
        ->middleware('permission:view.pengeluaran_barangs,create.pengeluaran_barangs,edit.pengeluaran_barangs,delete.pengeluaran_barangs');



        
    // Surat Jalan Customer
    Route::get('surat_jalan_customers/export', [SuratJalanCustomerController::class, 'export'])
        ->middleware('permission:view.surat_jalan_customers')->name('surat_jalan_customers.export');
    Route::resource('surat_jalan_customers', SuratJalanCustomerController::class)
        ->except(['show'])
        ->middleware('permission:view.surat_jalan_customers,create.surat_jalan_customers,edit.surat_jalan_customers,delete.surat_jalan_customers');
    Route::get('surat_jalan_customers/{id}', [SuratJalanCustomerController::class, 'show'])
        ->middleware('permission:view.surat_jalan_customers,view.laporan_order_sekolah')
        ->name('surat_jalan_customers.show');
    Route::post('surat_jalan_customers/{id}/verify', [SuratJalanCustomerController::class, 'verify'])
        ->middleware('permission:verifikasi.surat_jalan_customers')->name('surat_jalan_customers.verify');
    Route::post('surat_jalan_customers/{id}/unverify', [SuratJalanCustomerController::class, 'unverify'])
        ->middleware('permission:unverifikasi.surat_jalan_customers')->name('surat_jalan_customers.unverify');
    Route::post('surat_jalan_customers/{id}/complete', [SuratJalanCustomerController::class, 'complete'])
        ->middleware('permission:edit.surat_jalan_customers')->name('surat_jalan_customers.complete');
    Route::get('surat_jalan_customers/{id}/print', [SuratJalanCustomerController::class, 'printPdf'])
        ->middleware('permission:view.surat_jalan_customers')->name('surat_jalan_customers.print');
    Route::get('surat_jalan_customers/{id}/print/{dokumen}', [SuratJalanCustomerController::class, 'printPdf'])
        ->whereIn('dokumen', ['bast', 'surat_jalan','data_siswa', 'checklist_barang', 'checklist_koli', 'surat_jalan_v2', 'checklist_barang_v2'])
        ->middleware('permission:view.surat_jalan_customers')->name('surat_jalan_customers.print_dokumen');
    Route::get('surat_jalan_customers/{id}/print_label_koli', [SuratJalanCustomerController::class, 'printLabelKoli'])
        ->middleware('permission:view.surat_jalan_customers')->name('surat_jalan_customers.print_label_koli');

    // Cetak gabungan: beberapa surat jalan satu order & sekolah dicetak jadi satu dengan QR induk.
    Route::get('surat_jalan_customers/{id}/gabungan', [SuratJalanCustomerController::class, 'gabungan'])
        ->middleware('permission:view.surat_jalan_customers')->name('surat_jalan_customers.gabungan');
    Route::post('surat_jalan_customers/{id}/gabungan', [SuratJalanCustomerController::class, 'simpanGabungan'])
        ->middleware('permission:edit.surat_jalan_customers')->name('surat_jalan_customers.gabungan.simpan');
    Route::get('surat_jalan_customers/{id}/print_gabungan', [SuratJalanCustomerController::class, 'printGabungan'])
        ->middleware('permission:view.surat_jalan_customers')->name('surat_jalan_customers.print_gabungan');
    // Status sorting: pop-up qty order, sudah disortir, dan jadi surat jalan di daftar surat jalan.
    Route::get('surat_jalan_customers/{id}/status_sorting', [SuratJalanCustomerController::class, 'statusSorting'])
        ->middleware('permission:view.surat_jalan_customers')->name('surat_jalan_customers.status_sorting');
    // Dokumen tambahan Surat Jalan Customer (gambar / PDF), tetap terbuka walau sudah selesai
    Route::get('surat_jalan_customers/{id}/dokumen_tambahan', [SuratJalanCustomerController::class, 'dokumenTambahan'])
        ->middleware('permission:view.surat_jalan_customers')->name('surat_jalan_customers.dokumen_tambahan');
    Route::post('surat_jalan_customers/{id}/dokumen_tambahan', [SuratJalanCustomerController::class, 'storeDokumenTambahan'])
        ->middleware('permission:edit.surat_jalan_customers')->name('surat_jalan_customers.dokumen_tambahan.store');
    Route::delete('surat_jalan_customers/{id}/dokumen_tambahan/{media}', [SuratJalanCustomerController::class, 'destroyDokumenTambahan'])
        ->middleware('permission:edit.surat_jalan_customers')->name('surat_jalan_customers.dokumen_tambahan.destroy');
    // AJAX helper for Surat Jalan Customer create
    Route::get('ajax/surat-jalan/customer-orders/by-customer', [SuratJalanCustomerController::class, 'ajaxOrdersByCustomer'])
        ->name('ajax.surat_jalan.customer_orders.by_customer');
    Route::get('ajax/surat-jalan/customer-orders/{id}/pengeluarans', [SuratJalanCustomerController::class, 'ajaxOrderPengeluarans'])
        ->name('ajax.surat_jalan.customer_orders.pengeluarans');
    Route::get('ajax/pengeluarans/by-customer', [SuratJalanCustomerController::class, 'ajaxPengeluaranByCustomer'])
        ->name('ajax.pengeluarans.by_customer');
    Route::get('ajax/pengeluarans/{id}/items', [SuratJalanCustomerController::class, 'ajaxPengeluaranItems'])
        ->name('ajax.pengeluarans.items');
    
    // Delivery Tracking
    Route::resource('delivery_trackings', DeliveryTrackingController::class)
        ->middleware('permission:view.delivery_trackings,create.delivery_trackings,edit.delivery_trackings,delete.delivery_trackings');
    
    // Delivery Verification
    Route::resource('delivery_verifications', DeliveryVerificationController::class)
        ->middleware('permission:view.delivery_verifications,create.delivery_verifications,edit.delivery_verifications,delete.delivery_verifications');
    
    // Outbound Summary
    Route::get('summary', [OutboundSummaryController::class, 'index'])
        ->name('outbound.summary')
        ->middleware('permission:view.outbound_summary');
});

// REPACKING ROUTES
Route::prefix('repacking')->middleware(['auth'])->group(function () {
    // Pecah Koli
    Route::resource('pecah_kolis', PecahKoliController::class)
        ->middleware('permission:view.pecah_kolis,create.pecah_kolis,edit.pecah_kolis,delete.pecah_kolis');
    
    // Lihat Parent
    Route::get('parent', [RepackingController::class, 'parent'])
        ->name('repacking.parent')
        ->middleware('permission:view.repacking_parent');
    
    // Repacking Report
    Route::get('report', [RepackingController::class, 'report'])
        ->name('repacking.report')
        ->middleware('permission:view.repacking_report');
});

// PENGIRIMAN (Kurir) ROUTES
// Kurir masuk lewat scan QR pada surat jalan, tanpa login, dengan gerbang PIN.
Route::prefix('pengiriman')->group(function () {
    // Halaman PIN wajib didaftarkan sebelum /{id} agar "pin" tidak terbaca sebagai id.
    Route::get('pin', [PengirimanController::class, 'pinForm'])->name('pengiriman.pin');
    Route::post('pin', [PengirimanController::class, 'pinVerify'])
        ->middleware('throttle:6,1')
        ->name('pengiriman.pin.verify');

    // Detak jantung sesi: menahan session tetap hidup dan memasok token CSRF
    // baru ke halaman kurir, supaya submit-nya tidak pernah berakhir 419.
    Route::get('sesi', [PengirimanController::class, 'sesi'])->name('pengiriman.sesi');

    // Daftar pengiriman tetap internal, hanya untuk user yang login.
    Route::get('/', [PengirimanController::class, 'index'])
        ->middleware('auth')
        ->name('pengiriman.index');

    // Hasil pengiriman yang sudah diterima: terbuka tanpa PIN.
    // kurir.proyek: halaman per surat jalan berjalan di proyek surat jalan itu.
    Route::get('/{id}', [PengirimanController::class, 'show'])
        ->middleware('kurir.proyek')
        ->whereNumber('id')
        ->name('pengiriman.show');

    // Cadangan terakhir kalau tujuan kurir tidak diketahui sama sekali:
    // daftar surat jalan yang belum diantar, tinggal ditekan salah satu.
    Route::get('lanjut', [PengirimanController::class, 'lanjut'])
        ->middleware('kurir.pin')
        ->name('pengiriman.lanjut');

    // Selama belum diterima, form pengiriman dijaga PIN kurir.
    Route::middleware(['kurir.proyek', 'kurir.pin'])->group(function () {
        Route::get('/{id}/edit', [PengirimanController::class, 'edit'])
            ->whereNumber('id')
            ->name('pengiriman.edit');
        Route::put('/{id}/edit', [PengirimanController::class, 'update'])
            ->whereNumber('id')
            ->name('pengiriman.update');
        Route::post('surat-jalan/{id}/terima', [PengirimanController::class, 'terima'])
            ->whereNumber('id')
            ->name('pengiriman.terima');

        // Unduh foto bukti. Ikut aturan gerbang yang sama dengan halamannya:
        // bebas PIN kalau surat jalannya sudah diterima.
        Route::get('/{id}/foto/{media}/unduh', [PengirimanController::class, 'downloadFoto'])
            ->whereNumber(['id', 'media'])
            ->name('pengiriman.foto.unduh');
    });
});

Route::get('/profil_kurir', [PengirimanController::class, 'profil_kurir_index'])->name('profil_kurir.index');
Route::post('/profil_kurir', [PengirimanController::class, 'profil_kurir_post'])->name('profil_kurir.post');


// QR CODE ROUTES
Route::prefix('qr')->middleware(['auth'])->group(function () {
    Route::resource('qr_codes', QRCodeController::class)
        ->except(['show'])
        ->middleware('permission:view.qr_codes,create.qr_codes,edit.qr_codes,delete.qr_codes');
});

// MASTER DATA ROUTES
Route::prefix('master')->middleware(['auth'])->group(function () {
    // Import Excel + template untuk master data (App\Http\Controllers\Concerns\ImportExcel).
    // Didaftarkan sebelum Route::resource supaya "x/import" tidak tertangkap sebagai "x/{id}".
    foreach ([
        'kategori_barangs' => KategoriBarangController::class,
        'vendors' => VendorController::class,
        'ekspedisis' => EkspedisiController::class,
        'kurirs' => KurirController::class,
        'customers' => CustomerController::class,
        'siswas' => SiswaController::class,
        'gudangs' => GudangController::class,
        'kotas' => KotaController::class,
        'kecamatans' => KecamatanController::class,
    ] as $master => $controller) {
        Route::get("{$master}/template", [$controller, 'template'])
            ->name("{$master}.template")
            ->middleware("permission:view.{$master}");
        Route::get("{$master}/import", [$controller, 'importForm'])
            ->name("{$master}.import")
            ->middleware("permission:create.{$master}");
        Route::post("{$master}/import", [$controller, 'importSubmit'])
            ->name("{$master}.import.submit")
            ->middleware("permission:create.{$master}");
    }

    // Barang
    Route::get('barangs/export', [BarangController::class, 'export'])
        ->name('barangs.export')
        ->middleware('permission:view.barangs');
    Route::get('barangs/template', [BarangController::class, 'template'])
        ->name('barangs.template')
        ->middleware('permission:view.barangs');
    Route::get('barangs/import', [BarangController::class, 'importForm'])
        ->name('barangs.import')
        ->middleware('permission:view.barangs');
    Route::post('barangs/import', [BarangController::class, 'importSubmit'])
        ->name('barangs.import.submit')
        ->middleware('permission:create.barangs');
    // Barang: Cetak Label / Barcode
    Route::get('barangs/{id}/label', [BarangController::class, 'labelForm'])
        ->name('barangs.label')->middleware('permission:view.barangs');
    Route::get('barangs/{id}/barcode', [BarangController::class, 'barcode'])
        ->name('barangs.barcode')->middleware('permission:view.barangs');
    Route::get('barangs/{barang}/kartu_stok', [BarangController::class, 'kartuStok'])
        ->name('barangs.kartu_stok')->middleware('permission:view.barangs');
    Route::resource('barangs', BarangController::class)
        ->middleware('permission:view.barangs,create.barangs,edit.barangs,delete.barangs');
    
    // Vendor
    Route::get('vendors/export', [VendorController::class, 'export'])
        ->name('vendors.export')
        ->middleware('permission:view.vendors');
    Route::resource('vendors', VendorController::class)->middleware('permission:view.vendors,create.vendors,edit.vendors,delete.vendors');

    Route::get('ekspedisis/export', [EkspedisiController::class, 'export'])
        ->name('ekspedisis.export')
        ->middleware('permission:view.ekspedisis');
    Route::resource('ekspedisis', EkspedisiController::class)->middleware('permission:view.ekspedisis,create.ekspedisis,edit.ekspedisis,delete.ekspedisis');

    Route::get('kurirs/export', [KurirController::class, 'export'])
        ->name('kurirs.export')
        ->middleware('permission:view.kurirs');
    Route::resource('kurirs', KurirController::class)->middleware('permission:view.kurirs,create.kurirs,edit.kurirs,delete.kurirs');
    Route::post('kurirs/{kurir}/change-password', [KurirController::class, 'changePassword'])
        ->name('kurirs.change_password')
        ->middleware('permission:edit.kurirs');

    


        
    
    // Customer
    Route::get('customers/export', [CustomerController::class, 'export'])
        ->name('customers.export')
        ->middleware('permission:view.customers');
    Route::resource('customers', CustomerController::class)
        ->middleware('permission:view.customers,create.customers,edit.customers,delete.customers');
    
    // Gudang
    Route::get('gudangs/export', [GudangController::class, 'export'])
        ->name('gudangs.export')
        ->middleware('permission:view.gudangs');
    Route::resource('gudangs', GudangController::class)->middleware('permission:view.gudangs,create.gudangs,edit.gudangs,delete.gudangs');


    // Gudang
    Route::get('kategori_barangs/export', [KategoriBarangController::class, 'export'])
        ->name('kategori_barangs.export')
        ->middleware('permission:view.kategori_barangs');
    Route::resource('kategori_barangs', KategoriBarangController::class)->middleware('permission:view.kategori_barangs,create.kategori_barangs,edit.kategori_barangs,delete.kategori_barangs');
    Route::resource('satuan_barangs', SatuanBarangController::class)->except('show');




    Route::get('penyedias/export', [PenyediaController::class, 'export'])
        ->name('penyedias.export')
        ->middleware('permission:view.penyedias');
    Route::resource('penyedias', PenyediaController::class)->middleware('permission:view.penyedias,create.penyedias,edit.penyedias,delete.penyedias');

    Route::get('perusahaan', [PerusahaanController::class, 'edit'])
        ->name('perusahaan.edit')
        ->middleware('permission:view.settings');
    Route::put('perusahaan', [PerusahaanController::class, 'update'])
        ->name('perusahaan.update')
        ->middleware('permission:edit.settings');



    Route::get('settings/export', [SettingController::class, 'export'])
        ->name('settings.export')
        ->middleware('permission:view.settings');
    Route::resource('settings', SettingController::class)->middleware('permission:view.settings,create.settings,edit.settings,delete.settings');


    // User Management
    Route::get('users/export', [UserController::class, 'export'])
        ->name('users.export')
        ->middleware('permission:view.users');
    Route::resource('users', UserController::class)
        ->middleware('permission:view.users,create.users,edit.users,delete.users');
    
    // Role Management
    Route::get('roles/export', [RoleController::class, 'export'])
        ->name('roles.export')
        ->middleware('permission:view.roles');
    Route::resource('roles', RoleController::class)
        ->middleware('permission:view.roles,create.roles,edit.roles,delete.roles');

    // Kota
    Route::get('kotas/export', [KotaController::class, 'export'])
        ->name('kotas.export')
        ->middleware('permission:view.kotas');
    Route::resource('kotas', KotaController::class)
        ->middleware('permission:view.kotas,create.kotas,edit.kotas,delete.kotas');

    // AJAX: Kota by Provinsi
    Route::get('ajax/kotas/by-provinsi', [KotaController::class, 'ajaxByProvinsi'])->name('ajax.kotas.by_provinsi');

    // Kecamatan
    Route::get('kecamatans/export', [KecamatanController::class, 'export'])
        ->name('kecamatans.export')
        ->middleware('permission:view.kecamatans');
    Route::resource('kecamatans', KecamatanController::class)
        ->middleware('permission:view.kecamatans,create.kecamatans,edit.kecamatans,delete.kecamatans');

    // AJAX: Kecamatan by Kota
    Route::get('ajax/kecamatans/by-kota', [KecamatanController::class, 'ajaxByKota'])->name('ajax.kecamatans.by_kota');

    // Siswa
    Route::get('siswas/export', [SiswaController::class, 'export'])
        ->name('siswas.export')
        ->middleware('permission:view.siswas');
    Route::resource('siswas', SiswaController::class)
        ->middleware('permission:view.siswas,create.siswas,edit.siswas,delete.siswas');
});

// STOCK ROUTES

    Route::get('per_barang', [StockController::class, 'perBarang'])
        ->name('stock.per_barang')
        ->middleware('permission:view.stock_per_barang');
    
    Route::get('per_qr', [StockController::class, 'perQR'])
        ->name('stock.per_qr')
        ->middleware('permission:view.stock_per_qr');
    
    Route::get('per_gudang', [StockController::class, 'perGudang'])
        ->name('stock.per_gudang')
        ->middleware('permission:view.stock_per_gudang');
    
    Route::get('movement', [StockController::class, 'movement'])
        ->name('stock.movement')
        ->middleware('permission:view.stock_movement');

    // Pindah Antar Gudang
    Route::resource('pengeluaran_antar_gudangs', PengeluaranAntarGudangController::class)
        ->names('pengeluaran_antar_gudangs')
        ->middleware('permission:view.pengeluaran_antar_gudangs,create.pengeluaran_antar_gudangs,edit.pengeluaran_antar_gudangs,delete.pengeluaran_antar_gudangs');


    Route::post('pengeluaran_antar_gudang/{id}/verify', [PengeluaranAntarGudangController::class, 'verify'])
        // ->middleware('permission:pengeluaran_antar_gudangs.verifikasi')
        ->name('pengeluaran_antar_gudangs.verify');


    Route::post('pengeluaran_antar_gudang/{id}/unverify', [PengeluaranAntarGudangController::class, 'unverify'])
        // ->middleware('permission:pengeluaran_antar_gudangs.unverifikasi')
        ->name('pengeluaran_antar_gudangs.unverify');

    Route::get('pengeluaran_antar_gudang/{id}/print', [PengeluaranAntarGudangController::class, 'printPdf'])
        // ->middleware('permission:view.pengeluaran_antar_gudang')
        ->name('pengeluaran_antar_gudangs.print');
    


        Route::resource('penerimaan_antar_gudangs', PenerimaanAntarGudangController::class)
        ->names('penerimaan_antar_gudangs')
        ->middleware('permission:view.penerimaan_antar_gudangs,create.penerimaan_antar_gudangs,edit.penerimaan_antar_gudangs,delete.penerimaan_antar_gudangs');
    Route::post('penerimaan_antar_gudang/{id}/verify', [PenerimaanAntarGudangController::class, 'verify'])
        ->middleware('permission:verifikasi.penerimaan_antar_gudang')
        ->name('penerimaan_antar_gudang.verify');
    Route::post('penerimaan_antar_gudang/{id}/unverify', [PenerimaanAntarGudangController::class, 'unverify'])
        ->middleware('permission:unverifikasi.penerimaan_antar_gudang')
        ->name('penerimaan_antar_gudang.unverify');
    Route::get('penerimaan_antar_gudang/{id}/print', [PenerimaanAntarGudangController::class, 'printPdf'])
        ->middleware('permission:view.penerimaan_antar_gudang')
        ->name('penerimaan_antar_gudang.print');

    // AJAX helper untuk Penerimaan Antar Gudang
    Route::get('penerimaan_antar_gudang/ajax/pengeluaran-items', [PenerimaanAntarGudangController::class, 'ajaxPengeluaranItems'])
        ->name('penerimaan_antar_gudangs.ajax.pengeluaran_items');
    




// TRACKING ROUTES
Route::prefix('tracking')->middleware(['auth'])->group(function () {
    Route::get('qr_traceability', [TrackingController::class, 'qrTraceability'])
        ->name('tracking.qr_traceability')
        ->middleware('permission:view.tracking_qr_traceability');
    
    Route::get('order', [TrackingController::class, 'order'])
        ->name('tracking.order')
        ->middleware('permission:view.tracking_order');
    
    Route::get('audit_log', [TrackingController::class, 'auditLog'])
        ->name('tracking.audit_log')
        ->middleware('permission:view.tracking_audit_log');
});

// LAPORAN ROUTES
Route::prefix('laporan')->middleware(['auth'])->group(function () {
    Route::get('inbound', [LaporanController::class, 'inbound'])
        ->name('laporan.inbound')
        ->middleware('permission:view.laporan_inbound,export.laporan_inbound');
    
    Route::get('outbound', [LaporanController::class, 'outbound'])
        ->name('laporan.outbound')
        ->middleware('permission:view.laporan_outbound,export.laporan_outbound');
    
    Route::get('stock', [LaporanController::class, 'stock'])
        ->name('laporan.stock')
        ->middleware('permission:view.laporan_stock,export.laporan_stock');
    
    Route::get('distribusi', [LaporanController::class, 'distribusi'])
        ->name('laporan.distribusi')
        ->middleware('permission:view.laporan_distribusi,export.laporan_distribusi');
});
require __DIR__.'/auth.php';
