<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): Response
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');

        if (blank($clientId) || blank($clientSecret)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Login Google belum dikonfigurasi. Tambahkan GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file backend/.env.',
                ], 503);
            }

            return redirect()->away($this->frontendUrl('/login?error=google_not_configured'));
        }

        return Socialite::driver('google')->stateless()->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (Throwable) {
            return redirect()->away($this->frontendUrl('/login?error=google_failed'));
        }

        $email = $googleUser->getEmail();
        $googleId = $googleUser->getId();

        if (! $email) {
            return redirect()->away($this->frontendUrl('/login?error=google_failed'));
        }

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if (! $user->is_active) {
                return redirect()->away($this->frontendUrl('/login?error=account_inactive'));
            }

            $user->forceFill([
                'google_id' => $googleId,
                'avatar_url' => $googleUser->getAvatar() ?: $user->avatar_url,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'google_id' => $googleId,
                'avatar_url' => $googleUser->getAvatar(),
                'password' => Str::password(32),
                'role' => 'member',
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $token = $user->createToken('ibbien-media-google-token')->plainTextToken;

        return redirect()->away($this->frontendUrl('/auth/google/callback?token='.urlencode($token)));
    }

    private function frontendUrl(string $path): string
    {
        $base = rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/');

        return $base.$path;
    }
}
