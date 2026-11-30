<?php
namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Batch;
use App\Models\BhsStation;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\SystemSetting;
use App\Services\AlertService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, AlertService $alerts)
    {
        $sid = $this->stationId($request);
        $stationIds = $this->stationIds($request);
        $days = SystemSetting::expiryDays();
        $batches = Batch::with('item.category')->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))->where('quantity_remaining', '>', 0)->get();

        // Monthly stock movement (last 6 months)
        $from = today()->startOfMonth()->subMonths(5);
        $tx = StockTransaction::when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))
            ->where('transaction_date', '>=', $from->toDateString())->get(['transaction_type', 'quantity', 'transaction_date']);
        $months = collect(range(0, 5))->map(fn ($i) => $from->copy()->addMonths($i));
        $movement = [
            'labels' => $months->map(fn ($m) => $m->format('M Y'))->all(),
            'receipts' => $months->map(fn ($m) => (int) $tx->where('transaction_type', 'receipt')->filter(fn ($t) => $t->transaction_date->format('Y-m') === $m->format('Y-m'))->sum('quantity'))->all(),
            'issues' => $months->map(fn ($m) => (int) $tx->whereIn('transaction_type', ['issue', 'adjustment'])->filter(fn ($t) => $t->transaction_date->format('Y-m') === $m->format('Y-m'))->sum('quantity'))->all(),
        ];

        $byCat = $batches->groupBy(fn ($b) => $b->item->category->name ?? 'Uncategorized')->map(fn ($g) => (int) $g->sum('quantity_remaining'))->sortDesc();

        $today = today();
        $expiry = [
            'Expired' => $batches->filter(fn ($b) => $b->expiry_date && $b->expiry_date->lt($today))->count(),
            'Within 30 days' => $batches->filter(fn ($b) => $b->expiry_date && $b->expiry_date->gte($today) && $b->expiry_date->lte($today->copy()->addDays(30)))->count(),
            'Within 31–' . $days . ' days' => $batches->filter(fn ($b) => $b->expiry_date && $b->expiry_date->gt($today->copy()->addDays(30)) && $b->expiry_date->lte($today->copy()->addDays($days)))->count(),
            'Beyond ' . $days . ' days / no expiry' => $batches->filter(fn ($b) => ! $b->expiry_date || $b->expiry_date->gt($today->copy()->addDays(max($days, 30))))->count(),
        ];

        $low = $alerts->lowStock($stationIds);
        $near = $alerts->nearExpiry($stationIds);

        $stationRows = null;
        if ($request->user()->canViewAllFacilities() && ! $sid) {
            $lowAll = $low->groupBy(fn ($a) => $a->station->id);
            $nearAll = $near->groupBy('bhs_station_id');
            $stationRows = $this->stations()->map(function ($s) use ($batches, $lowAll, $nearAll) {
                return (object) [
                    'station' => $s,
                    'stock' => (int) $batches->where('bhs_station_id', $s->id)->sum('quantity_remaining'),
                    'low' => $lowAll->get($s->id, collect())->count(),
                    'near' => $nearAll->get($s->id, collect())->count(),
                    'assets' => Asset::where('bhs_station_id', $s->id)->count(),
                ];
            });
        }

        return view('dashboard', [
            'sid' => $sid, 'stations' => $this->stations(), 'days' => $days,
            'cards' => [
                'items' => Item::where('is_active', true)->count(),
                'stock' => (int) $batches->sum('quantity_remaining'),
                'low' => $low->count(), 'near' => $near->count(),
                'assets' => Asset::when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))->count(),
                'tx' => StockTransaction::when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))->count(),
            ],
            'movement' => $movement, 'byCat' => $byCat, 'expiry' => $expiry, 'stationRows' => $stationRows,
            'recent' => StockTransaction::with(['item', 'user', 'station'])->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))->latest('id')->limit(6)->get(),
        ]);
    }
}
