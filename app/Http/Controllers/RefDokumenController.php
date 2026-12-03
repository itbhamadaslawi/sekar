<?php

namespace App\Http\Controllers;

use App\Models\RefDokumen;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RefDokumenController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $dokumen = RefDokumen::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('dokumen', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%")
                        ->orWhere('untuk', 'like', "%{$search}%");
                });
            })
            ->orderBy('dokumen')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Referensi/Dokumen/Index', [
            'dokumen' => $dokumen,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'dokumen' => [
                'required',
                'string',
                'max:50',
                'unique:ref_dokumen,dokumen',
            ],
            'keterangan' => ['required', 'string'],
            'untuk' => ['required', Rule::in(['Umum', 'Dosen', 'Tendik'])],
        ], [
            'dokumen.required' => 'Nama dokumen wajib diisi.',
            'dokumen.max' => 'Nama dokumen maksimal 50 karakter.',
            'dokumen.unique' => 'Nama dokumen sudah terdaftar.',
            'keterangan.required' => 'Keterangan wajib diisi.',
            'untuk.required' => 'Peruntukan dokumen wajib dipilih.',
            'untuk.in' => 'Peruntukan dokumen tidak valid.',
        ]);

        RefDokumen::create($validated);

        return back()->with('success', 'Dokumen berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $dokumen = RefDokumen::findOrFail($id);

        $validated = $request->validate([
            'dokumen' => [
                'required',
                'string',
                'max:50',
                Rule::unique('ref_dokumen', 'dokumen')
                    ->ignore($dokumen->id_dokumen, 'id_dokumen'),
            ],
            'keterangan' => ['required', 'string'],
            'untuk' => ['required', Rule::in(['Umum', 'Dosen', 'Tendik'])],
        ], [
            'dokumen.required' => 'Nama dokumen wajib diisi.',
            'dokumen.max' => 'Nama dokumen maksimal 50 karakter.',
            'dokumen.unique' => 'Nama dokumen sudah digunakan.',
            'keterangan.required' => 'Keterangan wajib diisi.',
            'untuk.required' => 'Peruntukan dokumen wajib dipilih.',
            'untuk.in' => 'Peruntukan dokumen tidak valid.',
        ]);

        $dokumen->update($validated);

        return back()->with('success', 'Dokumen berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $dokumen = RefDokumen::findOrFail($id);
        $dokumen->delete();

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }
}
