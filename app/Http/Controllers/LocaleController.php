<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Controller ini mengubah bahasa aplikasi.
 * Pilihan bahasa disimpan di session.
 */
class LocaleController extends Controller
{
    /**
     * Simpan pilihan bahasa pengguna.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:id,en'],
        ]);

        $request->session()->put('locale', $validated['locale']);

        if ($request->user()) {
            $request->user()->update(['locale' => $validated['locale']]);
        }

        app()->setLocale($validated['locale']);

        return back();
    }
}
