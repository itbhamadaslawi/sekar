<?php

namespace App\Http\Controllers;

use App\Models\DokumenKepegawaian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenKepegawaianController extends Controller
{
    public function index(Request $request)
    {
        $query = DokumenKepegawaian::query();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nama_dokumen', 'like', "%{$search}%")
                    ->orWhere('tahun_dokumen', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tahun')) {
            $query->where('tahun_dokumen', $request->tahun);
        }

        $dokumen = $query
            ->orderByDesc('tahun_dokumen')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return inertia('Kepegawaian/Dokumen/Index', [
            'dokumen' => $dokumen,
            'filters' => $request->only(['search', 'tahun']),
            'tahunList' => DokumenKepegawaian::query()
                ->select('tahun_dokumen')
                ->distinct()
                ->orderByDesc('tahun_dokumen')
                ->pluck('tahun_dokumen'),
            'summary' => [
                'total' => DokumenKepegawaian::count(),
                'tahunIni' => DokumenKepegawaian::where(
                    'tahun_dokumen',
                    date('Y')
                )->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_dokumen' => ['required', 'string', 'max:100'],
            'tahun_dokumen' => ['required', 'digits:4'],
            'dokumen' => [
                'required',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
                'max:10240',
            ],
        ]);

        $path = $request->file('dokumen')->store('dokumen-kepegawaian', 'public');

        // Simpan nama file saja, tanpa folder
        $validated['dokumen'] = basename($path);

        DokumenKepegawaian::create($validated);

        return back()->with('success', 'Dokumen berhasil ditambahkan.');
    }

    public function update(Request $request, DokumenKepegawaian $dokumen)
    {
        $validated = $request->validate([
            'nama_dokumen' => ['required', 'string', 'max:100'],
            'tahun_dokumen' => ['required', 'digits:4'],
            'dokumen' => [
                'nullable',
                'file',
                'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
                'max:10240',
            ],
        ]);

        if ($request->hasFile('dokumen')) {
            // Hapus file lama
            if ($dokumen->dokumen) {
                Storage::disk('public')->delete(
                    'dokumen-kepegawaian/' . basename($dokumen->dokumen)
                );
            }

            // Simpan file baru
            $path = $request->file('dokumen')
                ->store('dokumen-kepegawaian', 'public');

            // Simpan nama file saja ke database
            $validated['dokumen'] = basename($path);
        } else {
            unset($validated['dokumen']);
        }

        $dokumen->update($validated);

        return back()->with('success', 'Dokumen berhasil diperbarui.');
    }

    public function destroy(DokumenKepegawaian $dokumen)
    {
        if ($dokumen->dokumen) {
            Storage::disk('public')->delete($dokumen->dokumen);
        }

        $dokumen->delete();

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }


    public function download(DokumenKepegawaian $dokumen)
    {
        abort_unless(
            $dokumen->dokumen,
            404,
            'Path dokumen kosong.'
        );

        $path = storage_path(
            'app/public/dokumen-kepegawaian/' . basename($dokumen->dokumen)
        );

        abort_unless(
            file_exists($path) && is_file($path) && is_readable($path),
            404,
            'File dokumen tidak ditemukan.'
        );

        return response()->download(
            $path,
            basename($path)
        );
    }

}
