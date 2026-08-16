<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'status', 'is_active', 'avatar_gender'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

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
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPengelola(): bool
    {
        return $this->role === 'pengelola';
    }

    public function isPengguna(): bool
    {
        return $this->role === 'pengguna';
    }

    public function isVerifikator(): bool
    {
        return $this->role === 'verifikator';
    }

    public function canManageItems(): bool
    {
        return $this->isAdmin();
    }

    public function canReceiveStock(): bool
    {
        return $this->isAdmin() || $this->isPengelola();
    }

    public function canUseStock(): bool
    {
        return $this->isAdmin() || $this->isPengguna();
    }

    public function canVerifyStockActivity(): bool
    {
        return $this->isAdmin() || $this->isVerifikator();
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved' && $this->is_active;
    }
}
