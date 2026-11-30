<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    protected $fillable = ['name', 'guard_name', 'task_id'];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
