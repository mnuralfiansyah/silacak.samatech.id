<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToPenyedia
{
    public static function bootBelongsToPenyedia(): void
    {
        static::addGlobalScope('penyedia_scope', function (Builder $builder) {
            // Skip in console (e.g., artisan, queue) to avoid issues
            if (app()->runningInConsole()) {
                return;
            }

            $user = Auth::user();
            if (!$user) {
                return; // no auth -> no scope
            }

            // Superadmin sees all
            if (method_exists($user, 'hasRole') && ($user->hasRole('superadmin') || $user->hasRole('Super Admin'))) {
                return;
            }

            // Only scope if user has penyedia_id
            $penyediaId = $user->penyedia_id ?? null;


            if ($user && $user->penyedia_id && optional($user->penyedia)->jenis === 'penyedia') {
                $builder->where($builder->getModel()->getTable() . '.penyedia_id', '=', $penyediaId);
            }
        });

        static::creating(function ($model) {
            $user = Auth::user();
            if (!$user) {
                return;
            }
            // Auto-fill penyedia_id for non-superadmin if empty
            $isSuperadmin = method_exists($user, 'hasRole') && ($user->hasRole('superadmin') || $user->hasRole('Super Admin'));
            if (!$isSuperadmin && empty($model->penyedia_id)) {
                $model->penyedia_id = $user->penyedia_id;
            }
        });
    }

    public function penyedia()
    {
        return $this->belongsTo(\App\Models\Penyedia::class, 'penyedia_id');
    }
}

