<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    /**
     * Tentukan Redirect URI yang cocok dengan yang didaftarkan di Google Console.
     */
    protected function getRedirectUri(Request $request): string
    {
        return config('services.google.redirect') ?: 'http://localhost:8000/auth/google/callback';
    }

    /**
     * Arahkan pengguna ke halaman otorisasi Google OAuth.
     */
    public function redirect(Request $request)
    {
        $clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID');
        $redirectUri = $this->getRedirectUri($request);

        if (!$clientId) {
            return redirect('/login')->withErrors(['email' => 'Google Client ID belum dikonfigurasi.']);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_redirect_uri_used', $redirectUri);

        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'online',
            'prompt' => 'select_account',
            'state' => $state,
        ];

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    }

    /**
     * Terima respon callback dari Google setelah otorisasi.
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            $err = $request->input('error');
            Log::info('[GoogleAuth] Dibatalkan oleh pengguna: ' . $err);
            return redirect('/login')->withErrors(['email' => 'Login Google dibatalkan.']);
        }

        $code = $request->input('code');
        if (!$code) {
            return redirect('/login')->withErrors(['email' => 'Kode verifikasi Google tidak ditemukan.']);
        }

        $clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID');
        $clientSecret = config('services.google.client_secret') ?: env('GOOGLE_CLIENT_SECRET');
        $redirectUri = $request->session()->pull('google_redirect_uri_used') ?: $this->getRedirectUri($request);

        try {
            // 1. Tukar kode otorisasi dengan Access Token ke Google
            $tokenRes = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => $redirectUri,
                'grant_type' => 'authorization_code',
            ]);

            if (!$tokenRes->successful()) {
                Log::error('[GoogleAuth] Token exchange failed', ['body' => $tokenRes->body()]);
                return redirect('/login')->withErrors(['email' => 'Gagal verifikasi dengan server Google. Coba lagi.']);
            }

            $tokenData = $tokenRes->json();
            $accessToken = $tokenData['access_token'] ?? null;

            if (!$accessToken) {
                return redirect('/login')->withErrors(['email' => 'Akses token dari Google tidak valid.']);
            }

            // 2. Ambil informasi profil pengguna dari Google
            $userRes = Http::withToken($accessToken)->timeout(15)->get('https://www.googleapis.com/oauth2/v3/userinfo');

            if (!$userRes->successful()) {
                Log::error('[GoogleAuth] UserInfo fetch failed', ['body' => $userRes->body()]);
                return redirect('/login')->withErrors(['email' => 'Gagal memuat profil akun Google Anda.']);
            }

            $googleData = $userRes->json();
            $googleId = $googleData['sub'] ?? null;
            $email = strtolower(trim($googleData['email'] ?? ''));
            $name = $googleData['name'] ?? explode('@', $email)[0];
            $avatar = $googleData['picture'] ?? null;

            if (!$email) {
                return redirect('/login')->withErrors(['email' => 'Akun Google Anda tidak memiliki alamat email publik.']);
            }

            // 3. Cari pengguna yang sudah ada berdasarkan google_id atau email
            $user = User::where('google_id', $googleId)->orWhere('email', $email)->first();

            if ($user) {
                // Update data pelengkap jika belum ada
                $updates = [];
                if (!$user->google_id && $googleId) {
                    $updates['google_id'] = $googleId;
                }
                if ($avatar && !$user->avatar) {
                    $updates['avatar'] = $avatar;
                }
                if (!$user->email_verified_at) {
                    $updates['email_verified_at'] = now();
                }
                if (!empty($updates)) {
                    $user->update($updates);
                }
            } else {
                // Otomatis daftarkan akun baru (Role Reguler Pembeli)
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'google_id' => $googleId,
                    'avatar' => $avatar,
                    'role' => 'user',
                    'email_verified_at' => now(), // Email Google sudah otomatis tervalidasi
                    'password' => Hash::make(Str::random(32)),
                ]);
            }

            // 4. Login ke sistem
            Auth::login($user, true);
            $request->session()->regenerate();
            ActivityLog::catat('login_google_sukses', $user->email, 'Google ID: ' . $googleId);

            if ($user->role === 'admin') {
                return redirect('/admin')->with('ok', 'Halo Admin ' . $user->name . ' 👋');
            }
            if ($user->role === 'reseller') {
                $msg = $user->status_reseller === 'approved' ? 'Halo Reseller! Harga khusus aktif 🎉' : 'Akun reseller menunggu approval admin ⏳';
                return redirect('/')->with('ok', $msg);
            }

            return redirect('/')->with('ok', 'Selamat datang di Bubee, ' . $user->name . ' 👋');

        } catch (\Throwable $e) {
            Log::error('[GoogleAuth] Exception: ' . $e->getMessage());
            return redirect('/login')->withErrors(['email' => 'Terjadi kendala saat login dengan Google: ' . $e->getMessage()]);
        }
    }
}
