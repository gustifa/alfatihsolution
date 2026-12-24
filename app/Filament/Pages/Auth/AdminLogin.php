<?php

namespace App\Filament\Pages\Auth;

use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login;
use Illuminate\Validation\ValidationException;

class AdminLogin extends Login
{
    protected static string $view = 'filament.pages.auth.login';

    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();

        $authGuard = Filament::auth();

        if (! $authGuard->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            $this->throwFailureValidationException();
        }

        $user = $authGuard->user();

        if (
            ($user instanceof FilamentUser && ! $user->canAccessPanel(Filament::getCurrentPanel()))
            || (isset($user->is_active) && ! (bool) $user->is_active)
        ) {
            $authGuard->logout();

            throw ValidationException::withMessages([
                'data.email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
            ]);
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }
}