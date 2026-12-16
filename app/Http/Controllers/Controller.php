<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Controller dasar aplikasi.
 * Menyediakan helper otorisasi.
 */
abstract class Controller
{
    use AuthorizesRequests;
}
