<?php

namespace App\Http\Controllers;

use App\Models\SsoAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SsoAccountController extends Controller
{
    /**
     * Menampilkan daftar akun SSO.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:semua,belum_sinkron,tersinkron',
        ]);

        $query = SsoAccount::with('pegawai')
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('id_pegawai', 'like', "%{$search}%")
                    ->orWhere('kode_absensi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'semua') {
            $query->where(
                'status_sinkronisasi',
                $request->status
            );
        }

        return Inertia::render(
            'Pengaturan/SinkronisasiAkun/Index',
            [
                'accounts' => $query->paginate(15)->withQueryString(),

                'filters' => [
                    'search' => $request->search,
                    'status' => $request->status ?? 'semua',
                ],

                'statistik' => [
                    'total' => SsoAccount::count(),

                    'belum_sinkron' => SsoAccount::belumSinkron()
                        ->count(),

                    'tersinkron' => SsoAccount::tersinkron()
                        ->count(),
                ],
            ]
        );
    }

    /**
     * Menghubungkan akun SSO dengan data pegawai.
     */
    public function sinkronisasi(
        Request $request,
        SsoAccount $ssoAccount
    ) {
        $validated = $request->validate([
            'id_pegawai' => [
                'required',
                'string',
                'max:50',
                'exists:pegawai,id_pegawai',
            ],

            'kode_absensi' => [
                'required',
                'string',
                'max:100',
            ],
        ], [
            'id_pegawai.required' => 'Pegawai wajib dipilih.',
            'id_pegawai.exists' => 'Data pegawai tidak ditemukan.',
            'kode_absensi.required' => 'Kode absensi wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $ssoAccount) {

            // Pastikan pegawai belum terhubung ke akun SSO lain.
            $sudahTerhubung = SsoAccount::where(
                'id_pegawai',
                $validated['id_pegawai']
            )
                ->where(
                    'id_sso_account',
                    '!=',
                    $ssoAccount->id_sso_account
                )
                ->exists();

            if ($sudahTerhubung) {
                throw ValidationException::withMessages([
                    'id_pegawai' => 'Pegawai ini sudah terhubung dengan akun SSO lain.',
                ]);
            }

            $ssoAccount->update([
                'id_pegawai' => $validated['id_pegawai'],
                'kode_absensi' => $validated['kode_absensi'],
                'status_sinkronisasi' => 'tersinkron',
                'tanggal_sinkronisasi' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Akun SSO berhasil disinkronisasi.'
        );
    }

    /**
     * Membatalkan sinkronisasi akun.
     */
    public function batalkan(SsoAccount $ssoAccount)
    {
        $ssoAccount->update([
            'id_pegawai' => null,
            'kode_absensi' => null,
            'status_sinkronisasi' => 'belum_sinkron',
            'tanggal_sinkronisasi' => null,
        ]);

        return back()->with(
            'success',
            'Sinkronisasi akun berhasil dibatalkan.'
        );
    }
}
