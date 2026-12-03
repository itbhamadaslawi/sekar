<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

class InfografisController extends Controller
{
    /**
     * DASHBOARD INFOGRAFIS KEPEGAWAIAN
     */
    public function index()
    {
        // =====================================================
        // 1. RINGKASAN PEGAWAI
        // =====================================================

        $pegawai = DB::table('pegawai');

        $totalPegawai = (clone $pegawai)->count();

        $pegawaiAktif = (clone $pegawai)
            ->where('is_active', 1)
            ->count();

        $pegawaiNonaktif = (clone $pegawai)
            ->where('is_active', 0)
            ->count();

        $totalDosen = (clone $pegawai)
            ->where('is_dosen', 1)
            ->count();

        $totalTendik = (clone $pegawai)
            ->where('jenis_pegawai', 'Tendik')
            ->count();

        $totalTenagaPenunjang = (clone $pegawai)
            ->where('jenis_pegawai', 'Tenaga Penunjang')
            ->count();

        $totalBelumDiketahui = (clone $pegawai)
            ->whereNull('jenis_pegawai')
            ->count();

        // =====================================================
        // 2. HELPER GRAFIK DARI TABEL
        // =====================================================

        $groupData = function (
            string $table,
            string $column,
            ?string $labelColumn = null
        ) {
            if (
                !Schema::hasTable($table) ||
                !Schema::hasColumn($table, $column)
            ) {
                return collect();
            }

            return DB::table($table)
                ->selectRaw(
                    "`{$column}` as label, COUNT(*) as total"
                )
                ->groupBy($column)
                ->orderByDesc('total')
                ->get()
                ->map(function ($item) {
                    return [
                        'label' => $item->label !== null &&
                            $item->label !== ''
                                ? (string) $item->label
                                : 'Tidak diisi',
                        'total' => (int) $item->total,
                    ];
                });
        };

        // =====================================================
        // 3. PROFIL PEGAWAI
        // =====================================================

        $jenisKelamin = $groupData(
            'pegawai',
            'jk'
        );

        $jenisPegawai = $groupData(
            'pegawai',
            'jenis_pegawai'
        );

        $statusPegawai = $groupData(
            'pegawai',
            'status_pegawai'
        );

        $kepegawaian = $groupData(
            'pegawai',
            'kepegawaian'
        );

        $agama = DB::table('pegawai as p')
            ->leftJoin(
                'ref_agama as r',
                'p.agama_id',
                '=',
                'r.id_agama'
            )
            ->selectRaw("
                COALESCE(NULLIF(r.agama, ''), 'Tidak diisi') as label,
                COUNT(*) as total
            ")
            ->groupBy('r.id_agama', 'r.agama')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->label,
                'total' => (int) $item->total,
            ]);

        $perkawinan = $groupData(
            'pegawai',
            'perkawinan'
        );

        $warganegara = $groupData(
            'pegawai',
            'warganegara'
        );

        $disabilitas = $groupData(
            'pegawai',
            'disabilitas'
        );

        // =====================================================
        // 4. PENDIDIKAN
        // =====================================================

