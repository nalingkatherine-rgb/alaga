<?php
namespace App\Http\Controllers;

use App\Models\BhsStation;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Facility the current user may see: their own, a selected one, or all permitted facilities. */
    protected function stationId(Request $request): ?int
    {
        $user = $request->user();
        if (! $user->canViewAllFacilities()) return (int) $user->bhs_station_id;
        if (! $request->filled('station')) return null;
        $ids = $this->stationIds($request);
        return $ids === null ? null : $ids[0];
    }

    protected function stations()
    {
        $user = request()->user();
        $stations = BhsStation::where('is_active', true);
        if ($user->isRhuSupervisor()) {
            $stations->where(fn ($q) => $q->where('facility_type', BhsStation::TYPE_BHS)
                ->orWhere('id', $user->bhs_station_id));
        } elseif (! $user->isAdmin()) {
            $stations->whereKey($user->bhs_station_id);
        }
        return $stations->orderBy('name')->get();
    }

    /** Permitted facility IDs for list queries; null means all facilities for administrators. */
    protected function stationIds(Request $request): ?array
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            if (! $request->filled('station')) return null;
            $id = (int) $request->validate(['station' => 'required|integer|exists:bhs_stations,id'])['station'];
            abort_unless(BhsStation::whereKey($id)->where('is_active', true)->exists(), 404);
            return [$id];
        }

        if ($user->isRhuSupervisor()) {
            $allowed = array_map('intval', $this->stations()->modelKeys());
            if (! $request->filled('station')) return $allowed;
            $id = (int) $request->validate(['station' => 'required|integer|exists:bhs_stations,id'])['station'];
            abort_unless(in_array($id, $allowed, true), 403);
            return [$id];
        }

        return [(int) $user->bhs_station_id];
    }

    /** Facility for a write action: non-administrators always use their assigned facility. */
    protected function writeStationId(Request $request): int
    {
        $user = $request->user();
        if (! $user->isAdmin()) {
            abort_unless($user->bhs_station_id, 403, 'Your account is not assigned to a facility.');
            if ($user->isRhuSupervisor()) {
                abort_unless(
                    $user->station?->facility_type === BhsStation::TYPE_RHU && $user->station?->is_active,
                    403,
                    'RHU supervisors must be assigned to an active RHU.'
                );
            }
            return (int) $user->bhs_station_id;
        }
        return (int) $request->validate(['bhs_station_id' => 'required|exists:bhs_stations,id'])['bhs_station_id'];
    }

    protected function authorizeStation(Request $request, int $stationId): void
    {
        $u = $request->user();
        $allowed = $u->isAdmin() || (int) $u->bhs_station_id === $stationId;
        if ($u->isRhuSupervisor()) {
            $allowed = BhsStation::whereKey($stationId)->where('is_active', true)->where(function ($q) use ($u) {
                $q->where('facility_type', BhsStation::TYPE_BHS)->orWhereKey($u->bhs_station_id);
            })->exists();
        }
        abort_unless($allowed, 404);
    }

    protected function authorizeStationWrite(Request $request, int $stationId): void
    {
        $u = $request->user();
        if ($u->isAdmin()) return;

        $allowed = (int) $u->bhs_station_id === $stationId;
        if ($u->isRhuSupervisor()) {
            $allowed = $allowed && BhsStation::whereKey($stationId)
                ->where('facility_type', BhsStation::TYPE_RHU)
                ->where('is_active', true)
                ->exists();
        }
        abort_unless($allowed, 404);
    }
}
