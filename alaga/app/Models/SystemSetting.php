<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['setting_key', 'setting_value'];

    public static function get(string $key, $default = null)
    {
        $row = static::where('setting_key', $key)->first();
        return $row ? $row->setting_value : $default;
    }
    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['setting_key' => $key], ['setting_value' => (string) $value]);
    }
    public static function expiryDays(): int { return (int) static::get('expiry_alert_days', 90); }
}
