<?php
namespace App\Http\Controllers;

use App\Models\SystemSetting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit() { return view('settings', ['days' => SystemSetting::expiryDays()]); }

    public function update(Request $request)
    {
        $d = $request->validate(['expiry_alert_days' => 'required|integer|min:1|max:365'], [
            'expiry_alert_days.*' => 'Enter a whole number of days from 1 to 365.',
        ]);
        SystemSetting::put('expiry_alert_days', $d['expiry_alert_days']);
        return back()->with('success', 'Setting saved. It is used the next time alerts are displayed.');
    }
}
