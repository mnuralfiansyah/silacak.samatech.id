<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    /**
     * Handle the Model "creating" event.
     */
    public function creating(Model $model): void
    {
        if (Auth::check()) {
            $model->created_by = Auth::id();
            $model->last_updated_by = Auth::id();
        }
    }

    /**
     * Handle the Model "updating" event.
     */
    public function updating(Model $model): void
    {
        if (Auth::check()) {
            $model->last_updated_by = Auth::id();
        }
    }

    /**
     * Handle the Model "deleting" event.
     */
    public function deleting(Model $model): void
    {
        if (Auth::check() && in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses($model))) {
            // Hanya set deleted_by jika model menggunakan SoftDeletes
            $model->deleted_by = Auth::id();
            $model->saveQuietly(); // Save tanpa trigger observer lagi
        }
    }

    /**
     * Handle the Model "restoring" event.
     */
    public function restoring(Model $model): void
    {
        // Reset deleted_by saat restore
        $model->deleted_by = null;
        
        if (Auth::check()) {
            $model->last_updated_by = Auth::id();
        }
    }
}