<?php

namespace App\Http\Controllers;

use App\Models\RefPendidikan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RefPendidikanController extends Controller
{
    /**
     * Menampilkan data pendidikan.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $pendidikan = RefPendidikan::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('pendidikan', 'like', "%{$search}%")
                        ->orWhere('jenjang', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->orderBy('pendidikan')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Referensi/Pendidikan/Index', [
            'pendidikan' => $pendidikan,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Menyimpan data pendidikan.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'pendidikan' => [
                'required',
                'string',
                'max:50',
                'unique:ref_pendidikan,pendidikan',
            ],
            'jenjang' => [
                'required',
                'string',
                'max:25',
            ],
            'keterangan' => [
                'required',
                'string',
            ],
        ], [
            'pendidikan.required' => 'Nama pendidikan wajib diisi.',
            'pendidikan.unique' => 'Nama pendidikan sudah tersedia.',
            'pendidikan.max' => 'Nama pendidikan maksimal 50 karakter.',
            'jenjang.required' => 'Jenjang pendidikan wajib diisi.',
            'jenjang.max' => 'Jenjang maksimal 25 karakter.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        RefPendidikan::create($validated);

        return back()->with('success', 'Data pendidikan berhasil ditambahkan.');
    }

    /**
     * Memperbarui data pendidikan.
     */
    public function update(Request $request, $id)
    {
        $data = RefPendidikan::findOrFail($id);

        $validated = $request->validate([
            'pendidikan' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ref_pendidikan', 'pendidikan')
                    ->ignore($data->id_pendidikan, 'id_pendidikan'),
            ],
            'jenjang' => [
                'required',
                'string',
                'max:25',
            ],
            'keterangan' => [
                'required',
                'string',
            ],
        ], [
            'pendidikan.required' => 'Nama pendidikan wajib diisi.',
            'pendidikan.unique' => 'Nama pendidikan sudah digunakan.',
            'pendidikan.max' => 'Nama pendidikan maksimal 50 karakter.',
            'jenjang.required' => 'Jenjang pendidikan wajib diisi.',
            'jenjang.max' => 'Jenjang maksimal 25 karakter.',
            'keterangan.required' => 'Keterangan wajib diisi.',
        ]);

        $data->update($validated);

        return back()->with('success', 'Data pendidikan berhasil diperbarui.');
    }

    /**
     * Menghapus data pendidikan.
     */
    public function destroy($id)
    {
        $data = RefPendidikan::findOrFail($id);

        $data->delete();

        return back()->with('success', 'Data pendidikan berhasil dihapus.');
    }
}
