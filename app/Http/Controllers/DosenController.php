<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DosenController extends Controller
{
    /**
     * Menampilkan seluruh dosen.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $jenisPegawai = $request->input('jenis_pegawai');

        $perPage = (int) $request->input('per_page', 10);

        if (!in_array($perPage, [10, 25, 50, 100, 1000])) {
            $perPage = 10;
        }

        $jenisDosen = [
            'DOSEN TETAP',
            'DOSEN TIDAK TETAP',
        ];

        $query = Pegawai::query()
            ->with('agama')
            ->whereIn('jenis_pegawai', $jenisDosen);

        if (in_array($jenisPegawai, $jenisDosen, true)) {
            $query->where('jenis_pegawai', $jenisPegawai);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nipy', 'like', "%{$search}%")
                    ->orWhere('nidn', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status);
        }

        $pegawai = $query
            ->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString();

        $summaryQuery = Pegawai::query()
            ->whereIn('jenis_pegawai', $jenisDosen);

        $summary = [
            'total' => (clone $summaryQuery)->count(),

            'dosen_tetap' => (clone $summaryQuery)
                ->where('jenis_pegawai', 'DOSEN TETAP')
                ->count(),

            'dosen_tidak_tetap' => (clone $summaryQuery)
                ->where('jenis_pegawai', 'DOSEN TIDAK TETAP')
                ->count(),

            'aktif' => (clone $summaryQuery)
                ->where('is_active', 1)
                ->count(),
        ];

        $exportQuery = Pegawai::query()
            ->with('agama')
            ->whereIn('jenis_pegawai', $jenisDosen);

        if (in_array($jenisPegawai, $jenisDosen, true)) {
            $exportQuery->where('jenis_pegawai', $jenisPegawai);
        }

        if (!empty($search)) {
            $exportQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nipy', 'like', "%{$search}%")
                    ->orWhere('nidn', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $exportQuery->where('is_active', $status);
        }

        return Inertia::render('Dosen/Index', [
            'pegawai' => $pegawai,
            'exportData' => $exportQuery->orderBy('nama')->get(),

            'filters' => [
                'search' => $search,
                'status' => $status,
                'jenis_pegawai' => $jenisPegawai,
                'per_page' => $perPage,
            ],

            'summary' => $summary,
        ]);
    }

    /**
     * Menampilkan daftar dosen dan status sertifikasi.
     */
    
public function sertifikasi(Request $request)
{
    $search = $request->input('search');
    $statusSerdos = $request->input('serdos');
    $statusPegawai = $request->input('status');

    $perPage = (int) $request->input('per_page', 10);

    if (!in_array($perPage, [10, 25, 50, 100, 1000])) {
        $perPage = 10;
    }

    $jenisDosen = [
        'DOSEN TETAP',
        'DOSEN TIDAK TETAP',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relasi Riwayat Pegawai
    |--------------------------------------------------------------------------
    */

    $relations = [
        'serdos' => function ($q) {
            $q->orderByDesc('tahun')
                ->orderByDesc('id_serdos');
        },

        'riwayatPendidikan' => function ($q) {
            $q->with('pendidikan')
                ->orderByDesc('tahun_lulus')
                ->orderByDesc('id_ryt_pendidikan');
        },

        'riwayatFungsional' => function ($q) {
            $q->with('fungsional')
                ->orderByDesc('tmt_sk')
                ->orderByDesc('id_ryt_fungsional');
        },

        'riwayatKepangkatan' => function ($q) {
    $q->with('pangkat')
        ->orderByDesc('tmt_sk')
        ->orderByDesc('id_ryt_kepangkatan');
},

        'riwayatPenempatan' => function ($q) {
            $q->with('penempatan')
                ->orderByDesc('is_active')
                ->orderByDesc('tgl_sk')
                ->orderByDesc('id_ryt_penempatan');
        },
    ];

    /*
    |--------------------------------------------------------------------------
    | Query Dasar
    |--------------------------------------------------------------------------
    */

    $query = Pegawai::query()
        ->whereIn('jenis_pegawai', $jenisDosen)
        ->with($relations);

    /*
    |--------------------------------------------------------------------------
    | Pencarian
    |--------------------------------------------------------------------------
    */

    if (!empty($search)) {
        $query->where(function ($q) use ($search) {
            $q->where('nama', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")
                ->orWhere('nipy', 'like', "%{$search}%")
                ->orWhere('nidn', 'like', "%{$search}%");
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Filter Serdos
    |--------------------------------------------------------------------------
    */

    if ($statusSerdos === 'sudah') {
        $query->whereHas('serdos');
    } elseif ($statusSerdos === 'belum') {
        $query->whereDoesntHave('serdos');
    }

    /*
    |--------------------------------------------------------------------------
    | Filter Status Aktivitas
    |--------------------------------------------------------------------------
    */

    if ($statusPegawai !== null && $statusPegawai !== '') {
        $query->where('is_active', $statusPegawai);
    }

    /*
    |--------------------------------------------------------------------------
    | Ringkasan
    |--------------------------------------------------------------------------
    */

    $summaryQuery = Pegawai::query()
        ->whereIn('jenis_pegawai', $jenisDosen);

    $summary = [
        'total_dosen' => (clone $summaryQuery)->count(),

        'sudah_serdos' => (clone $summaryQuery)
            ->whereHas('serdos')
            ->count(),

        'belum_serdos' => (clone $summaryQuery)
            ->whereDoesntHave('serdos')
            ->count(),

        'aktif' => (clone $summaryQuery)
            ->where('is_active', 1)
            ->count(),
    ];

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    */

    $serdos = $query
        ->orderBy('nama')
        ->paginate($perPage)
        ->withQueryString();

    /*
    |--------------------------------------------------------------------------
    | Export - Seluruh Data Sesuai Filter
    |--------------------------------------------------------------------------
    */

    $exportQuery = Pegawai::query()
        ->whereIn('jenis_pegawai', $jenisDosen)
        ->with($relations);

    if (!empty($search)) {
        $exportQuery->where(function ($q) use ($search) {
            $q->where('nama', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")
                ->orWhere('nipy', 'like', "%{$search}%")
                ->orWhere('nidn', 'like', "%{$search}%");
        });
    }

    if ($statusSerdos === 'sudah') {
        $exportQuery->whereHas('serdos');
    } elseif ($statusSerdos === 'belum') {
        $exportQuery->whereDoesntHave('serdos');
    }

    if ($statusPegawai !== null && $statusPegawai !== '') {
        $exportQuery->where('is_active', $statusPegawai);
    }

    $exportData = $exportQuery
        ->orderBy('nama')
        ->get();

    return Inertia::render('Serdos/Index', [
        'serdos' => $serdos,
        'exportData' => $exportData,
        'summary' => $summary,

        'filters' => [
            'search' => $search,
            'serdos' => $statusSerdos,
            'status' => $statusPegawai,
            'per_page' => $perPage,
        ],
    ]);
}

}
