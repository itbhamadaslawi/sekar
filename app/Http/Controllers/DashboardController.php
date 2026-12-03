<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        /*
        |--------------------------------------------------------------------------
        | RINGKASAN KEPEGAWAIAN
        |--------------------------------------------------------------------------
        */

        $totalPegawai = 0;
        $pegawaiAktif = 0;
        $dosen = 0;
        $tendik = 0;
        $tenagaPenunjang = 0;

        if (Schema::hasTable('pegawai')) {
            $totalPegawai = DB::table('pegawai')->count();

            if (Schema::hasColumn('pegawai', 'is_active')) {
                $pegawaiAktif = DB::table('pegawai')
                    ->where('is_active', 1)
                    ->count();
            }

            if (Schema::hasColumn('pegawai', 'is_dosen')) {
                $dosen = DB::table('pegawai')
                    ->where('is_dosen', 1)
                    ->count();
            }

            if (Schema::hasColumn('pegawai', 'jenis_pegawai')) {
                $tendik = DB::table('pegawai')
                    ->where('jenis_pegawai', 'Tendik')
                    ->count();

                $tenagaPenunjang = DB::table('pegawai')
                    ->where('jenis_pegawai', 'Tenaga Penunjang')
                    ->count();
            }
        }

        $pegawaiNonaktif = max(0, $totalPegawai - $pegawaiAktif);

        $ringkasan = [
            'total_pegawai' => $totalPegawai,
            'pegawai_aktif' => $pegawaiAktif,
            'pegawai_nonaktif' => $pegawaiNonaktif,
            'dosen' => $dosen,
            'tendik' => $tendik,
            'tenaga_penunjang' => $tenagaPenunjang,
        ];

        /*
        |--------------------------------------------------------------------------
        | PENGUMUMAN TERBARU
        |--------------------------------------------------------------------------
        | Status 0 = Draft
        | Status 1 = Terbit
        */

        $pengumuman = Pengumuman::query()
            ->where('status', 1)
            ->orderByDesc('tanggal')
            ->limit(5)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD
        |--------------------------------------------------------------------------
        */

        return Inertia::render('Dashboard/Index', [
            'ringkasan' => $ringkasan,
            'pengumuman' => $pengumuman,
        ]);
    }
}
