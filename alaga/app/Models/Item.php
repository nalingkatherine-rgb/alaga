<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $fillable = ['item_code', 'category_id', 'name', 'brand', 'unit', 'low_stock_threshold', 'is_active'];
    protected $casts = ['is_active' => 'boolean', 'low_stock_threshold' => 'integer'];
    public function category() { return $this->belongsTo(Category::class); }
    public function batches() { return $this->hasMany(Batch::class); }
    public function transactions() { return $this->hasMany(StockTransaction::class); }
    public function label(): string { return $this->name . ($this->brand ? ' (' . $this->brand . ')' : ''); }

    public static function nextCode(): string
    {
        $n = (int) static::max('id') + 1;
        do { $code = 'ITM-' . str_pad((string) $n++, 4, '0', STR_PAD_LEFT); } while (static::where('item_code', $code)->exists());
        return $code;
    }
}
