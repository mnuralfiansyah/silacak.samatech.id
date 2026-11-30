<?php

namespace App\Traits;

use App\Support\ProyekAktif;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data milik satu proyek. Query otomatis disaring ke proyek aktif dan data baru
 * otomatis diberi proyek_id. Superadmin di mode Semua Proyek melihat semua data.
 *
 * Penyaringan ini berjalan di atas pembatasan penyedia (BelongsToPenyedia):
 * proyek dulu, lalu penyedia.
 */
trait BelongsToProyek
{
    public static function bootBelongsToProyek(): void
    {
        static::addGlobalScope('proyek', function (Builder $builder) {
            $id = ProyekAktif::id();

            if ($id && ProyekAktif::perluSaring()) {
                $builder->where($builder->getModel()->getTable() . '.proyek_id', $id);
            }
        });

        static::creating(function ($model) {
            if (empty($model->proyek_id) && ($id = ProyekAktif::idUntukDataBaru())) {
                $model->proyek_id = $id;
            }
        });
    }

    public function proyek()
    {
        return $this->belongsTo(\App\Models\Proyek::class, 'proyek_id');
    }
}
