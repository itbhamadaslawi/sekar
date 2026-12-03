<?php

namespace App\Http\Controllers;

use App\Models\RefFungsional;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RefFungsionalController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $fungsional = RefFungsional::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('fungsional', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%")
                        ->orWhere('untuk', 'like', "%{$search}%");
                });
            })
            ->orderBy('fungsional')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Referensi/Fungsional/Index', [
            'fungsional' => $fungsional,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'fungsional' => [
                'required',
                'string',
                'max:100',
                'unique:ref_fungsional,fungsional',
            ],
            'keterangan' => 'required|string|max:100',
            'untuk' => [
                'required',
                Rule::in(['Tendik', 'Dosen']),
            ],
        ]);

        RefFungsional::create($validated);

        return back()->with('success', 'Data fungsional berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $fungsional = RefFungsional::findOrFail($id);

        $validated = $request->validate([
            'fungsional' => [
                'required',
                'string',
                'max:100',
                Rule::unique('ref_fungsional', 'fungsional')
                    ->ignore($fungsional->id_fungsional, 'id_fungsional'),
            ],
            'keterangan' => 'required|string|max:100',
            'untuk' => [
                'required',
                Rule::in(['Tendik', 'Dosen']),
            ],
        ]);

        $fungsional->update($validated);

        return back()->with('success', 'Data fungsional berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $fungsional = RefFungsional::findOrFail($id);
        $fungsional->delete();

        return back()->with('success', 'Data fungsional berhasil dihapus.');
    }
}
