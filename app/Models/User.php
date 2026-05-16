<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, SoftDeletes;
    protected $fillable = [
        'name',
        'email',
        'cin',
        'password',
        'role',
        'status',
        'approved_by',
        'approved_at',
        'avatar',
        'last_login_at',
        'is_online',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_online' => 'boolean',
    ];

     public function isSuperAdmin(): bool
    {
        return $this->role === 'SUPERADMIN';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN';
    }

    public function isUser(): bool
    {
        return $this->role === 'USER';
    }

    public function isWarehouseManager(): bool
    {
        return $this->role === 'WAREHOUSE_MANAGER';
    }

    public function isInventoryManager(): bool
    {
        return $this->role === 'INVENTORY_MANAGER';
    }

    public function isReceptionManager(): bool
    {
        return $this->role === 'RECEPTION_MANAGER';
    }

    public function isStockManager(): bool
    {
        return $this->role === 'STOCK_MANAGER';
    }

    public function isAuditor(): bool
    {
        return $this->role === 'AUDITOR';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isBlocked(): bool
    {
        return $this->status === 'blocked';
    }
}