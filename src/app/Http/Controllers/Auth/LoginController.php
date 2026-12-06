<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthService $authService): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $result = $authService->attemptLogin(
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
            remember: (bool) $request->boolean('remember'),
        );

        if ($result === AuthService::RESULT_INACTIVE) {
            $request->hitRateLimiter();

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Tu cuenta se encuentra desactivada. Contacta con la PMO.',
                ]);
        }

        if ($result !== AuthService::RESULT_SUCCEEDED) {
            $request->hitRateLimiter();

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Las credenciales ingresadas no son válidas.',
                ]);
        }

        $request->clearRateLimiter();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, AuthService $authService): RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            $authService->logout($user);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Has cerrado sesión correctamente.');
    }
}