        $pendidikan = DB::table('ryt_pendidikan as rp')
            ->leftJoin(
                'ref_pendidikan as r',
                'rp.pendidikan_id',
                '=',
                'r.id_pendidikan'
            )
            ->selectRaw("
                COALESCE(NULLIF(r.jenjang, ''), 'Tidak diketahui') as label,
                COUNT(*) as total
            ")
            ->groupBy('r.jenjang')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->label,
                'total' => (int) $item->total,
            ]);

        $pendidikanDetail = DB::table('ryt_pendidikan as rp')
            ->leftJoin(
                'ref_pendidikan as r',
                'rp.pendidikan_id',
                '=',
                'r.id_pendidikan'
            )
            ->selectRaw("
                COALESCE(NULLIF(r.pendidikan, ''), 'Tidak diketahui') as label,
                COUNT(*) as total
            ")
            ->groupBy('r.pendidikan')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->label,
                'total' => (int) $item->total,
            ]);

        // =====================================================
        // 5. KEPANGKATAN
        // =====================================================

        $kepangkatan = DB::table('ryt_kepangkatan as rk')
            ->leftJoin(
                'ref_kepangkatan as r',
                'rk.pangkat_id',
                '=',
                'r.id_pangkat'
            )
            ->selectRaw("
                COALESCE(NULLIF(r.pangkat, ''), 'Tidak diketahui') as label,
                COUNT(*) as total
            ")
            ->groupBy('r.pangkat')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->label,
                'total' => (int) $item->total,
            ]);

        // =====================================================
        // 6. JABATAN FUNGSIONAL
        // =====================================================

        $fungsional = DB::table('ryt_fungsional as rf')
            ->leftJoin(
                'ref_fungsional as r',
                'rf.fungsional_id',
                '=',
                'r.id_fungsional'
            )
            ->selectRaw("
                COALESCE(NULLIF(r.fungsional, ''), 'Tidak diketahui') as label,
                COUNT(*) as total
            ")
            ->groupBy('r.fungsional')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->label,
                'total' => (int) $item->total,
            ]);

        // =====================================================
        // 7. JABATAN STRUKTURAL
        // =====================================================

        $struktural = DB::table('ryt_struktural as rs')
            ->leftJoin(
                'ref_struktural as r',
                'rs.struktural_id',
                '=',
                'r.id_struktural'
            )
            ->selectRaw("
                COALESCE(NULLIF(r.struktural, ''), 'Tidak diketahui') as label,
                COUNT(*) as total
            ")
            ->groupBy('r.struktural')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->label,
                'total' => (int) $item->total,
            ]);

        // =====================================================
        // 8. PENEMPATAN
        // =====================================================

        $penempatan = DB::table('ryt_penempatan as rp')
            ->leftJoin(
                'ref_penempatan as r',
                'rp.penempatan_id',
                '=',
                'r.id_penempatan'
            )
            ->selectRaw("
                COALESCE(NULLIF(r.penempatan, ''), 'Tidak diketahui') as label,
                COUNT(*) as total
            ")
            ->groupBy('r.penempatan')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->label,
                'total' => (int) $item->total,
            ]);

        // =====================================================
        // 9. JUMLAH RIWAYAT DAN DOKUMEN
        // =====================================================

        $jumlahRiwayat = [
            'pendidikan' => Schema::hasTable('ryt_pendidikan')
                ? DB::table('ryt_pendidikan')->count()
                : 0,

            'kepangkatan' => Schema::hasTable('ryt_kepangkatan')
                ? DB::table('ryt_kepangkatan')->count()
                : 0,

            'fungsional' => Schema::hasTable('ryt_fungsional')
                ? DB::table('ryt_fungsional')->count()
                : 0,

            'struktural' => Schema::hasTable('ryt_struktural')
                ? DB::table('ryt_struktural')->count()
                : 0,

            'penempatan' => Schema::hasTable('ryt_penempatan')
                ? DB::table('ryt_penempatan')->count()
                : 0,

            'dokumen' => Schema::hasTable('ryt_dokumen')
                ? DB::table('ryt_dokumen')->count()
                : 0,
        ];

        $totalRiwayat = array_sum($jumlahRiwayat);

        // =====================================================
        // 10. TREN TAHUN MASUK
        // =====================================================

        $tahunMasuk = DB::table('pegawai')
            ->whereNotNull('tahun_masuk')
            ->where('tahun_masuk', '>', 0)
            ->selectRaw("
                tahun_masuk as label,
                COUNT(*) as total
            ")
            ->groupBy('tahun_masuk')
            ->orderBy('tahun_masuk')
            ->get()
            ->map(fn ($item) => [
                'label' => (string) $item->label,
                'total' => (int) $item->total,
            ]);

        // =====================================================
        // 11. RINGKASAN DOKUMEN PER JENIS
        // =====================================================

        $dokumen = DB::table('ryt_dokumen as rd')
            ->leftJoin(
                'ref_dokumen as r',
                'rd.dokumen_id',
                '=',
                'r.id_dokumen'
            )
            ->selectRaw("
                COALESCE(NULLIF(r.dokumen, ''), 'Tidak diketahui') as label,
                COUNT(*) as total
            ")
            ->groupBy('r.dokumen')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->label,
                'total' => (int) $item->total,
            ]);

        // =====================================================
        // 12. DATA PEGAWAI TERBARU
        // =====================================================

        $pegawaiTerbaru = DB::table('pegawai')
            ->select(
                'id_pegawai',
                'nama',
                'gelar_depan',
                'gelar_belakang',
                'jenis_pegawai',
                'status_pegawai',
                'kepegawaian',
                'tahun_masuk',
                'is_active'
            )
            ->orderByDesc('id_pegawai')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                $item->nama_lengkap = trim(
                    ($item->gelar_depan ? $item->gelar_depan . ' ' : '') .
                    $item->nama .
                    ($item->gelar_belakang ? ', ' . $item->gelar_belakang : '')
                );

                return $item;
            });

        // =====================================================
        // 13. DATA LENGKAP UNTUK LAPORAN
        // =====================================================

        $rekapPegawai = DB::table('pegawai')
            ->select(
                'id_pegawai',
                'nama',
                'gelar_depan',
                'gelar_belakang',
                'jk',
                'tmp_lahir',
                'tgl_lahir',
                'nik',
                'nipy',
                'nidn',
                'jenis_pegawai',
                'status_pegawai',
                'kepegawaian',
                'tahun_masuk',
                'is_active'
            )
            ->orderBy('nama')
            ->get()
            ->map(function ($item) {
                $item->nama_lengkap = trim(
                    ($item->gelar_depan ? $item->gelar_depan . ' ' : '') .
                    $item->nama .
                    ($item->gelar_belakang ? ', ' . $item->gelar_belakang : '')
                );

                return $item;
            });

        // =====================================================
        // 14. DATA UNTUK HALAMAN INFOGRAFIS
        // =====================================================

        return inertia('Infografis/Index', [

            'ringkasan' => [
                'total_pegawai' => $totalPegawai,
                'pegawai_aktif' => $pegawaiAktif,
                'pegawai_nonaktif' => $pegawaiNonaktif,
                'dosen' => $totalDosen,
                'tendik' => $totalTendik,
                'tenaga_penunjang' => $totalTenagaPenunjang,
                'belum_diketahui' => $totalBelumDiketahui,
                'total_riwayat' => $totalRiwayat,
                'total_dokumen' => $jumlahRiwayat['dokumen'],
            ],

            'grafik' => [
                'jenis_kelamin' => $jenisKelamin,
                'jenis_pegawai' => $jenisPegawai,
                'status_pegawai' => $statusPegawai,
                'kepegawaian' => $kepegawaian,
                'agama' => $agama,
                'pendidikan' => $pendidikan,
                'pendidikan_detail' => $pendidikanDetail,
                'kepangkatan' => $kepangkatan,
                'fungsional' => $fungsional,
                'struktural' => $struktural,
                'penempatan' => $penempatan,
                'tahun_masuk' => $tahunMasuk,
                'perkawinan' => $perkawinan,
                'warganegara' => $warganegara,
                'disabilitas' => $disabilitas,
                'dokumen' => $dokumen,
            ],

            'jumlahRiwayat' => $jumlahRiwayat,

            'pegawaiTerbaru' => $pegawaiTerbaru,

            'rekapPegawai' => $rekapPegawai,

            'tanggalLaporan' => now()
                ->timezone(config('app.timezone'))
                ->translatedFormat('d F Y'),

        ]);
    }
}
