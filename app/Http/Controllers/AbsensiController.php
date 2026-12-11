<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\SettingAbsensi;
use App\Models\SsoAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class AbsensiController extends Controller
{
    /**
     * Menampilkan halaman presensi.
     *
     * User hanya melihat presensi miliknya sendiri.
     * Admin dan superadmin tetap melihat seluruh data.
     */

public function index(Request $request)
{
    $user = auth()->user();

    /*
    |--------------------------------------------------------------------------
    | PRESENSI USER
    |--------------------------------------------------------------------------
    */
    if ($user && $user->hasRole('user')) {

        $ssoAccount = SsoAccount::query()
            ->where('id_pegawai', $user->id_pegawai)
            ->whereNotNull('kode_absensi')
            ->first();

        $kodeAbsensi = $ssoAccount
            ? trim((string) $ssoAccount->kode_absensi)
            : null;

        // Query utama presensi milik user.
        $query = Absensi::query();

        if ($kodeAbsensi) {
            $query->where('kode', $kodeAbsensi);
        } else {
            $query->whereRaw('1 = 0');
        }

        // Filter tanggal tertentu.
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal_rekam', $request->tanggal);
        }

        // Filter rentang tanggal.
        if ($request->filled('tanggal_mulai')) {
            $query->whereDate(
                'tanggal_rekam',
                '>=',
                $request->tanggal_mulai
            );
        }

        if ($request->filled('tanggal_akhir')) {
            $query->whereDate(
                'tanggal_rekam',
                '<=',
                $request->tanggal_akhir
            );
        }

        $query->orderByDesc('tanggal_rekam');

        $perPage = (int) $request->input('per_page', 10);

        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $absensi = $query->paginate($perPage)->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | SUMMARY PRESENSI USER
        |--------------------------------------------------------------------------
        */

        $summaryQuery = Absensi::query();

        if ($kodeAbsensi) {
            $summaryQuery->where('kode', $kodeAbsensi);
        } else {
            $summaryQuery->whereRaw('1 = 0');
        }

        // Mengikuti filter tanggal yang sedang digunakan.
        if ($request->filled('tanggal')) {
            $summaryQuery->whereDate(
                'tanggal_rekam',
                $request->tanggal
            );
        }

        if ($request->filled('tanggal_mulai')) {
            $summaryQuery->whereDate(
                'tanggal_rekam',
                '>=',
                $request->tanggal_mulai
            );
        }

        if ($request->filled('tanggal_akhir')) {
            $summaryQuery->whereDate(
                'tanggal_rekam',
                '<=',
                $request->tanggal_akhir
            );
        }

        $summary = [
            // Total hari presensi.
            'total' => (clone $summaryQuery)->count(),

            // Total rekaman sesuai kolom rekam_waktu.
            'total_rekaman' => (clone $summaryQuery)
                ->sum('rekam_waktu'),

            // Hari dengan rekaman masuk dan pulang berbeda.
            'hari_lengkap' => (clone $summaryQuery)
                ->whereNotNull('waktu_terlama')
                ->whereNotNull('waktu_terbaru')
                ->whereColumn(
                    'waktu_terlama',
                    '!=',
                    'waktu_terbaru'
                )
                ->count(),

            // Tanggal presensi terakhir.
            'tanggal_terakhir' => (clone $summaryQuery)
                ->max('tanggal_rekam'),
        ];

        return Inertia::render('Presensi/UserIndex', [
            'absensi' => $absensi,
            'summary' => $summary,
            'filters' => [
                'tanggal' => $request->tanggal ?? '',
                'tanggal_mulai' => $request->tanggal_mulai ?? '',
                'tanggal_akhir' => $request->tanggal_akhir ?? '',
                'per_page' => $perPage,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PRESENSI ADMIN DAN SUPERADMIN
    |--------------------------------------------------------------------------
    */

    $query = Absensi::query();

    if ($request->filled('search')) {
        $search = trim($request->search);

        $query->where(function ($q) use ($search) {
            $q->where('kode', 'like', "%{$search}%")
                ->orWhere('nama', 'like', "%{$search}%")
                ->orWhere('nama_belakang', 'like', "%{$search}%");
        });
    }

    if ($request->filled('departemen')) {
        $query->where('nama_departemen', $request->departemen);
    }

    if ($request->filled('tanggal_mulai')) {
        $query->whereDate(
            'tanggal_rekam',
            '>=',
            $request->tanggal_mulai
        );
    }

    if ($request->filled('tanggal_akhir')) {
        $query->whereDate(
            'tanggal_rekam',
            '<=',
            $request->tanggal_akhir
        );
    }

    if (
        !$request->filled('tanggal_mulai') &&
        !$request->filled('tanggal_akhir') &&
        $request->filled('tanggal')
    ) {
        $query->whereDate(
            'tanggal_rekam',
            $request->tanggal
        );
    }

    $query->orderByDesc('tanggal_rekam')
        ->orderByRaw('CAST(kode AS UNSIGNED) ASC');

    $perPage = (int) $request->input('per_page', 10);

    if (!in_array($perPage, [10, 25, 50, 100, 1000])) {
        $perPage = 10;
    }

    $absensi = $query->paginate($perPage)->withQueryString();

    $summary = [
        'total' => Absensi::count(),

        'dosen' => Absensi::where(
            'nama_departemen',
            'DOSEN'
        )->count(),

        'tendik' => Absensi::where(
            'nama_departemen',
            'TENDIK'
        )->count(),

        'total_rekaman' => Absensi::sum('rekam_waktu'),

        'tanggal_terakhir' => Absensi::max('tanggal_rekam'),
    ];

    return Inertia::render('Absensi/Index', [
        'absensi' => $absensi,
        'summary' => $summary,

        'filters' => [
            'search' => $request->search ?? '',
            'departemen' => $request->departemen ?? '',
            'tanggal' => $request->tanggal ?? '',
            'tanggal_mulai' => $request->tanggal_mulai ?? '',
            'tanggal_akhir' => $request->tanggal_akhir ?? '',
            'per_page' => $perPage,
        ],

        'departemen' => Absensi::query()
            ->whereNotNull('nama_departemen')
            ->where('nama_departemen', '!=', '')
            ->distinct()
            ->orderBy('nama_departemen')
            ->pluck('nama_departemen'),
    ]);
}

    /**
     * Memperbarui satu data absensi.
     */
    public function update(Request $request, Absensi $absensi)
    {
        $validated = $request->validate([
            'rekam_waktu' => ['required', 'integer', 'min:0'],
            'waktu_terlama' => ['nullable', 'string', 'max:255'],
            'waktu_terbaru' => ['nullable', 'string', 'max:255'],
            'waktu_pukulan' => ['nullable', 'string', 'max:10000'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        $absensi->update($validated);

        return back()->with('success', 'Data presensi berhasil diperbarui.');
    }

    /**
     * Menampilkan preview laporan presensi.
     */
    public function exportPage(Request $request)
    {
        $request->validate([
            'jenis_laporan' => 'nullable|in:struktural_tendik,non_struktural',
            'tanggal_mulai' => 'required_with:jenis_laporan|nullable|date',
            'tanggal_selesai' => 'required_with:jenis_laporan|nullable|date|after_or_equal:tanggal_mulai',
        ]);

        $jenisLaporan = $request->jenis_laporan;
        $tanggalMulai = $request->tanggal_mulai;
        $tanggalSelesai = $request->tanggal_selesai;

        $generated = $jenisLaporan && $tanggalMulai && $tanggalSelesai;

        $laporan = [];

        if ($generated) {
            $dataAbsensi = Absensi::query()
                ->whereDate('tanggal_rekam', '>=', $tanggalMulai)
                ->whereDate('tanggal_rekam', '<=', $tanggalSelesai)
                ->orderBy('tanggal_rekam')
                ->orderBy('nama')
                ->get();

            $daftarTanggal = $dataAbsensi
                ->pluck('tanggal_rekam')
                ->map(fn ($tanggal) => Carbon::parse($tanggal)->toDateString())
                ->unique()
                ->filter(fn ($tanggal) => Carbon::parse($tanggal)->isWeekday())
                ->sort()
                ->values();

            $pengaturanStruktural = SettingAbsensi::query()
                ->pluck('is_struktural', 'kode');

            $formatTanggal = function ($tanggal) {
                return Carbon::parse($tanggal)
                    ->locale('id')
                    ->translatedFormat('d F Y');
            };

            $formatJam = function ($jam) {
                if (!$jam) {
                    return null;
                }

                try {
                    return Carbon::parse($jam)->format('H:i:s');
                } catch (\Throwable $e) {
                    return null;
                }
            };

            $formatDurasi = function ($detik) {
                if ($detik === null) {
                    return null;
                }

                $detik = max(0, (int) $detik);

                $jam = floor($detik / 3600);
                $menit = floor(($detik % 3600) / 60);
                $sisaDetik = $detik % 60;

                return sprintf('%02d:%02d:%02d', $jam, $menit, $sisaDetik);
            };

            $hitungJamKerja = function (
                $jamMasuk,
                $jamPulang,
                $targetMenit,
                $hitungKeterlambatan = true
            ) use ($formatDurasi) {
                $hasilKosong = [
                    'total_jam_kerja' => null,
                    'total_detik' => null,
                    'keterlambatan' => null,
                    'kekurangan_jam_kerja' => null,
                    'status' => 'Kurang',
                    'status_jam_kerja' => 'Kurang',
                ];

                if (!$jamMasuk && !$jamPulang) {
                    return $hasilKosong;
                }

                if (!$jamMasuk || !$jamPulang) {
                    return [
                        'total_jam_kerja' => null,
                        'total_detik' => null,
                        'keterlambatan' => null,
                        'kekurangan_jam_kerja' => null,
                        'status' => 'Memenuhi',
                        'status_jam_kerja' => 'Memenuhi',
                    ];
                }

                try {
                    $masuk = Carbon::parse($jamMasuk);
                    $pulang = Carbon::parse($jamPulang);

                    $detikMasuk =
                        ($masuk->hour * 3600) +
                        ($masuk->minute * 60) +
                        $masuk->second;

                    $detikPulang =
                        ($pulang->hour * 3600) +
                        ($pulang->minute * 60) +
                        $pulang->second;

                    if (abs($detikPulang - $detikMasuk) <= 60) {
                        return [
                            'total_jam_kerja' => null,
                            'total_detik' => null,
                            'keterlambatan' => null,
                            'kekurangan_jam_kerja' => null,
                            'status' => 'Memenuhi',
                            'status_jam_kerja' => 'Memenuhi',
                        ];
                    }

                    if ($detikPulang < $detikMasuk) {
                        $detikPulang += 86400;
                    }

                    $totalDetik = $detikPulang - $detikMasuk;
                    $targetDetik = $targetMenit * 60;

                    $terlambatDetik = null;

                    if ($hitungKeterlambatan) {
                        $batasMasuk = 8 * 3600;

                        $terlambatDetik = max(
                            0,
                            $detikMasuk - $batasMasuk
                        );
                    }

                    $kekuranganDetik = max(
                        0,
                        $targetDetik - $totalDetik
                    );

                    $status = $totalDetik >= $targetDetik
                        ? 'Memenuhi'
                        : 'Kurang';

                    return [
                        'total_jam_kerja' => $formatDurasi($totalDetik),
                        'total_detik' => $totalDetik,
                        'keterlambatan' => $terlambatDetik !== null
                            ? $formatDurasi($terlambatDetik)
                            : null,
                        'kekurangan_jam_kerja' => $formatDurasi($kekuranganDetik),
                        'status' => $status,
                        'status_jam_kerja' => $status,
                    ];
                } catch (\Throwable $e) {
                    return $hasilKosong;
                }
            };

            $absensiPerPegawai = $dataAbsensi
                ->groupBy('kode')
                ->map(function ($items) {
                    return $items->groupBy(function ($item) {
                        return Carbon::parse($item->tanggal_rekam)->toDateString();
                    });
                });

            $pegawai = $dataAbsensi
                ->groupBy('kode')
                ->map(fn ($items) => $items->first());

            if ($jenisLaporan === 'struktural_tendik') {
                $kategoriUrutan = [
                    'Dosen Struktural' => 1,
                    'Tendik Struktural' => 2,
                    'Tendik' => 3,
                    'Lainnya' => 4,
                ];

                $daftarPegawai = $pegawai
                    ->filter(function ($item) use ($pengaturanStruktural) {
                        $divisi = strtoupper(trim($item->nama_departemen ?? ''));

                        $isStruktural = (bool) (
                            $pengaturanStruktural[$item->kode] ?? false
                        );

                        if ($divisi === 'DOSEN' && !$isStruktural) {
                            return false;
                        }

                        return true;
                    })
                    ->map(function ($item) use ($pengaturanStruktural) {
                        $divisi = strtoupper(trim($item->nama_departemen ?? ''));

                        $isStruktural = (bool) (
                            $pengaturanStruktural[$item->kode] ?? false
                        );

                        if ($divisi === 'DOSEN' && $isStruktural) {
                            $kategori = 'Dosen Struktural';
                        } elseif ($divisi === 'TENDIK' && $isStruktural) {
                            $kategori = 'Tendik Struktural';
                        } elseif ($divisi === 'TENDIK') {
                            $kategori = 'Tendik';
                        } else {
                            $kategori = 'Lainnya';
                        }

                        $item->kategori_laporan = $kategori;

                        return $item;
                    })
                    ->sort(function ($a, $b) use ($kategoriUrutan) {
                        $urutanA = $kategoriUrutan[$a->kategori_laporan] ?? 99;
                        $urutanB = $kategoriUrutan[$b->kategori_laporan] ?? 99;

                        if ($urutanA !== $urutanB) {
                            return $urutanA <=> $urutanB;
                        }

                        return strcasecmp($a->nama ?? '', $b->nama ?? '');
                    })
                    ->values();

                foreach ($daftarPegawai as $item) {
                    foreach ($daftarTanggal as $tanggal) {
                        $absen = $absensiPerPegawai[$item->kode][$tanggal][0] ?? null;

                        $jamMasuk = $absen
                            ? $formatJam($absen->waktu_terlama)
                            : null;

                        $jamPulang = $absen
                            ? $formatJam($absen->waktu_terbaru)
                            : null;

                        $hasil = $hitungJamKerja(
                            $jamMasuk,
                            $jamPulang,
                            480,
                            true
                        );

                        $laporan[] = [
                            'kode' => $item->kode,
                            'nama' => $item->nama,
                            'divisi' => $item->nama_departemen ?? '-',
                            'nama_departemen' => $item->nama_departemen ?? '-',
                            'kategori' => $item->kategori_laporan,
                            'tanggal' => $tanggal,
                            'tanggal_format' => $formatTanggal($tanggal),
                            'jam_masuk_ketentuan' => '08:00:00',
                            'jam_masuk_aktual' => $jamMasuk,
                            'jam_keluar_ketentuan' => '16:00:00',
                            'jam_keluar_aktual' => $jamPulang,
                            'total_jam_kerja' => $hasil['total_jam_kerja'],
                            'keterlambatan' => $hasil['keterlambatan'],
                            'kekurangan_jam_kerja' => $hasil['kekurangan_jam_kerja'],
                            'status' => $hasil['status'],
                            'status_jam_kerja' => $hasil['status_jam_kerja'],
                            'keterangan' => $absen->keterangan ?? '-',
                            'is_tidak_hadir' => !$absen,
                        ];
                    }
                }
            } elseif ($jenisLaporan === 'non_struktural') {
                $daftarPegawai = $pegawai
                    ->filter(function ($item) use ($pengaturanStruktural) {
                        $divisi = strtoupper(trim($item->nama_departemen ?? ''));

                        $isStruktural = (bool) (
                            $pengaturanStruktural[$item->kode] ?? false
                        );

                        return $divisi === 'DOSEN' && !$isStruktural;
                    })
                    ->sortBy('nama')
                    ->values();

                foreach ($daftarPegawai as $item) {
                    foreach ($daftarTanggal as $tanggal) {
                        $absen = $absensiPerPegawai[$item->kode][$tanggal][0] ?? null;

                        $jamMasuk = $absen
                            ? $formatJam($absen->waktu_terlama)
                            : null;

                        $jamPulang = $absen
                            ? $formatJam($absen->waktu_terbaru)
                            : null;

                        $hasil = $hitungJamKerja(
                            $jamMasuk,
                            $jamPulang,
                            240,
                            false
                        );

                        $laporan[] = [
                            'kode' => $item->kode,
                            'nama' => $item->nama,
                            'divisi' => $item->nama_departemen ?? '-',
                            'nama_departemen' => $item->nama_departemen ?? '-',
                            'tanggal' => $tanggal,
                            'tanggal_format' => $formatTanggal($tanggal),
                            'jam_masuk_ketentuan' => '08:00:00',
                            'jam_masuk' => $jamMasuk,
                            'jam_masuk_aktual' => $jamMasuk,
                            'jam_keluar_ketentuan' => '16:00:00',
                            'jam_keluar' => $jamPulang,
                            'jam_keluar_aktual' => $jamPulang,
                            'total_jam_kerja' => $hasil['total_jam_kerja'],
                            'status' => $hasil['status'],
                            'status_jam_kerja' => $hasil['status_jam_kerja'],
                            'keterangan' => $absen->keterangan ?? '-',
                            'is_tidak_hadir' => !$absen,
                        ];
                    }
                }
            }
        }

        return Inertia::render('Absensi/Export', [
            'filters' => [
                'jenis_laporan' => $jenisLaporan,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
            ],
            'laporan' => $laporan,
            'generated' => $generated,
        ]);
    }

    /**
     * Menghapus satu data absensi.
     */
    public function destroy($id)
    {
        $absensi = Absensi::findOrFail($id);

        $absensi->delete();

        return back()->with('success', 'Data absensi berhasil dihapus.');
    }

    /**
     * Menghapus seluruh data absensi.
     */
    public function destroyAll()
    {
        Absensi::query()->delete();

        return back()->with('success', 'Seluruh data absensi berhasil dihapus.');
    }

    /**
     * Halaman import.
     */
    public function import()
    {
        return Inertia::render('Absensi/Import');
    }

    /**
     * Menyimpan hasil import.
     */
    public function simpanImport(Request $request)
    {
        $request->validate([
            'data' => ['required', 'array', 'min:1', 'max:100'],
        ]);

        $successCount = 0;
        $failedCount = 0;
        $results = [];

        foreach ($request->data as $item) {
            $rowNumber = (int) ($item['row_number'] ?? 0);

            $validator = Validator::make($item, [
                'kode' => ['required', 'string', 'max:50'],
                'nama' => ['required', 'string', 'max:255'],
                'nama_belakang' => ['nullable', 'string', 'max:255'],
                'nama_departemen' => ['nullable', 'string', 'max:100'],
                'tanggal_rekam' => ['required', 'date_format:Y-m-d'],
                'rekam_waktu' => ['required', 'integer', 'min:0'],
                'waktu_terlama' => ['nullable', 'date_format:H:i:s'],
                'waktu_terbaru' => ['nullable', 'date_format:H:i:s'],
                'waktu_pukulan' => ['nullable', 'string'],
            ]);

            if ($validator->fails()) {
                $failedCount++;

                $results[] = [
                    'row_number' => $rowNumber,
                    'status' => 'failed',
                    'message' => $validator->errors()->first(),
                ];

                continue;
            }

            try {
                Absensi::updateOrCreate(
                    [
                        'kode' => $item['kode'],
                        'tanggal_rekam' => $item['tanggal_rekam'],
                    ],
                    [
                        'nama' => $item['nama'],
                        'nama_belakang' => $item['nama_belakang'] ?? null,
                        'nama_departemen' => $item['nama_departemen'] ?? null,
                        'rekam_waktu' => $item['rekam_waktu'],
                        'waktu_terlama' => $item['waktu_terlama'] ?? null,
                        'waktu_terbaru' => $item['waktu_terbaru'] ?? null,
                        'waktu_pukulan' => $item['waktu_pukulan'] ?? null,
                    ]
                );

                $successCount++;

                $results[] = [
                    'row_number' => $rowNumber,
                    'status' => 'success',
                    'message' => 'Berhasil disimpan',
                ];
            } catch (\Throwable $e) {
                Log::error('Import presensi gagal', [
                    'row' => $rowNumber,
                    'kode' => $item['kode'] ?? null,
                    'error' => $e->getMessage(),
                ]);

                $failedCount++;

                $results[] = [
                    'row_number' => $rowNumber,
                    'status' => 'failed',
                    'message' => 'Gagal menyimpan ke database.',
                ];
            }
        }

        return response()->json([
            'success' => true,
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'results' => $results,
        ]);
    }

    /**
     * Halaman pengaturan struktural.
     */
    public function setting(Request $request)
    {
        $search = $request->input('search');
        $jenisPegawai = $request->input('jenis_pegawai');

        $pegawai = Absensi::query()
            ->select([
                'kode',
                'nama',
                'nama_belakang',
                'nama_departemen',
            ])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhere('nama_belakang', 'like', "%{$search}%")
                        ->orWhere('nama_departemen', 'like', "%{$search}%");
                });
            })
            ->when($jenisPegawai, function ($query, $jenisPegawai) {
                $query->where('nama_departemen', $jenisPegawai);
            })
            ->groupBy(
                'kode',
                'nama',
                'nama_belakang',
                'nama_departemen'
            )
            ->orderByRaw('CAST(kode AS UNSIGNED) ASC')
            ->paginate(25)
            ->withQueryString();

        $kodePegawai = $pegawai->getCollection()
            ->pluck('kode')
            ->toArray();

        $setting = SettingAbsensi::whereIn('kode', $kodePegawai)
            ->pluck('is_struktural', 'kode');

        $pegawai->getCollection()->transform(function ($item) use ($setting) {
            $item->is_struktural = (bool) ($setting[$item->kode] ?? false);

            return $item;
        });

        $departemen = Absensi::query()
            ->whereNotNull('nama_departemen')
            ->where('nama_departemen', '!=', '')
            ->distinct()
            ->orderBy('nama_departemen')
            ->pluck('nama_departemen');

        return Inertia::render('Absensi/Setting', [
            'pegawai' => $pegawai,
            'departemen' => $departemen,

            'filters' => [
                'search' => $search,
                'jenis_pegawai' => $jenisPegawai,
            ],

            'summary' => [
                'total' => Absensi::distinct('kode')->count('kode'),
                'struktural' => SettingAbsensi::where('is_struktural', true)->count(),
            ],
        ]);
    }

    /**
     * Menyimpan pengaturan struktural.
     */
    public function updateSetting(Request $request)
    {
        $validated = $request->validate([
            'kode_halaman' => ['required', 'array'],
            'kode_halaman.*' => ['required', 'string'],

            'kode_struktural' => ['nullable', 'array'],
            'kode_struktural.*' => ['required', 'string'],
        ]);

        $kodeHalaman = array_unique($validated['kode_halaman']);

        $kodeStruktural = array_unique(
            $validated['kode_struktural'] ?? []
        );

        $kodeStruktural = array_intersect(
            $kodeStruktural,
            $kodeHalaman
        );

        DB::transaction(function () use ($kodeHalaman, $kodeStruktural) {
            foreach ($kodeHalaman as $kode) {
                SettingAbsensi::updateOrCreate(
                    ['kode' => $kode],
                    [
                        'is_struktural' => in_array(
                            $kode,
                            $kodeStruktural,
                            true
                        ),
                    ]
                );
            }
        });

        return back()->with('success', 'Pengaturan absensi berhasil disimpan.');
    }
}