<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate(['locale' => 'required|in:en,fil']);
        $request->session()->put('locale', $data['locale']);

        $referer = $request->headers->get('referer');
        if ($referer && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            return redirect()->to($referer);
        }

        return redirect()->route($request->user() ? 'dashboard' : 'login');
    }
}
