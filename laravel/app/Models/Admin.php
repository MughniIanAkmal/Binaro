<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'admin';

    protected $primaryKey = 'id_admin';

    protected $hidden = ['password'];

    protected $guarded = ['id_admin'];

    public function getNamaAdminAttribute()
    {
        return $this->attributes['nama_admin'] ?? $this->attributes['nama'] ?? 'Administrator';
    }

    public function getNamaAttribute()
    {
        return $this->attributes['nama_admin'] ?? $this->attributes['nama'] ?? 'Administrator';
    }
}
