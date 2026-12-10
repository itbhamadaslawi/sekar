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
            $email = $ssoUser->getEmail();
            $nama = $ssoUser->getName();
            $username = $ssoUser->getNickname();

            if (!$sub) {
                return redirect('/login')
                    ->withErrors([
                        'email' => 'Identitas akun SSO tidak valid.',
                    ]);
            }

            /*
             * Simpan atau perbarui identitas SSO.
             * Akun baru otomatis berstatus belum_sinkron.
             */
            $account = SsoAccount::firstOrNew([
                'sso_sub' => $sub,
            ]);

            $account->email = $email;
            $account->nama = $nama;
            $account->username = $username;
            $account->data_sso = $ssoUser->getRaw();

            if (!$account->exists) {
                $account->status_sinkronisasi = 'belum_sinkron';
            }

            $account->save();

            /*
             * Akun belum boleh login jika belum tersinkron.
             */
            if (
                $account->status_sinkronisasi !== 'tersinkron' ||
                empty($account->id_pegawai) ||
                empty($account->kode_absensi)
            ) {
                return redirect('/login')->withErrors([
                    'email' => 'Akun SSO Anda sudah tercatat, tetapi belum disinkronisasi oleh Superadmin SEKAR.',
                ]);
            }

            /*
             * Cari akun pengguna SEKAR berdasarkan id_pegawai.
             * Tidak membuat user baru secara otomatis.
             */
            $user = User::where(
                'id_pegawai',
                $account->id_pegawai
            )->first();

            if (!$user) {
                return redirect('/login')->withErrors([
                    'email' => 'Data pengguna SEKAR untuk akun SSO ini tidak ditemukan. Hubungi administrator.',
                ]);
            }

            /*
             * Login hanya jika seluruh data sinkronisasi lengkap.
             */
            Auth::login($user, true);

            $request->session()->regenerate();

            $account->update([
                'terakhir_login' => now(),
            ]);

            return redirect()->intended('/dashboard');

        } catch (Throwable $e) {
            Log::error('SSO Keycloak SEKAR gagal', [
                'message' => $e->getMessage(),
            ]);

            return redirect('/login')->withErrors([
                'email' => 'Login SSO gagal. Silakan coba kembali atau hubungi administrator.',
            ]);
        }
    }
}
