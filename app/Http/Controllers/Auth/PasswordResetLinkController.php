<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Controller ini menangani permintaan tautan reset password.
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Tampilkan form lupa password.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'postUrl' => route('password.email'),
            'loginUrl' => route('login'),
        ]);
    }

    /**
     * Kirim tautan reset password.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => __($status),
            ]);
        }

        return back()->with('success', __($status));
    }
}
