<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale');
        if (empty($locale)) {
            $locale = Session::get('locale');
        }
        if (empty($locale)) {
            $locale = config('app.locale');
        }
        $supportedLocales = ['es', 'en', 'ar', 'fr', 'pt', 'zh'];
        if (!in_array($locale, $supportedLocales)) {
            $locale = config('app.locale');
        }
        if ($locale && Session::get('locale') !== $locale) {
            Session::put('locale', $locale);
        }
        App::setLocale($locale);
        
        $localeMap = [
            'es' => 'es_ES.UTF-8',
            'en' => 'en_US.UTF-8',
            'ar' => 'ar_SA.UTF-8',
            'fr' => 'fr_FR.UTF-8',
            'pt' => 'pt_BR.UTF-8',
            'zh' => 'zh_CN.UTF-8',
        ];
        
        setlocale(LC_TIME, $localeMap[$locale] ?? 'en_US.UTF-8');
        
        return $next($request);
    }
}

