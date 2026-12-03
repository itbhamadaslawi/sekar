<?php

namespace App\Http\Controllers;

use App\Models\RefKepangkatan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RefKepangkatanController extends Controller
{
    /**
     * Menampilkan data kepangkatan.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $kepangkatan = RefKepangkatan::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('pangkat', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->orderBy('pangkat')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Referensi/Kepangkatan/Index', [
            'kepangkatan' => $kepangkatan,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Menyimpan data kepangkatan.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pangkat' => [
                'required',
                'string',
                'max:50',
                'unique:ref_kepangkatan,pangkat',
            ],
            'keterangan' => [
                'required',
                'string',
            ],
        ], [
            'pangkat.required' => 'Nama pangkat wajib diisi.',
            'pangkat.unique' => 'Nama pangkat sudah tersedia.',
            'pangkat.max' => 'Nama pangkat maksimal 50 karakter.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        RefKepangkatan::create($validated);

        return back()->with('success', 'Data kepangkatan berhasil ditambahkan.');
    }

    /**
     * Memperbarui data kepangkatan.
     */
    public function update(Request $request, $id)
    {
        $data = RefKepangkatan::findOrFail($id);

        $validated = $request->validate([
            'pangkat' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ref_kepangkatan', 'pangkat')
                    ->ignore($data->id_pangkat, 'id_pangkat'),
            ],
            'keterangan' => [
                'required',
                'string',
            ],
        ], [
            'pangkat.required' => 'Nama pangkat wajib diisi.',
            'pangkat.unique' => 'Nama pangkat sudah digunakan.',
            'pangkat.max' => 'Nama pangkat maksimal 50 karakter.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $data->update($validated);

        return back()->with('success', 'Data kepangkatan berhasil diperbarui.');
    }

    /**
     * Menghapus data kepangkatan.
     */
    public function destroy($id)
    {
        $data = RefKepangkatan::findOrFail($id);

        $data->delete();

        return back()->with('success', 'Data kepangkatan berhasil dihapus.');
    }
}
