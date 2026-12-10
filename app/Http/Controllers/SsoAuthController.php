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
    public function redirect()
    {
        return Socialite::driver('keycloak')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $ssoUser = Socialite::driver('keycloak')->user();

            $sub = $ssoUser->getId();

            if (!$sub) {
                return redirect('/login')->withErrors([
                    'sso' => 'Identitas akun SSO tidak valid.',
                ]);
            }

            // SIMPAN IDENTITAS SSO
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

            // CEK STATUS SINKRONISASI
            if (
                $account->status_sinkronisasi !== 'tersinkron' ||
                empty($account->id_pegawai) ||
                empty($account->kode_absensi)
            ) {
                return redirect('/login')->withErrors([
                    'sso' => 'Akun SSO belum disinkronisasi oleh Superadmin SEKAR.',
                ]);
            }

            // CARI AKUN USER BERDASARKAN ID PEGAWAI
            $user = User::where(
                'id_pegawai',
                $account->id_pegawai
            )->first();

            if (!$user) {
                return redirect('/login')->withErrors([
                    'sso' => 'Akun pengguna SEKAR belum ditemukan. Silakan hubungi administrator.',
                ]);
            }

            // LOGIN
            Auth::login($user);

            $request->session()->regenerate();

            $account->update([
                'terakhir_login' => now(),
            ]);

            return redirect()->intended('/dashboard');

        } catch (Throwable $e) {
            Log::error('SSO Keycloak SEKAR gagal', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return redirect('/login')->withErrors([
                'sso' => 'Login SSO gagal. Silakan coba kembali atau hubungi administrator.',
            ]);
        }
    }
}
