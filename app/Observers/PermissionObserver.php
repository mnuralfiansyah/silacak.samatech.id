<?php

namespace App\Observers;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Helpers\MenuHelper;
use Illuminate\Support\Facades\Cache;

class PermissionObserver
{
    /**
     * Handle events after all transactions are committed.
     */
    public bool $afterCommit = true;

    /**
     * Handle the Permission "created" event.
     */
    public function created(Permission $permission): void
    {
        $this->clearCache();
    }

    /**
     * Handle the Permission "updated" event.
     */
    public function updated(Permission $permission): void
    {
        $this->clearCache();
    }

    /**
     * Handle the Permission "deleted" event.
     */
    public function deleted(Permission $permission): void
    {
        $this->clearCache();
    }

    /**
     * Clear all permission-related caches
     */
    protected function clearCache(): void
    {
        MenuHelper::clearAllCache();
        
        // Clear cache for all users (if you track user IDs)
        Cache::flush(); // Be careful with this in production!
        
        // Or more specific:
        // Cache::tags(['permissions', 'roles'])->flush();
    }
}

class RoleObserver
{
    /**
     * Handle events after all transactions are committed.
     */
    public bool $afterCommit = true;

    /**
     * Handle the Role "created" event.
     */
    public function created(Role $role): void
    {
        $this->clearCache();
    }

    /**
     * Handle the Role "updated" event.
     */
    public function updated(Role $role): void
    {
        $this->clearCache();
    }

    /**
     * Handle the Role "deleted" event.
     */
    public function deleted(Role $role): void
    {
        $this->clearCache();
    }

    /**
     * Clear all permission-related caches
     */
    protected function clearCache(): void
    {
        MenuHelper::clearAllCache();
        Cache::flush();
    }
}