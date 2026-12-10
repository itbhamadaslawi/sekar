<?php

namespace App\Http\Controllers;

use App\Models\SsoAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SsoAuthController extends Controller
{
    /**
     * Redirect ke Keycloak.
     */
    public function redirect()
    {
        return Socialite::driver('keycloak')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    /**
     * Callback dari Keycloak.
     */
    public function callback(Request $request)
    {
        try {
            $ssoUser = Socialite::driver('keycloak')->user();

            $sub = $ssoUser->getId();

            if (!$sub) {
                return redirect()->route('login')->withErrors([
                    'sso' => 'Identitas akun SSO tidak valid.',
                ]);
            }

            $account = SsoAccount::firstOrNew([
                'sso_sub' => $sub,
            ]);

            $account->email = $ssoUser->getEmail();
            $account->nama = $ssoUser->getName();
            $account->username = $ssoUser->getNickname();
            $account->data_sso = $ssoUser->getRaw();

            if (!$account->exists) {
                $account->status_sinkronisasi = 'belum_sinkron';
            }

            $account->save();

            if (
                $account->status_sinkronisasi !== 'tersinkron' ||
                empty($account->id_pegawai) ||
                empty($account->kode_absensi)
            ) {
                return redirect()->route('login')->withErrors([
                    'sso' => 'Akun SSO berhasil dikenali, tetapi belum disinkronisasi oleh Superadmin SEKAR. Silakan hubungi administrator.',
                ]);
            }

            $user = User::where('id_pegawai', $account->id_pegawai)->first();

            if (!$user) {
                return redirect()->route('login')->withErrors([
                    'sso' => 'Akun SSO sudah disinkronisasi, tetapi akun pengguna SEKAR tidak ditemukan.',
                ]);
            }

            Auth::login($user);

            $request->session()->regenerate();

            $account->update([
                'terakhir_login' => now(),
            ]);

            return redirect()->intended('/dashboard');

        } catch (Throwable $e) {
            Log::error('SSO Keycloak SEKAR gagal', [
                'message' => $e->getMessage(),
            ]);

            return redirect()->route('login')->withErrors([
                'sso' => 'Login SSO gagal. Silakan coba kembali atau hubungi administrator.',
            ]);
        }
    }
}
