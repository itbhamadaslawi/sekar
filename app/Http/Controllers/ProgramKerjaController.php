<?php

namespace App\Http\Controllers;

use App\Models\ProgramKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProgramKerjaController extends Controller
{
    public function index(Request $request)
    {
        $query = ProgramKerja::query();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('tahun_proker', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tahun')) {
            $query->where('tahun_proker', $request->tahun);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $programKerja = $query
            ->orderByDesc('tahun_proker')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return inertia('Kepegawaian/ProgramKerja/Index', [
            'programKerja' => $programKerja,
            'filters' => $request->only(['search', 'tahun', 'status']),
            'tahunList' => ProgramKerja::select('tahun_proker')
                ->distinct()
                ->orderByDesc('tahun_proker')
                ->pluck('tahun_proker'),
            'summary' => [
                'total' => ProgramKerja::count(),
                'berjalan' => ProgramKerja::where('status', 'Berjalan')->count(),
                'selesai' => ProgramKerja::where('status', 'Selesai')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tahun_proker' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:100'],
            'keterangan' => ['required', 'string'],
            'status' => ['required', Rule::in(['Berjalan', 'Selesai'])],
            'dokumen' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        if ($request->hasFile('dokumen')) {
            $validated['dokumen'] = $request->file('dokumen')
                ->store('program-kerja', 'public');
        }

        ProgramKerja::create($validated);

        return back()->with('success', 'Program kerja berhasil ditambahkan.');
    }

    public function update(Request $request, ProgramKerja $programKerja)
    {
        $validated = $request->validate([
            'tahun_proker' => ['required', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:100'],
            'keterangan' => ['required', 'string'],
            'status' => ['required', Rule::in(['Berjalan', 'Selesai'])],
            'dokumen' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
        ]);

        if ($request->hasFile('dokumen')) {
            if ($programKerja->dokumen) {
                Storage::disk('public')->delete($programKerja->dokumen);
            }

            $validated['dokumen'] = $request->file('dokumen')
                ->store('program-kerja', 'public');
        } else {
            unset($validated['dokumen']);
        }

        $programKerja->update($validated);

        return back()->with('success', 'Program kerja berhasil diperbarui.');
    }

    public function destroy(ProgramKerja $programKerja)
    {
        if ($programKerja->dokumen) {
            Storage::disk('public')->delete($programKerja->dokumen);
        }

        $programKerja->delete();

        return back()->with('success', 'Program kerja berhasil dihapus.');
    }


    public function download(ProgramKerja $programKerja)
    {
        abort_unless(
            $programKerja->dokumen,
            404,
            'Dokumen tidak tersedia.'
        );

        $path = storage_path(
            'app/public/' . ltrim($programKerja->dokumen, '/')
        );

        abort_unless(
            is_file($path) && is_readable($path),
            404,
            'File dokumen tidak ditemukan.'
        );

        return response()->download(
            $path,
            basename($path)
        );
    }

}
