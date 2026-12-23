<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $redirectTo = (string) $request->query('redirect', url()->previous() ?: '/berita');

        // Cegah open redirect: hanya izinkan path relatif internal
        if (str_starts_with($redirectTo, url('/'))) {
            $redirectTo = parse_url($redirectTo, PHP_URL_PATH) ?: '/berita';
        }
        if (! str_starts_with($redirectTo, '/')) {
            $redirectTo = '/berita';
        }

        $request->session()->put('url.intended', $redirectTo);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect('/berita')->with('error', 'Gagal login menggunakan Google. Silakan coba lagi.');
        }

        $email = $googleUser->getEmail();
        if (! $email) {
            return redirect('/berita')->with('error', 'Akun Google tidak memiliki email yang valid.');
        }

        $user = User::query()
            ->where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        if (! $user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'password' => Str::random(32),
                'email_verified_at' => now(),
            ]);
        } else {
            $user->update([
                'google_id' => $user->google_id ?: $googleUser->getId(),
                'avatar' => $googleUser->getAvatar() ?: $user->avatar,
            ]);
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $intended = $request->session()->pull('url.intended', '/berita');

        return redirect()->to(str_starts_with($intended, '/') ? $intended : '/berita');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back();
    }
}