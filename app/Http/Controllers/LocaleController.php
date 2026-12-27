<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\App;

class LocaleController extends Controller
{
    public function changeLocale(Request $request, $locale)
    {
        $supportedLocales = ['es', 'en', 'ar', 'fr', 'pt', 'zh'];
        
        if (!in_array($locale, $supportedLocales)) {
            return back()->withErrors(['error' => __('common.language_not_supported')]);
        }
        Session::put('locale', $locale);
        App::setLocale($locale);
        $cookie = cookie('locale', $locale, 60 * 24 * 365);
        $referer = $request->headers->get('referer');
        $backUrl = url('/');

        if (is_string($referer) && $referer !== '') {
            $parsed = parse_url($referer);
            $scheme = strtolower($parsed['scheme'] ?? '');
            $host = strtolower($parsed['host'] ?? '');

            if (in_array($scheme, ['http', 'https'], true) && $host === strtolower($request->getHost())) {
                $backUrl = $referer;
            }
        }

        $response = redirect($backUrl)
            ->withCookie($cookie)
            ->with('success', $locale === 'es' 
                ? __('common.language_changed_spanish') 
                : __('common.language_changed_english'));
        Session::save();
        
        return $response;
    }
}

