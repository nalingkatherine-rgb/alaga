<?php
namespace App\Services;

use App\Models\Batch;
use App\Models\Item;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;

/** Alerts are computed from stock records and settings (no alert table, Appendix N). */
class AlertService
{
    /** Low-stock alerts: usable (non-expired) quantity at or below the item's threshold. */
    public function lowStock(?array $stationIds): Collection
    {
        $rows = Batch::with(['item', 'station'])
            ->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))
            ->whereHas('item', fn ($q) => $q->where('is_active', true))
            ->get()->groupBy(fn ($b) => $b->item_id . '|' . $b->bhs_station_id);

        $out = collect();
        foreach ($rows as $batches) {
            $first = $batches->first();
            $item = $first->item;
            $usable = (int) $batches->filter(fn ($b) => ! $b->isExpired())->sum('quantity_remaining');
            $threshold = (int) $item->low_stock_threshold;
            if ($usable <= $threshold && ($threshold > 0 || $usable === 0)) {
                $out->push((object) [
                    'item' => $item, 'station' => $first->station, 'quantity' => $usable,
                    'threshold' => $threshold, 'is_stockout' => $usable === 0,
                ]);
            }
        }
        return $out->sortBy([['is_stockout', 'desc'], ['quantity', 'asc']])->values();
    }

    /** Approaching-expiry alerts: batches with stock expiring within the configured days, or already expired. */
    public function nearExpiry(?array $stationIds): Collection
    {
        $days = SystemSetting::expiryDays();
        $limit = today()->addDays($days)->toDateString();
        return Batch::with(['item', 'station'])
            ->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))
            ->where('quantity_remaining', '>', 0)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', $limit)
            ->whereHas('item', fn ($q) => $q->where('is_active', true))
            ->orderBy('expiry_date')->get()
            ->map(function (Batch $b) {
                $b->days_left = (int) today()->diffInDays($b->expiry_date, false);
                $b->is_expired = $b->days_left < 0;
                return $b;
            });
    }
}
