<?php
namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetMovement;
use App\Models\BhsStation;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/** Fictitious sample data only. No patient names or clinical information. */
class DemoDataSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        if (Item::exists()) return;
        $admin = User::where('role', 'administrator')->first();
        $cats = collect(['Medicines', 'Supplements', 'Supplies'])->mapWithKeys(fn ($n) => [$n => Category::firstOrCreate(['name' => $n])->id]);

        $defs = [
            ['Paracetamol 500 mg', null, 'tablet', 'Medicines', 100], ['Amoxicillin 500 mg', null, 'capsule', 'Medicines', 50],
            ['Oral rehydration salts', null, 'sachet', 'Medicines', 40], ['Cotrimoxazole 400/80 mg', null, 'tablet', 'Medicines', 50],
            ['Salbutamol 2.5 mg/2.5 mL', 'Nebule', 'vial', 'Medicines', 30], ['Ferrous sulfate + folic acid', null, 'tablet', 'Supplements', 200],
            ['Vitamin A 200,000 IU', null, 'capsule', 'Supplements', 60], ['Isopropyl alcohol 70%', '500 mL', 'bottle', 'Supplies', 10],
            ['Examination gloves', 'Medium', 'box', 'Supplies', 5], ['Povidone iodine 10%', '120 mL', 'bottle', 'Supplies', 8],
        ];
        $items = [];
        foreach ($defs as $d) {
            $items[$d[0]] = Item::create(['item_code' => Item::nextCode(), 'name' => $d[0], 'brand' => $d[1], 'unit' => $d[2], 'category_id' => $cats[$d[3]], 'low_stock_threshold' => $d[4]]);
        }

        $st = BhsStation::pluck('id', 'name');
        $d = fn (int $days) => today()->addDays($days)->toDateString();
        $ago = fn (int $days) => today()->subDays($days)->toDateString();

        // [station, item, qty, lot, expiry offset (days), received N days ago, source, issued]
        $plan = [
            ['Tanza', 'Paracetamol 500 mg', 600, 'PCM-2601', 300, 40, 'DOH', 120], ['Tanza', 'Paracetamol 500 mg', 300, 'PCM-2509', 40, 120, 'Province', 0],
            ['Tanza', 'Oral rehydration salts', 60, 'ORS-118', 200, 30, 'LGU / MHO', 48], ['Tanza', 'Amoxicillin 500 mg', 200, 'AMX-77', 160, 50, 'DOH', 60],
            ['Tanza', 'Ferrous sulfate + folic acid', 900, 'FEF-310', 420, 25, 'DOH', 150], ['Tanza', 'Isopropyl alcohol 70%', 20, 'ALC-9', 500, 70, 'LGU / MHO', 6],
            ['Tabigue', 'Paracetamol 500 mg', 400, 'PCM-2602', 260, 35, 'DOH', 90], ['Tabigue', 'Cotrimoxazole 400/80 mg', 120, 'COT-41', 75, 80, 'Province', 30],
            ['Tabigue', 'Vitamin A 200,000 IU', 200, 'VTA-02', 350, 20, 'DOH', 40], ['Tabigue', 'Examination gloves', 10, 'GLV-5', 700, 55, 'LGU / MHO', 6],
            ['Tabigue', 'Povidone iodine 10%', 12, 'PVI-3', 25, 90, 'Donation', 5],
            ['Cawit', 'Paracetamol 500 mg', 250, 'PCM-2411', -10, 200, 'Donation', 0], ['Cawit', 'Paracetamol 500 mg', 300, 'PCM-2603', 280, 30, 'DOH', 180],
            ['Cawit', 'Amoxicillin 500 mg', 120, 'AMX-80', 150, 45, 'DOH', 120], ['Cawit', 'Oral rehydration salts', 80, 'ORS-120', 240, 28, 'LGU / MHO', 20],
            ['Cawit', 'Salbutamol 2.5 mg/2.5 mL', 40, 'SAL-14', 60, 60, 'Province', 15],
            ['RHU Boac Center', 'Paracetamol 500 mg', 2000, 'PCM-2604', 330, 15, 'DOH', 200], ['RHU Boac Center', 'Amoxicillin 500 mg', 800, 'AMX-91', 210, 18, 'DOH', 100],
            ['RHU Boac Center', 'Oral rehydration salts', 300, 'ORS-130', 120, 22, 'DOH', 60], ['RHU Boac Center', 'Examination gloves', 40, 'GLV-12', 600, 40, 'LGU / MHO', 8],
        ];
        foreach ($plan as [$s, $name, $qty, $lot, $exp, $recvAgo, $src, $issued]) {
            $stock->receive($admin, $st[$s], $items[$name], [
                'quantity' => $qty, 'batch_number' => $lot, 'expiry_date' => $d($exp), 'transaction_date' => $ago($recvAgo), 'source' => $src,
            ]);
            if ($issued > 0) $stock->issue($admin, $st[$s], $items[$name], $issued, $ago(max(1, intdiv($recvAgo, 2))), null);
        }

        $assets = [
            ['Tanza', 'Aneroid sphygmomanometer', 'Medical equipment', 'Treatment room', 'BHW Tanza', 'good'], ['Tanza', 'Weighing scale', 'Medical equipment', 'Treatment room', 'BHW Tanza', 'fair'],
            ['Tanza', 'Medicine cabinet', 'Furniture', 'Storage area', 'BHW Tanza', 'good'],
            ['Tabigue', 'Stethoscope', 'Medical equipment', 'Consultation area', 'BHW Tabigue', 'good'], ['Tabigue', 'Examination table', 'Furniture', 'Consultation area', 'BHW Tabigue', 'needs_repair'],
            ['Cawit', 'Nebulizer', 'Medical equipment', 'Treatment room', 'BHW Cawit', 'good'], ['Cawit', 'Vaccine cold box', 'Cold chain', 'Storage area', 'BHW Cawit', 'good'],
            ['RHU Boac Center', 'Infrared thermometer', 'Medical equipment', 'Triage', 'RHU Midwife', 'good'], ['RHU Boac Center', 'Office computer', 'Office equipment', 'RHU office', 'RHU Nurse', 'fair'],
        ];
        foreach ($assets as [$s, $name, $cat, $loc, $cust, $cond]) {
            $a = Asset::create(['asset_code' => Asset::nextCode(), 'name' => $name, 'asset_category' => $cat, 'bhs_station_id' => $st[$s], 'location' => $loc, 'custodian' => $cust, 'condition' => $cond, 'status' => 'active']);
            AssetMovement::create(['asset_id' => $a->id, 'to_location' => $loc, 'to_custodian' => $cust, 'new_condition' => $cond, 'moved_by' => $admin->id, 'moved_at' => now()->subDays(60), 'notes' => 'Initial registration']);
        }
    }
}
