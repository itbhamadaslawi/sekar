<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PengumumanController extends Controller
{
    /**
     * Halaman pengumuman.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | HALAMAN KHUSUS USER
        |--------------------------------------------------------------------------
        */

        if (
            $user->hasRole('user') &&
            !$user->hasAnyRole(['admin', 'superadmin'])
        ) {
            $search = $request->search;

            $pengumuman = Pengumuman::query()
                ->where('status', 1)
                ->when($search, function ($query, $search) {
                    $query->where(function ($q) use ($search) {
                        $q->where('judul', 'like', "%{$search}%")
                            ->orWhere('pengumuman', 'like', "%{$search}%")
                            ->orWhere('oleh', 'like', "%{$search}%");
                    });
                })
                ->orderByDesc('tanggal')
                ->paginate(10)
                ->withQueryString();

            return inertia('Pengumuman/UserIndex', [
                'pengumuman' => $pengumuman,
                'filters' => [
                    'search' => $search,
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | HALAMAN ADMIN / SUPERADMIN
        |--------------------------------------------------------------------------
        */

        $search = $request->search;

        $pengumuman = Pengumuman::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('judul', 'like', "%{$search}%")
                        ->orWhere('pengumuman', 'like', "%{$search}%")
                        ->orWhere('oleh', 'like', "%{$search}%");
                });
            })
            ->latest('tanggal')
            ->paginate(10)
            ->withQueryString();

        return inertia('Pengumuman/Index', [
            'pengumuman' => $pengumuman,
            'filters' => [
                'search' => $search,
            ],
            'summary' => [
                'total' => Pengumuman::count(),
                'draft' => Pengumuman::where('status', 0)->count(),
                'terbit' => Pengumuman::where('status', 1)->count(),
            ],
        ]);
    }

    /**
     * Detail pengumuman.
     */
    public function show(Request $request, Pengumuman $pengumuman)
    {
        $user = $request->user();

        /*
        |--------------------------------------------------------------------------
        | BATASI AKSES DRAFT
        |--------------------------------------------------------------------------
        */

        if (
            (int) $pengumuman->status !== 1 &&
            !$user->hasAnyRole(['superadmin', 'admin'])
        ) {
            abort(404);
        }

        /*
        |--------------------------------------------------------------------------
        | CATAT PEMBACAAN
        |--------------------------------------------------------------------------
        */

        if ((int) $pengumuman->status === 1) {
            $pengumuman->pembaca()->syncWithoutDetaching([
                $user->id => [
                    'dibaca_pada' => now(),
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | DETAIL KHUSUS USER
        |--------------------------------------------------------------------------
        */

        if (
            $user->hasRole('user') &&
            !$user->hasAnyRole(['admin', 'superadmin'])
        ) {
            return inertia('Pengumuman/UserShow', [
                'pengumuman' => $pengumuman,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | DETAIL ADMIN / SUPERADMIN
        |--------------------------------------------------------------------------
        */

        return inertia('Pengumuman/Show', [
            'pengumuman' => $pengumuman,
        ]);
    }

    /**
     * Menyimpan pengumuman baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'judul' => ['required', 'string', 'max:100'],
            'pengumuman' => ['required', 'string'],
            'lampiran' => [
                'nullable',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip',
            ],
            'status' => ['required', 'integer', Rule::in([0, 1])],
        ], [
            'tanggal.required' => 'Tanggal pengumuman wajib diisi.',
            'judul.required' => 'Judul pengumuman wajib diisi.',
            'judul.max' => 'Judul maksimal 100 karakter.',
            'pengumuman.required' => 'Isi pengumuman wajib diisi.',
            'lampiran.max' => 'Ukuran lampiran maksimal 10 MB.',
            'lampiran.mimes' => 'Format lampiran tidak didukung.',
            'status.required' => 'Status pengumuman wajib dipilih.',
        ]);

        $lampiran = null;
        $lampiranNama = null;

        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');

            $lampiran = $file->store('pengumuman', 'public');
            $lampiranNama = $file->getClientOriginalName();
        }

        Pengumuman::create([
            'tanggal' => $validated['tanggal'],
            'judul' => $validated['judul'],
            'pengumuman' => $validated['pengumuman'],
            'lampiran' => $lampiran,
            'lampiran_nama' => $lampiranNama,
            'oleh' => mb_substr($request->user()->name, 0, 20),
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Pengumuman berhasil ditambahkan.');
    }

    /**
     * Memperbarui pengumuman.
     */
    public function update(Request $request, Pengumuman $pengumuman)
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'judul' => ['required', 'string', 'max:100'],
            'pengumuman' => ['required', 'string'],
            'lampiran' => [
                'nullable',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip',
            ],
            'hapus_lampiran' => ['nullable', 'boolean'],
            'status' => ['required', 'integer', Rule::in([0, 1])],
        ], [
            'tanggal.required' => 'Tanggal pengumuman wajib diisi.',
            'judul.required' => 'Judul pengumuman wajib diisi.',
            'judul.max' => 'Judul maksimal 100 karakter.',
            'pengumuman.required' => 'Isi pengumuman wajib diisi.',
            'lampiran.max' => 'Ukuran lampiran maksimal 10 MB.',
            'lampiran.mimes' => 'Format lampiran tidak didukung.',
            'status.required' => 'Status pengumuman wajib dipilih.',
        ]);

        $data = [
            'tanggal' => $validated['tanggal'],
            'judul' => $validated['judul'],
            'pengumuman' => $validated['pengumuman'],
            'status' => $validated['status'],
        ];

        if ($request->boolean('hapus_lampiran') && $pengumuman->lampiran) {
            Storage::disk('public')->delete($pengumuman->lampiran);

            $data['lampiran'] = null;
            $data['lampiran_nama'] = null;
        }

        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');

            $newPath = $file->store('pengumuman', 'public');

            if ($pengumuman->lampiran) {
                Storage::disk('public')->delete($pengumuman->lampiran);
            }

            $data['lampiran'] = $newPath;
            $data['lampiran_nama'] = $file->getClientOriginalName();
        }

        $pengumuman->update($data);

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    /**
     * Menghapus pengumuman.
     */
    public function destroy(Pengumuman $pengumuman)
    {
        if ($pengumuman->lampiran) {
            Storage::disk('public')->delete($pengumuman->lampiran);
        }

        $pengumuman->delete();

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
