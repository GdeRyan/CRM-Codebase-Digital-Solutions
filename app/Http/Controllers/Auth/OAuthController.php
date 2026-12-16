<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class OAuthController extends Controller
{
    /**
     * Tangani redirect OAuth (Google / GitHub).
     * Belum dikonfigurasi melalui env variabel, menampilkan halaman pengembangan.
     */
    public function handle(): Response
    {
        return Inertia::render('Auth/UnderDevelopment');
    }
}
