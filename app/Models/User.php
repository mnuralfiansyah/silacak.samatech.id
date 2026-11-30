<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Spatie\Permission\Traits\HasRoles;


class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
     use HasRoles;
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'penyedia_id',
        'proyek_id',
        'customer_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        // Akun baru yang dibuat dari dalam satu proyek otomatis menjadi milik proyek itu.
        static::creating(function (self $user) {
            // Superadmin global yang dibuat dari mode Semua Proyek tetap tanpa proyek.
            if (empty($user->proyek_id) && ($id = \App\Support\ProyekAktif::id())) {
                $user->proyek_id = $id;
            }
        });
    }

    /**
     * Akun di proyek aktif. Superadmin di mode Semua Proyek melihat semua akun.
     */
    public function scopeDalamProyekAktif($query)
    {
        $id = \App\Support\ProyekAktif::id();

        return $id && \App\Support\ProyekAktif::perluSaring()
            ? $query->where($this->getTable() . '.proyek_id', $id)
            : $query;
    }

    public function proyek()
    {
        return $this->belongsTo(\App\Models\Proyek::class, 'proyek_id');
    }

    public function penyedia()
    {
        return $this->belongsTo(\App\Models\Penyedia::class, 'penyedia_id');
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }

    public function isSchoolUser(): bool
    {
        return $this->customer_id !== null || $this->hasRole('sekolah');
    }
}
