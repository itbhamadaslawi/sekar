<?php

namespace App\Http\Controllers;

use App\Models\RytDokumen;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SertifikatController extends Controller
{
    private function dataSertifikat(Request $request, array $dokumenIds, string $jenis)
    {
        $query = RytDokumen::with([
            'pegawai',
            'jenisDokumen',
        ])
        ->whereIn('dokumen_id', $dokumenIds)
        ->whereHas('pegawai', function ($q) use ($jenis) {
            if ($jenis === 'Dosen') {
                $q->whereIn('jenis_pegawai', [
                    'DOSEN TETAP',
                    'DOSEN TIDAK TETAP',
                ]);
            } else {
                $q->where('jenis_pegawai', 'TENDIK');
            }
        });

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nama_dokumen', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhereHas('jenisDokumen', function ($r) use ($search) {
                        $r->where('dokumen', 'like', "%{$search}%")
                            ->orWhere('keterangan', 'like', "%{$search}%");
                    })
                    ->orWhereHas('pegawai', function ($r) use ($search) {
                        $r->where('nama', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%")
                            ->orWhere('nipy', 'like', "%{$search}%")
                            ->orWhere('nidn', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100])
            ? $perPage
            : 10;

        return $query
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function index()
    {
        return redirect()->route('pegawai.sertifikat.pendidik');
    }

    public function pendidik(Request $request)
    {
        return Inertia::render('Sertifikat/Pendidik', [
            'sertifikat' => $this->dataSertifikat(
                $request,
                [10],
                'Dosen'
            ),
            'filters' => $request->only(['search', 'per_page']),
            'judul' => 'Sertifikat Pendidik',
        ]);
    }

    public function kompetensi(Request $request)
    {
        return Inertia::render('Sertifikat/Kompetensi', [
            'sertifikat' => $this->dataSertifikat(
                $request,
                [11],
                'Dosen'
            ),
            'filters' => $request->only(['search', 'per_page']),
            'judul' => 'Sertifikat Kompetensi',
        ]);
    }

    public function tendik(Request $request)
    {
        return Inertia::render('Sertifikat/Tendik', [
            'sertifikat' => $this->dataSertifikat(
                $request,
                [6, 7, 8, 9, 15],
                'Tendik'
            ),
            'filters' => $request->only(['search', 'per_page']),
            'judul' => 'Sertifikat Tendik',
        ]);
    }
}