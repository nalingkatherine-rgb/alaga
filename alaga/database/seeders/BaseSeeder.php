<?php
namespace Database\Seeders;

use App\Models\BhsStation;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class BaseSeeder extends Seeder
{
    public function run(): void
    {
        $stations = [
            ['name' => 'Tanza', 'facility_type' => 'bhs', 'barangay' => 'Tanza'],
            ['name' => 'Tabigue', 'facility_type' => 'bhs', 'barangay' => 'Tabigue'],
            ['name' => 'Cawit', 'facility_type' => 'bhs', 'barangay' => 'Cawit'],
            ['name' => 'RHU Boac Center', 'facility_type' => 'rhu', 'barangay' => null],
        ];
        foreach ($stations as $s) BhsStation::firstOrCreate(['name' => $s['name']], $s + ['municipality' => 'Boac']);

        SystemSetting::firstOrCreate(['setting_key' => 'expiry_alert_days'], ['setting_value' => '90']);

        // Change these passwords after the first login.
        User::firstOrCreate(['email' => 'admin@alaga.test'], [
            'name' => 'ALAGA Administrator', 'password' => 'Alaga#Admin2026', 'role' => 'administrator',
            'approval_status' => 'approved', 'is_active' => true,
        ]);
        foreach (BhsStation::whereIn('name', ['Tanza', 'Tabigue', 'Cawit'])->get() as $st) {
            User::firstOrCreate(['email' => 'bhw.' . strtolower($st->name) . '@alaga.test'], [
                'name' => 'BHW ' . $st->name, 'password' => 'Alaga#Bhw2026!', 'role' => 'bhs_personnel',
                'bhs_station_id' => $st->id, 'approval_status' => 'approved', 'is_active' => true,
            ]);
        }
    }
}
