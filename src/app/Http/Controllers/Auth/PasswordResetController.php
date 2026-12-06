<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    private const NEUTRAL_RESET_MESSAGE = 'Si el correo corresponde a una cuenta activa, recibirás un enlace temporal para restablecer tu contraseña.';

    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(ForgotPasswordRequest $request, PasswordResetService $service): RedirectResponse
    {
        $service->requestReset((string) $request->validated('email'));

        return back()->with('status', self::NEUTRAL_RESET_MESSAGE);
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(ResetPasswordRequest $request, PasswordResetService $service): RedirectResponse
    {
        $completed = $service->resetPassword(
            email: (string) $request->validated('email'),
            token: (string) $request->validated('token'),
            newPassword: (string) $request->validated('password'),
        );

        if (! $completed) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'El enlace de recuperación no es válido, ya fue utilizado o ha expirado.',
                ]);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Tu contraseña se restableció correctamente. Ahora puedes iniciar sesión.');
    }
}
