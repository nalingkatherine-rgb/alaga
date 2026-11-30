<?php
namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $sid = $this->stationId($request);
        $stationIds = $this->stationIds($request);
        $q = trim((string) $request->query('q'));
        $cat = $request->query('category');
        $showArchived = $request->user()->isAdmin() && $request->boolean('archived');

        $items = Item::with('category')
            ->when(! $showArchived, fn ($x) => $x->where('is_active', true))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('brand', 'like', "%$q%")->orWhere('item_code', 'like', "%$q%")))
            ->when(is_numeric($cat), fn ($x) => $x->where('category_id', $cat))
            ->orderBy('name')->paginate(12)->withQueryString();

        $batches = Batch::whereIn('item_id', $items->pluck('id'))
            ->when($stationIds !== null, fn ($x) => $x->whereIn('bhs_station_id', $stationIds))
            ->where('quantity_remaining', '>', 0)->with('station')
            ->orderByRaw('expiry_date IS NULL')->orderBy('expiry_date')->get()->groupBy('item_id');

        return view('inventory.index', [
            'items' => $items, 'batches' => $batches, 'categories' => Category::orderBy('name')->get(),
            'stations' => $this->stations(), 'sid' => $sid, 'q' => $q, 'cat' => $cat, 'showArchived' => $showArchived,
        ]);
    }

    public function create() { return view('inventory.form', ['item' => new Item(['low_stock_threshold' => 0]), 'categories' => Category::orderBy('name')->get()]); }

    public function store(Request $request)
    {
        $d = $this->validated($request);
        $dup = Item::whereRaw('LOWER(name) = ?', [mb_strtolower($d['name'])])
            ->where(fn ($x) => $d['brand'] ? $x->whereRaw('LOWER(brand) = ?', [mb_strtolower($d['brand'])]) : $x->whereNull('brand'))->exists();
        if ($dup) return back()->withInput()->withErrors(['name' => 'Duplicate warning: this item (same name and brand) is already registered.']);
        $d['item_code'] = Item::nextCode();
        Item::create($d);
        return redirect()->route('items.index')->with('success', 'Item saved.');
    }

    public function edit(Item $item) { return view('inventory.form', ['item' => $item, 'categories' => Category::orderBy('name')->get()]); }

    public function update(Request $request, Item $item)
    {
        $item->update($this->validated($request));
        return redirect()->route('items.index')->with('success', 'Item updated.');
    }

    /** Archive or restore: an archived item leaves new transactions but its history is kept. */
    public function destroy(Item $item)
    {
        $item->update(['is_active' => ! $item->is_active]);
        return back()->with('success', $item->is_active ? 'Item restored.' : 'Item archived. Its history is kept.');
    }

    private function validated(Request $request): array
    {
        $d = $request->validate([
            'name' => 'required|string|max:255', 'brand' => 'nullable|string|max:255',
            'unit' => 'required|string|max:60', 'category_name' => 'nullable|string|max:255',
            'category_id' => 'nullable|exists:categories,id', 'low_stock_threshold' => 'required|integer|min:0|max:1000000',
        ]);
        if (! empty($d['category_name'])) {
            $d['category_id'] = Category::firstOrCreate(['name' => trim($d['category_name'])])->id;
        }
        unset($d['category_name']);
        $d['brand'] = $d['brand'] ?: null;
        return $d;
    }
}
