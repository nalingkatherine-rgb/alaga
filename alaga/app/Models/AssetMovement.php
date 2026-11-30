<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AssetMovement extends Model
{
    protected $fillable = ['asset_id', 'from_location', 'to_location', 'from_custodian', 'to_custodian', 'old_condition', 'new_condition', 'moved_by', 'moved_at', 'notes'];
    protected $casts = ['moved_at' => 'datetime'];
    public function asset() { return $this->belongsTo(Asset::class); }
    public function mover() { return $this->belongsTo(User::class, 'moved_by'); }
}
