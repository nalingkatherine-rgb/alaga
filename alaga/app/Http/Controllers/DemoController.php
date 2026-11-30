<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DemoController extends Controller
{
    public function index() { return view('demo'); }

    public function complete(Request $request)
    {
        $request->user()->update(['has_completed_practice_tutorial' => true]);
        return back()->with('success', 'Practice marked as completed.');
    }
}
