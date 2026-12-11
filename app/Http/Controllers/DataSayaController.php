<?php

namespace App\Http\Controllers;

use App\Models\SsoAccount;
use Inertia\Inertia;

class DataSayaController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $ssoAccount = SsoAccount::query()
            ->with('pegawai')
            ->where('email', $user->email)
            ->where('status_sinkronisasi', 'tersinkron')
            ->first();

        if (!$ssoAccount || !$ssoAccount->pegawai) {
            abort(403, 'Akun Anda belum terhubung dengan data pegawai.');
        }

        return Inertia::render('DataSaya/Index', [
            'pegawai' => $ssoAccount->pegawai,
        ]);
    }
}
