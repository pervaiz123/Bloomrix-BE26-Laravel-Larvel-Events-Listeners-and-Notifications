<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }
    public function employee(): HasOne { return $this->hasOne(Employee::class); }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isEmployee(): bool { return $this->role === 'employee'; }

    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            // Revoke every API token when the account is deleted.
            $user->tokens()->delete();

            // Route account deletion through the Employee model so its document
            // cleanup hook removes stored files before database cascades run.
            $user->employee?->delete();
        });
    }
}
