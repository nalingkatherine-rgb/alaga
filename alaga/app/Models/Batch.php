<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $fillable = ['item_id', 'bhs_station_id', 'batch_number', 'expiry_date', 'date_received', 'source', 'quantity_received', 'quantity_remaining'];
    protected $casts = ['expiry_date' => 'date', 'date_received' => 'date'];
    public function item() { return $this->belongsTo(Item::class); }
    public function station() { return $this->belongsTo(BhsStation::class, 'bhs_station_id'); }
    public function isExpired(): bool { return $this->expiry_date && $this->expiry_date->lt(today()); }
}
