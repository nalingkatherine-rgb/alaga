<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    public const CONDITIONS = ['good' => 'Good', 'fair' => 'Fair', 'needs_repair' => 'Needs repair', 'unserviceable' => 'Unserviceable'];
    public const STATUSES = ['active' => 'Active', 'under_repair' => 'Under repair', 'retired' => 'Retired'];

    protected $fillable = ['asset_code', 'name', 'description', 'asset_category', 'bhs_station_id', 'location', 'custodian', 'condition', 'status'];
    public function station() { return $this->belongsTo(BhsStation::class, 'bhs_station_id'); }
    public function movements() { return $this->hasMany(AssetMovement::class)->latest('moved_at')->latest('id'); }

    public static function nextCode(): string
    {
        $n = (int) static::max('id') + 1;
        do { $code = 'AST-' . str_pad((string) $n++, 4, '0', STR_PAD_LEFT); } while (static::where('asset_code', $code)->exists());
        return $code;
    }
}
