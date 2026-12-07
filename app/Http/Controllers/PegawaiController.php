<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\RefAgama;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PegawaiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR PEGAWAI
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = Pegawai::with('agama');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('nipy', 'like', "%{$search}%")
                    ->orWhere('nidn', 'like', "%{$search}%");
            });
        }

        if ($request->filled('jenis_pegawai')) {
            $query->where('jenis_pegawai', $request->jenis_pegawai);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status);
        }

        $perPage = (int) $request->input('per_page', 10);

        if (!in_array($perPage, [10, 25, 50, 100, 1000])) {
            $perPage = 10;
        }

        $exportData = (clone $query)
            ->orderBy('nama')
            ->get();

        $pegawai = (clone $query)
            ->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString();

        return inertia('Pegawai/Index', [
            'pegawai' => $pegawai,
            'exportData' => $exportData,
            'agama' => RefAgama::orderBy('agama')->get(),

            'filters' => $request->only([
                'search',
                'jenis_pegawai',
                'status',
                'per_page',
            ]),

            'summary' => [
                'total' => Pegawai::count(),

                'dosen_tetap' => Pegawai::where(
                    'jenis_pegawai',
                    'DOSEN TETAP'
                )->count(),

                'dosen_tidak_tetap' => Pegawai::where(
                    'jenis_pegawai',
                    'DOSEN TIDAK TETAP'
                )->count(),

                'tendik' => Pegawai::where(
                    'jenis_pegawai',
                    'TENDIK'
                )->count(),

                'tenaga_penunjang' => Pegawai::where(
                    'jenis_pegawai',
                    'TENAGA PENUNJANG'
                )->count(),

                'aktif' => Pegawai::where('is_active', 1)->count(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | TAMBAH PEGAWAI
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->validationRules(true)
        );

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')
                ->store('pegawai/foto', 'public');
        }

        Pegawai::create($validated);

        return redirect()
            ->route('pegawai.index')
            ->with('success', 'Data pegawai berhasil ditambahkan.');
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT PEGAWAI
    |--------------------------------------------------------------------------
    */

    public function edit(Pegawai $pegawai)
    {
        $pegawai->load('agama');

        $isDosen = $this->isDosen($pegawai);

        return inertia('Pegawai/Edit', [
            'pegawai' => $pegawai,

            // Referensi
            'agama' => RefAgama::orderBy('agama')->get(),
            'refPendidikan' => DB::table('ref_pendidikan')->get(),
            'refKepangkatan' => DB::table('ref_kepangkatan')->get(),
            'refFungsional' => DB::table('ref_fungsional')->get(),
            'refStruktural' => DB::table('ref_struktural')->get(),
            'refPenempatan' => DB::table('ref_penempatan')->get(),
            'refDokumen' => DB::table('ref_dokumen')->get(),

            // Riwayat pendidikan
            'riwayatPendidikan' => DB::table('ryt_pendidikan')
                ->where('pegawai_id', $pegawai->id_pegawai)
                ->orderByDesc('id_ryt_pendidikan')
                ->get(),

            // Riwayat kepangkatan
            'riwayatKepangkatan' => DB::table('ryt_kepangkatan')
                ->where('pegawai_id', $pegawai->id_pegawai)
                ->orderByDesc('id_ryt_kepangkatan')
                ->get(),

            // Riwayat fungsional
            'riwayatFungsional' => DB::table('ryt_fungsional')
                ->where('pegawai_id', $pegawai->id_pegawai)
                ->orderByDesc('id_ryt_fungsional')
                ->get(),

            // Riwayat struktural
            'riwayatStruktural' => DB::table('ryt_struktural')
                ->where('pegawai_id', $pegawai->id_pegawai)
                ->orderByDesc('id_ryt_struktural')
                ->get(),

            // Riwayat penempatan
            'riwayatPenempatan' => DB::table('ryt_penempatan')
                ->where('pegawai_id', $pegawai->id_pegawai)
                ->orderByDesc('id_ryt_penempatan')
                ->get(),

            // Riwayat dokumen
            'riwayatDokumen' => DB::table('ryt_dokumen')
                ->where('pegawai_id', $pegawai->id_pegawai)
                ->orderByDesc('id_ryt_dokumen')
                ->get(),

            // Riwayat Serdos khusus dosen
            'riwayatSerdos' => $isDosen
                ? DB::table('serdos')
                    ->where('pegawai_id', $pegawai->id_pegawai)
                    ->orderByDesc('tahun')
                    ->get()
                : collect(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PEGAWAI
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Pegawai $pegawai)
    {
        $validated = $request->validate(
            $this->validationRules(false)
        );

        $fotoLama = $pegawai->foto;
        $fotoBaru = null;

        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')
                ->store('pegawai/foto', 'public');

            $validated['foto'] = $fotoBaru;
        } else {
            unset($validated['foto']);
        }

        try {
            $pegawai->update($validated);

            if (
                $fotoBaru &&
                $fotoLama &&
                Storage::disk('public')->exists($fotoLama)
            ) {
                Storage::disk('public')->delete($fotoLama);
            }
        } catch (\Throwable $e) {
            if ($fotoBaru) {
                Storage::disk('public')->delete($fotoBaru);
            }

            throw $e;
        }

        return redirect()
            ->route('pegawai.edit', $pegawai->id_pegawai)
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | CRUD RIWAYAT PEGAWAI
    |--------------------------------------------------------------------------
    */

    public function storeRiwayat(
        Request $request,
        Pegawai $pegawai,
        string $jenis
    ) {
        $config = $this->riwayatConfig($jenis);

        $this->authorizeRiwayat($pegawai, $jenis);

        $validated = $request->validate($config['rules']);

        $validated['pegawai_id'] = $pegawai->id_pegawai;

        // Upload khusus tab Dokumen
        // Lokasi: storage/app/public/dokumen/
        // Database: hanya menyimpan nama file
        if ($jenis === 'dokumen') {
            if ($request->hasFile('nama_dokumen')) {
                $validated['nama_dokumen'] = $this->simpanFileDokumen(
                    $request->file('nama_dokumen')
                );
            } else {
                $validated['nama_dokumen'] = null;
            }
        }

        // Upload riwayat selain tab Dokumen
        elseif ($config['upload']) {
            $validated['dokumen'] = $request->hasFile('dokumen')
                ? $request->file('dokumen')->store(
                    'pegawai/' . $jenis,
                    'public'
                )
                : '';
        }

        DB::table($config['table'])->insert($validated);

        return back()->with(
            'success',
            'Riwayat berhasil ditambahkan.'
        );
    }

    public function updateRiwayat(
        Request $request,
        Pegawai $pegawai,
        string $jenis,
        int $id
    ) {
        $config = $this->riwayatConfig($jenis);

        $this->authorizeRiwayat($pegawai, $jenis);

        $riwayat = DB::table($config['table'])
            ->where($config['primary'], $id)
            ->where('pegawai_id', $pegawai->id_pegawai)
            ->first();

        abort_unless($riwayat, 404);

        $validated = $request->validate($config['rules']);

        $fileLama = null;
        $fileBaru = null;

        // Update khusus tab Dokumen
        if ($jenis === 'dokumen') {
            $fileLama = $riwayat->nama_dokumen ?? null;

            if ($request->hasFile('nama_dokumen')) {
                // Simpan file baru ke storage/app/public/dokumen/
                $fileBaru = $this->simpanFileDokumen(
                    $request->file('nama_dokumen')
                );

                // Database hanya menyimpan nama file
                $validated['nama_dokumen'] = $fileBaru;
            } else {
                // Jika tidak upload file baru, pertahankan file lama
                unset($validated['nama_dokumen']);
            }
        }

        // Update riwayat selain tab Dokumen
        elseif ($config['upload']) {
            $fileLama = $riwayat->dokumen ?? null;

            if ($request->hasFile('dokumen')) {
                $fileBaru = $request->file('dokumen')->store(
                    'pegawai/' . $jenis,
                    'public'
                );

                $validated['dokumen'] = $fileBaru;
            } else {
                unset($validated['dokumen']);
            }
        }

        try {
            DB::table($config['table'])
                ->where($config['primary'], $id)
                ->where('pegawai_id', $pegawai->id_pegawai)
                ->update($validated);
        } catch (\Throwable $e) {
            // Hapus file baru jika proses update database gagal
            if ($fileBaru) {
                if ($jenis === 'dokumen') {
                    $this->hapusFileDokumen($fileBaru);
                } else {
                    Storage::disk('public')->delete($fileBaru);
                }
            }

            throw $e;
        }

        // Hapus file lama setelah update database berhasil
        if ($fileBaru && $fileLama && $fileLama !== $fileBaru) {
            if ($jenis === 'dokumen') {
                $this->hapusFileDokumen($fileLama);
            } elseif (Storage::disk('public')->exists($fileLama)) {
                Storage::disk('public')->delete($fileLama);
            }
        }

        return back()->with(
            'success',
            'Riwayat berhasil diperbarui.'
        );
    }

    public function destroyRiwayat(
        Pegawai $pegawai,
        string $jenis,
        int $id
    ) {
        $config = $this->riwayatConfig($jenis);

        $this->authorizeRiwayat($pegawai, $jenis);

        $riwayat = DB::table($config['table'])
            ->where($config['primary'], $id)
            ->where('pegawai_id', $pegawai->id_pegawai)
            ->first();

        abort_unless($riwayat, 404);

        DB::table($config['table'])
            ->where($config['primary'], $id)
            ->where('pegawai_id', $pegawai->id_pegawai)
            ->delete();

        // Hapus file khusus tab Dokumen
        if (
            $jenis === 'dokumen' &&
            !empty($riwayat->nama_dokumen)
        ) {
            $this->hapusFileDokumen($riwayat->nama_dokumen);
        }

        // Hapus file riwayat lainnya
        elseif (
            $config['upload'] &&
            !empty($riwayat->dokumen) &&
            Storage::disk('public')->exists($riwayat->dokumen)
        ) {
            Storage::disk('public')->delete($riwayat->dokumen);
        }

        return back()->with(
            'success',
            'Riwayat berhasil dihapus.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN FILE DOKUMEN
    |--------------------------------------------------------------------------
    */

    private function simpanFileDokumen($file): string
    {
        // Membuat nama file unik
        $namaFile = $file->hashName();

        // Simpan ke storage/app/public/dokumen/
        $file->storeAs(
            'dokumen',
            $namaFile,
            'public'
        );

        // Kembalikan nama file saja untuk database
        return $namaFile;
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS FILE DOKUMEN
    |--------------------------------------------------------------------------
    */

    private function hapusFileDokumen(?string $namaFile): void
    {
        if (empty($namaFile)) {
            return;
        }

        // Pastikan hanya nama file, bukan path lain
        $namaFile = basename($namaFile);

        $path = 'dokumen/' . $namaFile;

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CEK JENIS PEGAWAI DOSEN
    |--------------------------------------------------------------------------
    */

    private function isDosen(Pegawai $pegawai): bool
    {
        return in_array($pegawai->jenis_pegawai, [
            'DOSEN TETAP',
            'DOSEN TIDAK TETAP',
        ], true);
    }

    private function authorizeRiwayat(
        Pegawai $pegawai,
        string $jenis
    ): void {
        if ($jenis === 'serdos') {
            abort_unless(
                $this->isDosen($pegawai),
                403,
                'Riwayat Serdos hanya dapat diakses oleh dosen.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | KONFIGURASI RIWAYAT
    |--------------------------------------------------------------------------
    */

    private function riwayatConfig(string $jenis): array
    {
        $configs = [

            'pendidikan' => [
                'table' => 'ryt_pendidikan',
                'primary' => 'id_ryt_pendidikan',
                'upload' => true,
                'rules' => [
                    'pendidikan_id' => ['required', 'integer'],
                    'nama_sekolah' => ['required', 'string', 'max:100'],
                    'jurusan' => ['required', 'string', 'max:100'],
                    'nim' => ['required', 'string', 'max:25'],
                    'tahun_masuk' => ['required', 'digits:4'],
                    'tahun_lulus' => ['required', 'digits:4'],
                    'nomor_ijazah' => ['required', 'string', 'max:100'],
                    'dokumen' => [
                        'nullable',
                        'file',
                        'mimes:pdf,jpg,jpeg,png',
                        'max:5120',
                    ],
                ],
            ],

            'kepangkatan' => [
                'table' => 'ryt_kepangkatan',
                'primary' => 'id_ryt_kepangkatan',
                'upload' => true,
                'rules' => [
                    'pangkat_id' => ['required', 'integer'],
                    'no_sk' => ['required', 'string', 'max:100'],
                    'tgl_sk' => ['required', 'date'],
                    'tmt_sk' => ['required', 'date'],
                    'lama_tahun' => ['required', 'integer', 'min:0'],
                    'lama_bulan' => [
                        'required',
                        'integer',
                        'min:0',
                        'max:11',
                    ],
                    'dokumen' => [
                        'nullable',
                        'file',
                        'mimes:pdf,jpg,jpeg,png',
                        'max:5120',
                    ],
                ],
            ],

            'fungsional' => [
                'table' => 'ryt_fungsional',
                'primary' => 'id_ryt_fungsional',
                'upload' => true,
                'rules' => [
                    'fungsional_id' => ['required', 'integer'],
                    'skor' => ['nullable', 'integer'],
                    'no_sk' => ['required', 'string', 'max:100'],
                    'tmt_sk' => ['required', 'date'],
                    'dokumen' => [
                        'nullable',
                        'file',
                        'mimes:pdf,jpg,jpeg,png',
                        'max:5120',
                    ],
                ],
            ],

            'struktural' => [
                'table' => 'ryt_struktural',
                'primary' => 'id_ryt_struktural',
                'upload' => true,
                'rules' => [
                    'struktural_id' => ['required', 'integer'],
                    'penempatan_id' => ['required', 'integer'],
                    'no_sk' => ['required', 'string', 'max:100'],
                    'tmt_sk' => ['required', 'date'],
                    'dokumen' => [
                        'nullable',
                        'file',
                        'mimes:pdf,jpg,jpeg,png',
                        'max:5120',
                    ],
                ],
            ],

            'penempatan' => [
                'table' => 'ryt_penempatan',
                'primary' => 'id_ryt_penempatan',
                'upload' => true,
                'rules' => [
                    'penempatan_id' => ['required', 'integer'],
                    'bagian' => ['required', 'string', 'max:100'],
                    'no_sk' => ['required', 'string', 'max:100'],
                    'tgl_sk' => ['required', 'date'],
                    'is_active' => ['required', 'boolean'],
                    'dokumen' => [
                        'nullable',
                        'file',
                        'mimes:pdf,jpg,jpeg,png',
                        'max:5120',
                    ],
                ],
            ],

            // Dokumen pegawai
            // File disimpan di storage/app/public/dokumen/
            // Database hanya menyimpan nama file
            'dokumen' => [
                'table' => 'ryt_dokumen',
                'primary' => 'id_ryt_dokumen',
                'upload' => true,
                'rules' => [
                    'dokumen_id' => ['required', 'integer'],
                    'nama_dokumen' => [
                        'nullable',
                        'file',
                        'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx',
                        'max:5120',
                    ],
                    'keterangan' => ['nullable', 'string', 'max:255'],
                ],
            ],

            'serdos' => [
                'table' => 'serdos',
                'primary' => 'id_serdos',
                'upload' => false,
                'rules' => [
                    'tahun' => ['required', 'integer', 'digits:4'],
                    'sk_serdos' => ['required', 'string'],
                    'tunjangan' => ['nullable', 'string', 'max:12'],
                    'status' => [
                        'required',
                        Rule::in(['Aktif', 'Tidak Aktif']),
                    ],
                ],
            ],
        ];

        abort_unless(isset($configs[$jenis]), 404);

        return $configs[$jenis];
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS PEGAWAI
    |--------------------------------------------------------------------------
    */

    public function destroy(Pegawai $pegawai)
    {
        $pegawaiId = $pegawai->id_pegawai;
        $fotoPegawai = $pegawai->foto;

        $fileDokumen = [];

        // File riwayat selain tab Dokumen
        $tabelDokumen = [
            'ryt_pendidikan',
            'ryt_kepangkatan',
            'ryt_fungsional',
            'ryt_struktural',
            'ryt_penempatan',
        ];

        foreach ($tabelDokumen as $table) {
            $files = DB::table($table)
                ->where('pegawai_id', $pegawaiId)
                ->whereNotNull('dokumen')
                ->pluck('dokumen');

            foreach ($files as $file) {
                if (!empty($file)) {
                    $fileDokumen[] = $file;
                }
            }
        }

        // File tab Dokumen
        $fileRiwayatDokumen = DB::table('ryt_dokumen')
            ->where('pegawai_id', $pegawaiId)
            ->whereNotNull('nama_dokumen')
            ->pluck('nama_dokumen')
            ->filter()
            ->all();

        // Hapus data database dalam transaksi
        DB::transaction(function () use ($pegawai, $pegawaiId) {
            $tables = [
                'ryt_pendidikan',
                'ryt_kepangkatan',
                'ryt_fungsional',
                'ryt_struktural',
                'ryt_penempatan',
                'ryt_dokumen',
                'serdos',
            ];

            foreach ($tables as $table) {
                DB::table($table)
                    ->where('pegawai_id', $pegawaiId)
                    ->delete();
            }

            $pegawai->delete();
        });

        // Hapus foto dan file riwayat dari storage public
        $filesToDelete = array_merge(
            $fileDokumen,
            [$fotoPegawai]
        );

        foreach (array_unique(array_filter($filesToDelete)) as $file) {
            if (Storage::disk('public')->exists($file)) {
                Storage::disk('public')->delete($file);
            }
        }

        // Hapus file tab Dokumen dari storage/app/public/dokumen/
        foreach (array_unique($fileRiwayatDokumen) as $file) {
            $this->hapusFileDokumen($file);
        }

        return redirect()
            ->route('pegawai.index')
            ->with(
                'success',
                'Data pegawai dan seluruh riwayatnya berhasil dihapus.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI DATA PEGAWAI
    |--------------------------------------------------------------------------
    */

    private function validationRules(bool $isCreate = true): array
    {
        return [
            'foto' => $isCreate
                ? ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048']
                : ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],

            'nama' => ['required', 'string', 'max:100'],
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:50'],
            'tmp_lahir' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date'],
            'ibu_kandung' => ['required', 'string', 'max:100'],

            'jk' => [
                'required',
                Rule::in(['Laki-laki', 'Perempuan']),
            ],

            'warganegara' => ['required', 'string', 'max:100'],

            'agama_id' => [
                'required',
                'exists:ref_agama,id_agama',
            ],

            'nik' => ['required', 'string', 'size:16'],
            'alamat' => ['required', 'string'],
            'kabupaten' => ['required', 'string', 'max:100'],

            'status_pegawai' => [
                'required',
                Rule::in(['NON PNS', 'PNS']),
            ],

            'kepegawaian' => [
                'required',
                Rule::in([
                    'KONTRAK',
                    'CALON PEGAWAI',
                    'PEGAWAI TETAP',
                ]),
            ],

            'jenis_pegawai' => [
                'required',
                Rule::in([
                    'TENDIK',
                    'DOSEN TETAP',
                    'TENAGA PENUNJANG',
                    'DOSEN TIDAK TETAP',
                ]),
            ],

            'nipy' => ['nullable', 'string', 'max:50'],
            'nidn' => ['nullable', 'string', 'max:12'],
            'tahun_masuk' => ['required', 'digits:4'],

            'disabilitas' => [
                'required',
                Rule::in([
                    'NON DISABILITAS',
                    'DISABILITAS',
                ]),
            ],

            'perkawinan' => [
                'required',
                Rule::in(['Lajang', 'Kawin']),
            ],

            'is_active' => ['required', 'boolean'],
            'is_dosen' => ['required', 'boolean'],
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL PEGAWAI BESERTA RIWAYAT
    |--------------------------------------------------------------------------
    */

    public function detail($id)
    {
        $pegawai = Pegawai::with('agama')
            ->where('id_pegawai', $id)
            ->firstOrFail();

        // Pendidikan terbaru
        $pendidikan = DB::table('ryt_pendidikan as rp')
            ->leftJoin(
                'ref_pendidikan as ref',
                'rp.pendidikan_id',
                '=',
                'ref.id_pendidikan'
            )
            ->where('rp.pegawai_id', $id)
            ->select(
                'rp.*',
                'ref.pendidikan as nama_pendidikan',
                'ref.jenjang as jenjang_pendidikan'
            )
            ->orderByDesc('rp.id_ryt_pendidikan')
            ->get();

        // Kepangkatan terbaru
        $kepangkatan = DB::table('ryt_kepangkatan as rk')
            ->leftJoin(
                'ref_kepangkatan as ref',
                'rk.pangkat_id',
                '=',
                'ref.id_pangkat'
            )
            ->where('rk.pegawai_id', $id)
            ->select(
                'rk.*',
                'ref.pangkat as nama_pangkat'
            )
            ->orderByDesc('rk.id_ryt_kepangkatan')
            ->get();

        // Fungsional
        $fungsional = DB::table('ryt_fungsional as rf')
            ->leftJoin(
                'ref_fungsional as ref',
                'rf.fungsional_id',
                '=',
                'ref.id_fungsional'
            )
            ->where('rf.pegawai_id', $id)
            ->select(
                'rf.*',
                'ref.fungsional as nama_fungsional'
            )
            ->orderByDesc('rf.id_ryt_fungsional')
            ->get();

        // Struktural
        $struktural = DB::table('ryt_struktural as rs')
            ->leftJoin(
                'ref_struktural as ref',
                'rs.struktural_id',
                '=',
                'ref.id_struktural'
            )
            ->leftJoin(
                'ref_penempatan as rp',
                'rs.penempatan_id',
                '=',
                'rp.id_penempatan'
            )
            ->where('rs.pegawai_id', $id)
            ->select(
                'rs.*',
                'ref.struktural as nama_struktural',
                'rp.penempatan as nama_penempatan'
            )
            ->orderByDesc('rs.id_ryt_struktural')
            ->get();

        // Penempatan
        $penempatan = DB::table('ryt_penempatan as rp')
            ->leftJoin(
                'ref_penempatan as ref',
                'rp.penempatan_id',
                '=',
                'ref.id_penempatan'
            )
            ->where('rp.pegawai_id', $id)
            ->select(
                'rp.*',
                'ref.penempatan as nama_penempatan',
                'ref.keterangan as keterangan_penempatan'
            )
            ->orderByDesc('rp.id_ryt_penempatan')
            ->get();

        // Dokumen
        $dokumen = DB::table('ryt_dokumen as rd')
            ->leftJoin(
                'ref_dokumen as ref',
                'rd.dokumen_id',
                '=',
                'ref.id_dokumen'
            )
            ->where('rd.pegawai_id', $id)
            ->select(
                'rd.*',
                'ref.dokumen as jenis_dokumen'
            )
            ->orderByDesc('rd.id_ryt_dokumen')
            ->get();

        // Serdos khusus dosen
        $serdos = $this->isDosen($pegawai)
            ? DB::table('serdos')
                ->where('pegawai_id', $id)
                ->orderByDesc('tahun')
                ->orderByDesc('id_serdos')
                ->get()
            : collect();

        $riwayat = [
            'pendidikan' => $pendidikan,
            'kepangkatan' => $kepangkatan,
            'fungsional' => $fungsional,
            'struktural' => $struktural,
            'penempatan' => $penempatan,
            'dokumen' => $dokumen,
            'serdos' => $serdos,
        ];

        // Ringkasan data terakhir untuk header Detail Pegawai
        $terakhir = [
            'penempatan' => $penempatan->first()->bagian ?? '-',

            'pangkat' => $kepangkatan->first()->nama_pangkat ?? '-',

            'pendidikan' => (
                $pendidikan->first()->jenjang_pendidikan
                ?? $pendidikan->first()->nama_pendidikan
                ?? $pendidikan->first()->nama_sekolah
                ?? '-'
            ),
        ];

        return response()->json([
            'pegawai' => $pegawai,
            'riwayat' => $riwayat,
            'terakhir' => $terakhir,
        ]);
    }
}
