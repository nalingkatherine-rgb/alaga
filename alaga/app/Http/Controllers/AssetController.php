<?php
namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetMovement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $sid = $this->stationId($request);
        $stationIds = $this->stationIds($request);
        $q = trim((string) $request->query('q'));
        $assets = Asset::with('station')
            ->when($stationIds !== null, fn ($x) => $x->whereIn('bhs_station_id', $stationIds))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('asset_code', 'like', "%$q%")->orWhere('custodian', 'like', "%$q%")->orWhere('location', 'like', "%$q%")))
            ->when(array_key_exists($request->query('status'), Asset::STATUSES), fn ($x) => $x->where('status', $request->query('status')))
            ->orderBy('asset_code')->paginate(15)->withQueryString();
        return view('assets.index', ['assets' => $assets, 'stations' => $this->stations(), 'sid' => $sid, 'q' => $q]);
    }

    public function create() { return view('assets.form', ['asset' => new Asset(['condition' => 'good', 'status' => 'active']), 'stations' => $this->stations()]); }

    public function store(Request $request)
    {
        $stationId = $this->writeStationId($request);
        $d = $this->validated($request);
        $asset = Asset::create($d + ['bhs_station_id' => $stationId, 'asset_code' => Asset::nextCode()]);
        AssetMovement::create([
            'asset_id' => $asset->id, 'to_location' => $asset->location, 'to_custodian' => $asset->custodian,
            'new_condition' => $asset->condition, 'moved_by' => $request->user()->id, 'moved_at' => now(), 'notes' => 'Initial registration',
        ]);
        return redirect()->route('assets.show', $asset)->with('success', 'Asset registered. Print the QR label and attach it to the equipment.');
    }

    public function show(Request $request, Asset $asset)
    {
        $this->authorizeStation($request, $asset->bhs_station_id);
        return view('assets.show', ['asset' => $asset->load(['station', 'movements.mover'])]);
    }

    public function edit(Request $request, Asset $asset)
    {
        $this->authorizeStationWrite($request, $asset->bhs_station_id);
        return view('assets.form', ['asset' => $asset, 'stations' => $this->stations()]);
    }

    public function update(Request $request, Asset $asset)
    {
        $this->authorizeStationWrite($request, $asset->bhs_station_id);
        $d = $this->validated($request);
        $note = $request->validate(['movement_note' => 'nullable|string|max:500'])['movement_note'] ?? null;
        $old = $asset->only(['location', 'custodian', 'condition']);
        $asset->update($d);
        if ($old['location'] !== $asset->location || $old['custodian'] !== $asset->custodian || $old['condition'] !== $asset->condition) {
            AssetMovement::create([
                'asset_id' => $asset->id, 'from_location' => $old['location'], 'to_location' => $asset->location,
                'from_custodian' => $old['custodian'], 'to_custodian' => $asset->custodian,
                'old_condition' => $old['condition'], 'new_condition' => $asset->condition,
                'moved_by' => $request->user()->id, 'moved_at' => now(), 'notes' => $note,
            ]);
        }
        return redirect()->route('assets.show', $asset)->with('success', 'Asset record updated.');
    }

    public function scan() { return view('assets.scan'); }

    /** Open an asset by the code read from its QR label (or typed identifier), within the user's station. */
    public function lookup(Request $request)
    {
        $code = trim((string) $request->query('code'));
        $stationIds = $this->stationIds($request);
        $asset = $code === '' ? null : Asset::where('asset_code', $code)
            ->when($stationIds !== null, fn ($q) => $q->whereIn('bhs_station_id', $stationIds))->first();
        if (! $asset) return redirect()->route('assets.scan')->withErrors(['code' => 'Asset not found' . ($code !== '' ? ' for "' . $code . '"' : '') . ' in your permitted facilities.']);
        return redirect()->route('assets.show', $asset);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255', 'description' => 'nullable|string|max:2000', 'asset_category' => 'nullable|string|max:255',
            'location' => 'required|string|max:255', 'custodian' => 'required|string|max:255',
            'condition' => ['required', Rule::in(array_keys(Asset::CONDITIONS))], 'status' => ['required', Rule::in(array_keys(Asset::STATUSES))],
        ]);
    }
}
