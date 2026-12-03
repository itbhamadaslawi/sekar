<?php

namespace App\Http\Controllers;

use App\Models\RefPenempatan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RefPenempatanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $penempatan = RefPenempatan::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('penempatan', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->orderBy('penempatan')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Referensi/Penempatan/Index', [
            'penempatan' => $penempatan,
            'filters' => [
                'search' => $search,
            ],
            'summary' => [
                'total' => RefPenempatan::count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'penempatan' => [
                'required',
                'string',
                'max:100',
                'unique:ref_penempatan,penempatan',
            ],
            'keterangan' => ['required', 'string'],
        ], [
            'penempatan.required' => 'Nama penempatan wajib diisi.',
            'penempatan.max' => 'Nama penempatan maksimal 100 karakter.',
            'penempatan.unique' => 'Nama penempatan sudah terdaftar.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        RefPenempatan::create($validated);

        return back()->with('success', 'Penempatan berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $penempatan = RefPenempatan::findOrFail($id);

        $validated = $request->validate([
            'penempatan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('ref_penempatan', 'penempatan')
                    ->ignore($penempatan->id_penempatan, 'id_penempatan'),
            ],
            'keterangan' => ['required', 'string'],
        ], [
            'penempatan.required' => 'Nama penempatan wajib diisi.',
            'penempatan.max' => 'Nama penempatan maksimal 100 karakter.',
            'penempatan.unique' => 'Nama penempatan sudah digunakan.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $penempatan->update($validated);

        return back()->with('success', 'Penempatan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $penempatan = RefPenempatan::findOrFail($id);

        $penempatan->delete();

        return back()->with('success', 'Penempatan berhasil dihapus.');
    }
}
