<?php
namespace App\Http\Controllers;

use App\Models\BhsStation;
use App\Models\AssetMovement;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('station')->withCount(['stockTransactions', 'assetMovements'])
            ->orderByRaw("approval_status = 'pending' DESC")->orderBy('name')->get();
        $bhsStations = BhsStation::where('facility_type', BhsStation::TYPE_BHS)
            ->where('is_active', true)->orderBy('name')->get();
        return view('users.index', ['users' => $users, 'bhsStations' => $bhsStations]);
    }

    public function create() { return view('users.form', ['user' => new User(['role' => 'bhs_personnel']), 'stations' => $this->stations()]); }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules() + [
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', Password::min(12)],
        ]);
        User::create($this->clean($d) + ['approval_status' => 'approved', 'is_active' => true]);
        return redirect()->route('users.index')->with('success', 'Account created.');
    }

    public function edit(User $user) { return view('users.form', ['user' => $user, 'stations' => $this->stations()]); }

    public function update(Request $request, User $user)
    {
        $d = $request->validate($this->rules() + [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::min(12)],
        ]);
        if ($user->id === $request->user()->id && $d['role'] !== 'administrator') {
            return back()->withInput()->withErrors(['role' => 'You cannot remove your own administrator role.']);
        }
        $d = $this->clean($d);
        if (empty($d['password'])) unset($d['password']);
        $user->update($d);
        return redirect()->route('users.index')->with('success', 'Account updated.');
    }

    /** Approve a pending registration and assign its role and BHS. */
    public function approve(Request $request, User $user)
    {
        abort_unless($user->approval_status === 'pending', 404);
        $d = $request->validate(['bhs_station_id' => ['required', Rule::exists('bhs_stations', 'id')
            ->where('facility_type', BhsStation::TYPE_BHS)->where('is_active', true)]]);
        $user->update(['role' => 'bhs_personnel', 'bhs_station_id' => $d['bhs_station_id'], 'approval_status' => 'approved', 'is_active' => true]);
        return back()->with('success', "{$user->name} was approved.");
    }

    public function reject(User $user)
    {
        abort_unless($user->approval_status === 'pending', 404);
        $user->update(['approval_status' => 'rejected', 'is_active' => false]);
        return back()->with('success', "{$user->name}'s registration was rejected.");
    }

    public function toggle(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) return back()->withErrors(['toggle' => 'You cannot deactivate your own account.']);
        $user->update(['is_active' => ! $user->is_active, 'approval_status' => $user->is_active ? $user->approval_status : 'approved']);
        return back()->with('success', $user->is_active ? 'Account activated.' : 'Account deactivated. It can no longer log in.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['delete' => __('You cannot delete your own account.')]);
        }

        if (StockTransaction::where('user_id', $user->id)->exists()
            || AssetMovement::where('moved_by', $user->id)->exists()) {
            return back()->withErrors([
                'delete' => __('This account has activity records. Deactivate it instead to preserve the audit history.'),
            ]);
        }

        $user->delete();
        return redirect()->route('users.index')->with('success', __('Account deleted.'));
    }

    private function rules(): array
    {
        $role = request('role');
        $facilityType = match ($role) {
            'bhs_personnel' => BhsStation::TYPE_BHS,
            'rhu_supervisor' => BhsStation::TYPE_RHU,
            default => null,
        };
        $facilityExists = Rule::exists('bhs_stations', 'id')->where('is_active', true);
        if ($facilityType !== null) $facilityExists->where('facility_type', $facilityType);

        return [
            'name' => 'required|string|max:255',
            'role' => ['required', Rule::in(['administrator', 'bhs_personnel', 'rhu_supervisor'])],
            'bhs_station_id' => ['nullable', $facilityExists, Rule::requiredIf(fn () => request('role') !== 'administrator')],
        ];
    }

    private function clean(array $d): array
    {
        if ($d['role'] === 'administrator') $d['bhs_station_id'] = null;
        return $d;
    }
}
