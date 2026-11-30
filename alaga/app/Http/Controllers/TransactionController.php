<?php
namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Services\StockService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $sid = $this->stationId($request);
        $stationIds = $this->stationIds($request);
        $rows = StockTransaction::with(['item', 'batch', 'user', 'station'])
            ->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))
            ->when(in_array($request->query('type'), ['receipt', 'issue', 'adjustment']), fn ($q) => $q->where('transaction_type', $request->query('type')))
            ->when($request->filled('from'), fn ($q) => $q->where('transaction_date', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('transaction_date', '<=', $request->query('to')))
            ->latest('transaction_date')->latest('id')->paginate(20)->withQueryString();
        return view('transactions.index', ['rows' => $rows, 'stations' => $this->stations(), 'sid' => $sid]);
    }

    public function create(Request $request)
    {
        return view('transactions.create', [
            'items' => Item::where('is_active', true)->orderBy('name')->get(),
            'stations' => $this->stations(),
            'type' => in_array($request->query('type'), ['receipt', 'issue', 'adjustment']) ? $request->query('type') : 'receipt',
            'item_id' => $request->query('item'),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $stationId = $this->writeStationId($request);
        $base = $request->validate([
            'transaction_type' => 'required|in:receipt,issue,adjustment',
            'item_id' => 'required|exists:items,id',
            'quantity' => 'required|integer|min:1|max:1000000',
            'transaction_date' => 'required|date|before_or_equal:today',
        ]);
        $item = Item::where('is_active', true)->findOrFail($base['item_id']);
        $user = $request->user();

        if ($base['transaction_type'] === 'receipt') {
            $d = $request->validate([
                'batch_number' => 'required|string|max:255', 'source' => 'required|string|max:255',
                'expiry_date' => 'nullable|date|after_or_equal:transaction_date', 'notes' => 'nullable|string|max:1000',
            ], ['expiry_date.after_or_equal' => 'The expiry date cannot be earlier than the transaction date.']);
            $stock->receive($user, $stationId, $item, $base + $d);
            $msg = 'Stock receipt saved. Quantity on hand updated.';
        } elseif ($base['transaction_type'] === 'issue') {
            $d = $request->validate(['notes' => 'nullable|string|max:1000']);
            $stock->issue($user, $stationId, $item, (int) $base['quantity'], $base['transaction_date'], $d['notes'] ?? null);
            $msg = 'Stock issue saved. Earliest-expiry batches were used first.';
        } else {
            $d = $request->validate([
                'batch_id' => 'required|exists:batches,id', 'reason' => 'required|string|max:500', 'approved_by' => 'required|string|max:255',
            ]);
            $batch = Batch::where('item_id', $item->id)->where('bhs_station_id', $stationId)->findOrFail($d['batch_id']);
            $stock->adjust($user, $stationId, $batch, (int) $base['quantity'], $base['transaction_date'], $d['reason'], $d['approved_by']);
            $msg = 'Stock adjustment saved. Quantity on hand updated.';
        }
        return redirect()->route('transactions.index')->with('success', $msg);
    }

    /** JSON: batches with stock for an item at a station (used by the adjustment form). */
    public function batches(Request $request)
    {
        $request->validate(['item_id' => 'required|integer']);
        $sid = $request->user()->isAdmin() ? (int) $request->query('station') : (int) $request->user()->bhs_station_id;
        return Batch::where('item_id', $request->query('item_id'))->where('bhs_station_id', $sid)->where('quantity_remaining', '>', 0)
            ->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date')->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'label' => ($b->batch_number ?: 'No batch no.') . ' — ' . $b->quantity_remaining . ' left — exp. ' . ($b->expiry_date?->format('M d, Y') ?? 'none'),
            ]);
    }
}
