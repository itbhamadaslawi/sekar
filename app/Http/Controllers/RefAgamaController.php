<?php

namespace App\Http\Controllers;

use App\Models\RefAgama;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RefAgamaController extends Controller
{
    /**
     * Menampilkan daftar agama.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $agama = RefAgama::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('agama', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->orderBy('agama')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Referensi/Agama/Index', [
            'agama' => $agama,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Menyimpan agama baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'agama' => ['required', 'string', 'max:50', 'unique:ref_agama,agama'],
            'keterangan' => ['required', 'string'],
        ], [
            'agama.required' => 'Nama agama wajib diisi.',
            'agama.max' => 'Nama agama maksimal 50 karakter.',
            'agama.unique' => 'Agama tersebut sudah terdaftar.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        RefAgama::create($validated);

        return back()->with('success', 'Data agama berhasil ditambahkan.');
    }

    /**
     * Memperbarui agama.
     */
    public function update(Request $request, int $id)
    {
        $agama = RefAgama::findOrFail($id);

        $validated = $request->validate([
            'agama' => [
                'required',
                'string',
                'max:50',
                'unique:ref_agama,agama,' . $agama->id_agama . ',id_agama',
            ],
            'keterangan' => ['required', 'string'],
        ], [
            'agama.required' => 'Nama agama wajib diisi.',
            'agama.max' => 'Nama agama maksimal 50 karakter.',
            'agama.unique' => 'Agama tersebut sudah terdaftar.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $agama->update($validated);

        return back()->with('success', 'Data agama berhasil diperbarui.');
    }

    /**
     * Menghapus agama.
     */
    public function destroy(int $id)
    {
        $agama = RefAgama::findOrFail($id);

        $agama->delete();

        return back()->with('success', 'Data agama berhasil dihapus.');
    }
}
