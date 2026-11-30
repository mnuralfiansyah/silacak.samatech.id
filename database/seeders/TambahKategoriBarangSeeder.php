<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use App\Models\KategoriBarang;
use App\Models\SubKategoriBarang;
use DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TambahKategoriBarangSeeder extends Seeder
{
  /**
   * Run the database seeds.
   */

  // php artisan db:seed --class=TambahKategoriBarangSeeder
  public function run(): void
  {
    $datas =  DB::select($this->query);


    foreach ($datas as $key => $data) {
      $kategori_barang =  KategoriBarang::firstOrCreate(['nama_kategori_barang' => $data->kategori]);
      $sub_kategori_barang =  SubKategoriBarang::firstOrCreate(['nama_sub_kategori_barang' => $data->sub_kategori,'kategori_barang_id'=>$kategori_barang->id]);


      Barang::where('id', $data->id)
        ->update([
          'sub_kategori_barang_id' => $sub_kategori_barang->id,
          'kategori_barang_id' => $kategori_barang->id,
          'gender'=>$data->gender
        ]);
    }


    $kategori_barangs =  KategoriBarang::get();
    $chipConfig = [
      'Baju'   => ['class' => 'chip-baju',   'icon' => 'fas fa-tshirt'],
      'Celana' => ['class' => 'chip-celana', 'icon' => 'fas fa-male'],
      'Rok'    => ['class' => 'chip-rok',    'icon' => 'fas fa-female'],
      'Sepatu' => ['class' => 'chip-sepatu', 'icon' => 'fas fa-shoe-prints'],
      'Tas'    => ['class' => 'chip-tas',    'icon' => 'fas fa-shopping-bag'],
      'Atk'    => ['class' => 'chip-atk',    'icon' => 'fas fa-shopping-bag'],
      'Gamis'  => ['class' => 'chip-gamis',  'icon' => 'fas fa-mosque'],
      'Jilbab' => ['class' => 'chip-jilbab', 'icon' => 'fas fa-user-circle'],
      'Peci'   => ['class' => 'chip-peci',   'icon' => 'fas fa-hat-cowboy'],
    ];

    foreach ($kategori_barangs as $key => $kategori_barang) {
      if (isset($chipConfig[$kategori_barang->nama_kategori_barang])) {
        $kategori_barang->update([
          'icon' => $chipConfig[$kategori_barang->nama_kategori_barang]['icon'],
          'class' => $chipConfig[$kategori_barang->nama_kategori_barang]['class']
        ]);
      }
    }


    $cos =  CustomerOrder::with('barangs')->get();

    $barang = Barang::where('kode_barang','atk')->firstOrFail();
    foreach ($cos as $key => $co) {
      $tas_qty = CustomerOrderBarang::where('barang_id',459)->where('customer_order_id',$co->id)->first()->qty ?? 0;


      CustomerOrderBarang::firstOrCreate([
        'barang_id'=>469,
        'customer_order_id'=>$co->id
      ])->update([
        'qty'=>$tas_qty,
        'satuan'=>$barang->satuan,
      ]);

      $result = (object) $this->calculateGenderTotals($co);

      $co->update([
        'jumlah_pria'=>$result->pria,
        'jumlah_wanita'=>$result->wanita,
        'jumlah_siswa'=>$result->pria + $result->wanita
      ]);
    }
  }

  public $query = "SELECT 
       b.id,
  b.nama_barang,
  CASE

    WHEN b.kode_barang = 'ATK' THEN 'ATK'

    -- Tas Sekolah
    WHEN b.nama_barang REGEXP '^TAS SEKOLAH$' THEN 'Tas Sekolah'
    
    -- Sepatu
    WHEN b.nama_barang REGEXP '^SEPATU MODEL 1' THEN 'Sepatu Model 1'
    WHEN b.nama_barang REGEXP '^SEPATU MODEL 2' THEN 'Sepatu Model 2'
    
    -- SD SKH/SLB
    WHEN b.nama_barang REGEXP '^V2 - BAJU SD SKH/SLB' THEN 'Baju SD SKH/SLB'
    WHEN b.nama_barang REGEXP '^V2 - CELANA SD SKH/SLB' THEN 'Celana SD SKH/SLB'
    WHEN b.nama_barang REGEXP '^V2 - ROK SD SKH/SLB' THEN 'Rok SD SKH/SLB'
    
    -- SMP SKH/SLB
    WHEN b.nama_barang REGEXP '^V2 - BAJU SMP SKH/SLB' THEN 'Baju SMP SKH/SLB'
    WHEN b.nama_barang REGEXP '^V2 - CELANA SMP SKH/SLB' THEN 'Celana SMP SKH/SLB'
    WHEN b.nama_barang REGEXP '^V2 - ROK SMP SKH/SLB' THEN 'Rok SMP SKH/SLB'
    
    -- SMA SKH/SLB
    WHEN b.nama_barang REGEXP '^V2 - BAJU SMA SKH/SLB' THEN 'Baju SMA SKH/SLB'
    WHEN b.nama_barang REGEXP '^V2 - CELANA SMA SKH/SLB' THEN 'Celana SMA SKH/SLB'
    WHEN b.nama_barang REGEXP '^V2 - ROK SMA SKH/SLB' THEN 'Rok SMA SKH/SLB'
    
    -- V1 SMP
    WHEN b.nama_barang REGEXP '^V1 - BAJU (SMP|MTS PRIA)' THEN 'Baju Pria SMP V1'
    WHEN b.nama_barang REGEXP '^V1 - CELANA (SMP|MTS)' THEN 'Celana Pria SMP V1'
    WHEN b.nama_barang REGEXP '^V1 - BAJU MTS WANITA' THEN 'Baju Wanita SMP V1'
    WHEN b.nama_barang REGEXP '^V1 - ROK (SMP|MTS)' THEN 'Rok Wanita SMP V1'
    
    -- V2 SMP
    WHEN b.nama_barang REGEXP '^V2 - BAJU (SMP|MTS PRIA)' AND b.nama_barang NOT REGEXP 'SKH/SLB' THEN 'Baju Pria SMP V2'
    WHEN b.nama_barang REGEXP '^V2 - CELANA (SMP|MTS)' AND b.nama_barang NOT REGEXP 'SKH/SLB' THEN 'Celana Pria SMP V2'
    WHEN b.nama_barang REGEXP '^V2 - BAJU MTS WANITA' THEN 'Baju Wanita SMP V2'
    WHEN b.nama_barang REGEXP '^V2 - ROK (SMP|MTS)' AND b.nama_barang NOT REGEXP 'SKH/SLB' THEN 'Rok Wanita SMP V2'
    
    -- V1 SMA
    WHEN b.nama_barang REGEXP '^V1 - BAJU (SMA|MA PRIA)' THEN 'Baju Pria SMA V1'
    WHEN b.nama_barang REGEXP '^V1 - CELANA (SMA|MA)' THEN 'Celana Pria SMA V1'
    WHEN b.nama_barang REGEXP '^V1 - BAJU MA WANITA' THEN 'Baju Wanita SMA V1'
    WHEN b.nama_barang REGEXP '^V1 - ROK (SMA|MA)' THEN 'Rok Wanita SMA V1'
    
    -- V2 SMA
    WHEN b.nama_barang REGEXP '^V2 - BAJU (SMA|MA PRIA)' AND b.nama_barang NOT REGEXP 'SKH/SLB' THEN 'Baju Pria SMA V2'
    WHEN b.nama_barang REGEXP '^V2 - CELANA (SMA|MA)' AND b.nama_barang NOT REGEXP 'SKH/SLB' THEN 'Celana Pria SMA V2'
    WHEN b.nama_barang REGEXP '^V2 - BAJU MA WANITA' THEN 'Baju Wanita SMA V2'
    WHEN b.nama_barang REGEXP '^V2 - ROK (SMA|MA)' AND b.nama_barang NOT REGEXP 'SKH/SLB' THEN 'Rok Wanita SMA V2'

    -- Gamis
    WHEN b.nama_barang REGEXP '^GAMIS PUTRA' THEN 'Gamis Putra'
    WHEN b.nama_barang REGEXP '^GAMIS PUTRI' THEN 'Gamis Putri'

    -- Jilbab
    WHEN b.nama_barang REGEXP '^JILBAB' THEN 'Jilbab'

    -- Peci
    WHEN b.nama_barang REGEXP '^PECI' THEN 'Peci'
    
    ELSE 'Tidak Terkategori'
  END AS sub_kategori,

  CASE
    WHEN b.nama_barang REGEXP '^V(1|2) - CELANA' THEN 'Pria'
    WHEN b.nama_barang REGEXP '^V(1|2) - ROK' THEN 'Wanita'
    ELSE NULL
  END AS gender,

  CASE
    WHEN b.kode_barang = 'ATK' THEN 'ATK'
    WHEN b.nama_barang REGEXP '^TAS' THEN 'Tas'
    WHEN b.nama_barang REGEXP '^SEPATU' THEN 'Sepatu'
    WHEN b.nama_barang REGEXP 'BAJU' THEN 'Baju'
    WHEN b.nama_barang REGEXP 'CELANA' THEN 'Celana'
    WHEN b.nama_barang REGEXP 'ROK' THEN 'Rok'
    WHEN b.nama_barang REGEXP '^GAMIS' THEN 'Gamis'
    WHEN b.nama_barang REGEXP '^JILBAB' THEN 'Jilbab'
    WHEN b.nama_barang REGEXP '^PECI' THEN 'Peci'
    ELSE NULL
  END AS kategori

FROM barangs AS b
WHERE b.deleted_at IS NULL
ORDER BY b.nama_barang;";

  private function calculateGenderTotals(CustomerOrder $co): array
  {
    $parents = $co->items->whereNull('parent_id')->values();
    $childrenByParent = $co->items->whereNotNull('parent_id')->groupBy('parent_id');
    $totals = [
      'pria' => 0,
      'wanita' => 0,
    ];

    foreach ($parents as $item) {
      $gender = strtolower(trim((string) optional($item->barang)->gender));
      if (!array_key_exists($gender, $totals)) {
        continue;
      }

      $children = $childrenByParent->get($item->id, collect());
      $qty = $children->isNotEmpty()
        ? (int) $children->sum('qty')
        : (int) $item->qty;
      $totals[$gender] += $qty;
    }

    $totals['total'] = $totals['pria'] + $totals['wanita'];

    return $totals;
  }
}