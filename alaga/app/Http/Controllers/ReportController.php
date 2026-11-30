<?php
namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Batch;
use App\Models\StockTransaction;
use App\Services\AlertService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private const TYPES = [
        'stock' => 'Stock on hand', 'low' => 'Low-stock items', 'expiry' => 'Near-expiry items',
        'equipment' => 'Equipment list', 'transactions' => 'Stock Transactions',
    ];

    public function index(Request $request, AlertService $alerts)
    {
        $type = $this->type($request);
        $stationIds = $this->stationIds($request);
        [$headers, $rows] = $this->build($type, $stationIds, $alerts);
        return view('reports.index', ['types' => self::TYPES, 'type' => $type, 'headers' => $headers, 'rows' => $rows, 'stations' => $this->stations(), 'sid' => $this->stationId($request)]);
    }

    public function export(Request $request, AlertService $alerts)
    {
        $type = $this->type($request);
        $stationIds = $this->stationIds($request);
        [$headers, $rows] = $this->build($type, $stationIds, $alerts);
        $name = 'alaga-' . $type . '-' . now()->format('Ymd-His') . '.csv';
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $r) fputcsv($out, array_map([$this, 'safe'], $r));
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralize spreadsheet formula injection in exported cells. */
    private function safe($v): string
    {
        $v = (string) $v;
        return $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'" . $v : $v;
    }

    private function type(Request $request): string
    {
        return array_key_exists($request->query('type'), self::TYPES) ? $request->query('type') : 'stock';
    }

    private function build(string $type, ?array $stationIds, AlertService $alerts): array
    {
        $fmt = fn ($d) => $d ? $d->format('Y-m-d') : '';
        switch ($type) {
            case 'low':
                return [['Facility', 'Item', 'Unit', 'Usable quantity', 'Threshold', 'Status'],
                    $alerts->lowStock($stationIds)->map(fn ($a) => [$a->station->name . ' (' . $a->station->facilityLabel() . ')', $a->item->label(), $a->item->unit, $a->quantity, $a->threshold, $a->is_stockout ? 'Stockout' : 'Low stock'])->all()];
            case 'expiry':
                return [['Facility', 'Item', 'Batch', 'Quantity', 'Expiry date', 'Days left', 'Status'],
                    $alerts->nearExpiry($stationIds)->map(fn ($b) => [$b->station->name . ' (' . $b->station->facilityLabel() . ')', $b->item->label(), $b->batch_number, $b->quantity_remaining, $fmt($b->expiry_date), $b->days_left, $b->is_expired ? 'Expired' : 'Approaching expiry'])->all()];
            case 'equipment':
                return [['Facility', 'Asset code', 'Name', 'Category', 'Location', 'Custodian', 'Condition', 'Status'],
                    Asset::with('station')->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))->orderBy('asset_code')->get()
                        ->map(fn ($a) => [$a->station->name . ' (' . $a->station->facilityLabel() . ')', $a->asset_code, $a->name, $a->asset_category, $a->location, $a->custodian, Asset::CONDITIONS[$a->condition], Asset::STATUSES[$a->status]])->all()];
            case 'transactions':
                return [['Transaction date', 'Date encoded', 'Facility', 'Type', 'Item', 'Batch', 'Quantity', 'Recorded by', 'Notes'],
                    StockTransaction::with(['item', 'batch', 'user', 'station'])->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))->latest('transaction_date')->latest('id')->limit(1000)->get()
                        ->map(fn ($t) => [$fmt($t->transaction_date), $t->created_at->format('Y-m-d H:i'), $t->station->name . ' (' . $t->station->facilityLabel() . ')', ucfirst($t->transaction_type), $t->item->label(), $t->batch?->batch_number, $t->quantity, $t->user->name, $t->notes])->all()];
            default:
                return [['Facility', 'Item', 'Category', 'Unit', 'Batch', 'Expiry date', 'Quantity on hand'],
                    Batch::with(['item.category', 'station'])->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))->where('quantity_remaining', '>', 0)
                        ->orderBy('bhs_station_id')->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date')->get()
                        ->map(fn ($b) => [$b->station->name . ' (' . $b->station->facilityLabel() . ')', $b->item->label(), $b->item->category->name ?? '', $b->item->unit, $b->batch_number, $fmt($b->expiry_date), $b->quantity_remaining])->all()];
        }
    }
}
