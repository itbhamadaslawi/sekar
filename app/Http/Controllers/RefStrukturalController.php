<?php

namespace App\Http\Controllers;

use App\Models\RefStruktural;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RefStrukturalController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $struktural = RefStruktural::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('struktural', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->orderBy('struktural')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Referensi/Struktural/Index', [
            'struktural' => $struktural,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'struktural' => [
                'required',
                'string',
                'max:100',
                'unique:ref_struktural,struktural',
            ],
            'keterangan' => 'required|string|max:100',
        ]);

        RefStruktural::create($validated);

        return back()->with('success', 'Data struktural berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $struktural = RefStruktural::findOrFail($id);

        $validated = $request->validate([
            'struktural' => [
                'required',
                'string',
                'max:100',
                Rule::unique('ref_struktural', 'struktural')
                    ->ignore($struktural->id_struktural, 'id_struktural'),
            ],
            'keterangan' => 'required|string|max:100',
        ]);

        $struktural->update($validated);

        return back()->with('success', 'Data struktural berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $struktural = RefStruktural::findOrFail($id);

        $struktural->delete();

        return back()->with('success', 'Data struktural berhasil dihapus.');
    }
}
