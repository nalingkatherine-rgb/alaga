<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    protected $fillable = ['item_id', 'batch_id', 'bhs_station_id', 'user_id', 'transaction_type', 'quantity', 'transaction_date', 'source', 'approved_by', 'notes'];
    protected $casts = ['transaction_date' => 'date'];
    public function item() { return $this->belongsTo(Item::class); }
    public function batch() { return $this->belongsTo(Batch::class); }
    public function station() { return $this->belongsTo(BhsStation::class, 'bhs_station_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
