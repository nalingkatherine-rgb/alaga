<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'bhs_station_id', 'is_active', 'approval_status', 'has_completed_practice_tutorial'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'has_completed_practice_tutorial' => 'boolean'];
    }

    public function station(): BelongsTo { return $this->belongsTo(BhsStation::class, 'bhs_station_id'); }
    public function stockTransactions(): HasMany { return $this->hasMany(StockTransaction::class); }
    public function assetMovements(): HasMany { return $this->hasMany(AssetMovement::class, 'moved_by'); }
    public function isAdmin(): bool { return $this->role === 'administrator'; }
    public function isRhuSupervisor(): bool { return $this->role === 'rhu_supervisor'; }
    public function canViewAllFacilities(): bool { return $this->isAdmin() || $this->isRhuSupervisor(); }
    public function canLogin(): bool { return $this->is_active && $this->approval_status === 'approved'; }
    public function roleLabel(): string
    {
        return match ($this->role) {
            'administrator' => 'Administrator',
            'rhu_supervisor' => 'RHU Supervisor',
            default => 'BHS Personnel',
        };
    }
}
