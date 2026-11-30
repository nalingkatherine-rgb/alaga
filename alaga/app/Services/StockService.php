<?php
namespace App\Services;

use App\Models\Batch;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /** Record a stock receipt: creates a batch and a receipt transaction. */
    public function receive(User $user, int $stationId, Item $item, array $d): Batch
    {
        return DB::transaction(function () use ($user, $stationId, $item, $d) {
            $batch = Batch::create([
                'item_id' => $item->id,
                'bhs_station_id' => $stationId,
                'batch_number' => $d['batch_number'],
                'expiry_date' => $d['expiry_date'] ?? null,
                'date_received' => $d['transaction_date'],
                'source' => $d['source'],
                'quantity_received' => $d['quantity'],
                'quantity_remaining' => $d['quantity'],
            ]);
            StockTransaction::create([
                'item_id' => $item->id, 'batch_id' => $batch->id, 'bhs_station_id' => $stationId,
                'user_id' => $user->id, 'transaction_type' => 'receipt', 'quantity' => $d['quantity'],
                'transaction_date' => $d['transaction_date'], 'source' => $d['source'], 'notes' => $d['notes'] ?? null,
            ]);
            return $batch;
        });
    }

    /**
     * Record a stock issue using FEFO: earliest-expiry batch first, expired batches skipped.
     * One issue record is saved for each batch used. No patient data is stored.
     */
    public function issue(User $user, int $stationId, Item $item, int $qty, string $date, ?string $notes): void
    {
        DB::transaction(function () use ($user, $stationId, $item, $qty, $date, $notes) {
            $batches = Batch::where('item_id', $item->id)
                ->where('bhs_station_id', $stationId)
                ->where('quantity_remaining', '>', 0)
                ->where(function ($q) { $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()->toDateString()); })
                ->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date')->orderBy('date_received')->orderBy('id')
                ->lockForUpdate()->get();

            $available = (int) $batches->sum('quantity_remaining');
            if ($qty > $available) {
                throw ValidationException::withMessages([
                    'quantity' => "Issue refused: only {$available} {$item->unit}(s) of non-expired stock are available.",
                ]);
            }
            $left = $qty;
            foreach ($batches as $b) {
                if ($left <= 0) break;
                $take = min($left, $b->quantity_remaining);
                $b->decrement('quantity_remaining', $take);
                StockTransaction::create([
                    'item_id' => $item->id, 'batch_id' => $b->id, 'bhs_station_id' => $stationId,
                    'user_id' => $user->id, 'transaction_type' => 'issue', 'quantity' => $take,
                    'transaction_date' => $date, 'notes' => $notes,
                ]);
                $left -= $take;
            }
        });
    }

    /** Remove expired or damaged stock from one batch as a stock adjustment with a reason. */
    public function adjust(User $user, int $stationId, Batch $batch, int $qty, string $date, string $reason, ?string $approver): void
    {
        DB::transaction(function () use ($user, $stationId, $batch, $qty, $date, $reason, $approver) {
            $b = Batch::whereKey($batch->id)->lockForUpdate()->first();
            if ($b->bhs_station_id !== $stationId) abort(403);
            if ($qty > $b->quantity_remaining) {
                throw ValidationException::withMessages([
                    'quantity' => "Adjustment refused: the batch has only {$b->quantity_remaining} remaining.",
                ]);
            }
            $b->decrement('quantity_remaining', $qty);
            StockTransaction::create([
                'item_id' => $b->item_id, 'batch_id' => $b->id, 'bhs_station_id' => $stationId,
                'user_id' => $user->id, 'transaction_type' => 'adjustment', 'quantity' => $qty,
                'transaction_date' => $date, 'approved_by' => $approver, 'notes' => $reason,
            ]);
        });
    }
}
