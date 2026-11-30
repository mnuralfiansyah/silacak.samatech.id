<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReportStokPosView extends Model
{
    protected $table = 'report_stok_pos';
    
    public $timestamps = false;

    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'stok_ready',
        'sisa_po',
        'penyedia_id',
    ];

    protected $casts = [
        'stok_ready' => 'integer',
        'sisa_po' => 'integer',
    ];

    /**
     * Generate/Update seluruh data report stok dan PO
     * 
     * @param int|null $gudangId Filter berdasarkan gudang (optional)
     * @return int Jumlah record yang di-generate
     */
    public static function generate($gudangId = null)
    {
        // Truncate table terlebih dahulu
        DB::table('report_stok_pos')->truncate();

        // Subquery untuk stok ready
        $stokReadySubquery = function($gudangId) {
            $query = 'COALESCE((
                SELECT SUM(sb.qty)
                FROM stok_barangs sb
                WHERE sb.barang_id = b.id
                    AND sb.deleted_at IS NULL';
            
            if ($gudangId) {
                $query .= ' AND sb.gudang_id = ' . (int)$gudangId;
            }
            
            $query .= '), 0)';
            
            return $query;
        };

        // Query untuk generate data
        $sql = "
            INSERT INTO report_stok_pos (kode_barang, nama_barang, stok_ready, sisa_po)
            SELECT 
                b.kode_barang,
                b.nama_barang,
                " . $stokReadySubquery($gudangId) . " as stok_ready,
                COALESCE((
                    SELECT SUM(pob.qty)
                    FROM purchase_order_barangs pob
                    INNER JOIN purchase_orders po ON pob.purchase_order_id = po.id
                    WHERE pob.barang_id = b.id
                        AND pob.deleted_at IS NULL
                        AND po.deleted_at IS NULL
                        AND po.is_verified = 1
                ), 0) - COALESCE((
                    SELECT SUM(rb.qty)
                    FROM receiving_barangs rb
                    INNER JOIN receivings r ON rb.receiving_id = r.id
                    INNER JOIN purchase_order_barangs pob ON rb.purchase_order_barang_id = pob.id
                    WHERE pob.barang_id = b.id
                        AND rb.deleted_at IS NULL
                        AND r.deleted_at IS NULL
                        AND r.is_verified = 1
                        AND pob.deleted_at IS NULL
                ), 0) as sisa_po
            FROM 
                barangs b
            WHERE 
                b.deleted_at IS NULL
            ORDER BY 
                b.kode_barang
        ";

        DB::statement($sql);

        return DB::table('report_stok_pos')->count();
    }

    /**
     * Update data untuk barang tertentu saja (lebih cepat untuk single update)
     * 
     * @param int $barangId
     * @param int|null $gudangId
     * @return bool
     */
    public static function generateForBarang($barangId, $gudangId = null)
    {
        $barang = DB::table('barangs')
            ->where('id', $barangId)
            ->whereNull('deleted_at')
            ->first();

        if (!$barang) {
            return false;
        }

        // Hitung stok ready
        $stokReadyQuery = DB::table('stok_barangs')
            ->where('barang_id', $barangId)
            ->whereNull('deleted_at');
        
        if ($gudangId) {
            $stokReadyQuery->where('gudang_id', $gudangId);
        }
        
        $stokReady = $stokReadyQuery->sum('qty') ?? 0;

        // Hitung total PO verified
        $totalPo = DB::table('purchase_order_barangs as pob')
            ->join('purchase_orders as po', 'pob.purchase_order_id', '=', 'po.id')
            ->where('pob.barang_id', $barangId)
            ->whereNull('pob.deleted_at')
            ->whereNull('po.deleted_at')
            ->where('po.is_verified', 1)
            ->sum('pob.qty') ?? 0;

        // Hitung total receiving verified
        $totalReceiving = DB::table('receiving_barangs as rb')
            ->join('receivings as r', 'rb.receiving_id', '=', 'r.id')
            ->join('purchase_order_barangs as pob', 'rb.purchase_order_barang_id', '=', 'pob.id')
            ->where('pob.barang_id', $barangId)
            ->whereNull('rb.deleted_at')
            ->whereNull('r.deleted_at')
            ->whereNull('pob.deleted_at')
            ->where('r.is_verified', 1)
            ->sum('rb.qty') ?? 0;

        $sisaPo = $totalPo - $totalReceiving;

        // Delete existing record untuk barang ini
        DB::table('report_stok_pos')
            ->where('kode_barang', $barang->kode_barang)
            ->delete();

        // Insert/Update data
        return DB::table('report_stok_pos')->insert([
            'kode_barang' => $barang->kode_barang,
            'nama_barang' => $barang->nama_barang,
            'stok_ready' => $stokReady,
            'sisa_po' => $sisaPo,
        ]);
    }

    /**
     * Update data untuk multiple barang sekaligus
     * 
     * @param array $barangIds
     * @param int|null $gudangId
     * @return int Jumlah barang yang di-update
     */
    public static function generateForBarangs(array $barangIds, $gudangId = null)
    {
        $count = 0;
        
        foreach ($barangIds as $barangId) {
            if (self::generateForBarang($barangId, $gudangId)) {
                $count++;
            }
        }
        
        return $count;
    }

    /**
     * Relasi ke barang
     */
    public function barang()
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode_barang');
    }
}