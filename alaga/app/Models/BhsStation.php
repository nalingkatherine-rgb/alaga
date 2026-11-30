<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class BhsStation extends Model
{
    public const TYPE_BHS = 'bhs';
    public const TYPE_RHU = 'rhu';

    protected $fillable = ['name', 'facility_type', 'barangay', 'municipality', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];
    public function users() { return $this->hasMany(User::class); }
    public function batches() { return $this->hasMany(Batch::class); }
    public function assets() { return $this->hasMany(Asset::class); }
    public function facilityLabel(): string { return $this->facility_type === self::TYPE_RHU ? 'RHU' : 'BHS'; }
}
