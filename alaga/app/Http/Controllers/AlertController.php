<?php
namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AlertService;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request, AlertService $alerts)
    {
        $sid = $this->stationId($request);
        $stationIds = $this->stationIds($request);
        return view('alerts.index', [
            'low' => $alerts->lowStock($stationIds), 'near' => $alerts->nearExpiry($stationIds),
            'days' => SystemSetting::expiryDays(), 'stations' => $this->stations(), 'sid' => $sid,
        ]);
    }
}
