<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware ini mengatur bahasa aplikasi.
 * Bahasa diambil dari session pengguna.
 */
class SetLocale
{
    /**
     * Tangani request dan atur locale.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if (! in_array($locale, ['id', 'en'], true)) {
            $locale = $request->user()?->locale;
        }

        if (! in_array($locale, ['id', 'en'], true)) {
            $locale = config('app.locale', 'id');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
