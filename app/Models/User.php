<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_OWNER = 'owner';

    public const ROLE_KARYAWAN = 'karyawan';

    protected $fillable = ['name', 'username', 'password', 'role', 'status', 'foto', 'tanggal_masuk'];

    protected $hidden = ['password', 'remember_token'];

    protected $appends = ['foto_url'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'tanggal_masuk' => 'date:Y-m-d',
        ];
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? url('media/'.$this->foto) : null;
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function gaji(): HasMany
    {
        return $this->hasMany(Gaji::class);
    }
}
