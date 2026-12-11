<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\RefAgamaController;
use App\Http\Controllers\RefPendidikanController;
use App\Http\Controllers\RefKepangkatanController;
use App\Http\Controllers\RefDokumenController;
use App\Http\Controllers\RefPenempatanController;
use App\Http\Controllers\RefFungsionalController;
use App\Http\Controllers\RefStrukturalController;

use App\Http\Controllers\LogController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\ProgramKerjaController;
use App\Http\Controllers\DokumenKepegawaianController;

use App\Http\Controllers\PegawaiController;

use App\Http\Controllers\InfografisController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\SertifikatController;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\AbsensiController;

use App\Http\Controllers\SsoAccountController;

use App\Http\Controllers\SsoAuthController;

use App\Http\Controllers\DataSayaController;



// Artisan
Route::get('/optimize', function () {
    Artisan::call('optimize:clear');
    return redirect('/');
});

// =====================================================
// STORAGE REDIRECT - LITESPEED
// =====================================================

Route::get('/storage/{path}', function ($path) {
    return redirect('/file/' . $path, 301);
})->where('path', '.*');




// =====================================================
// FILE STORAGE
// =====================================================

Route::get('/file/{path}', function ($path) {

    $basePath = realpath(storage_path('app/public'));
    $file = realpath(storage_path('app/public/' . $path));

    if (
        !$basePath ||
        !$file ||
        !str_starts_with($file, $basePath . DIRECTORY_SEPARATOR) ||
        !is_file($file) ||
        !is_readable($file)
    ) {
        abort(404);
    }

    return response()->file($file, [
        'Content-Disposition' => 'inline; filename="' . basename($file) . '"',
    ]);

})->where('path', '.*');




Route::get('/sso/redirect', [SsoAuthController::class, 'redirect'])
    ->name('sso.redirect');

Route::get('/sso/callback', [SsoAuthController::class, 'callback'])
    ->name('sso.callback');


// =====================================================
// HOME
// =====================================================

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');


// =====================================================
// GUEST
// =====================================================

Route::middleware('guest')->group(function () {

    Route::get('/login', [LoginController::class, 'create'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'store'])
        ->name('login.store');

});


// =====================================================
// AUTHENTICATED
// =====================================================

Route::middleware(['auth', 'active'])->group(function () {

    // =================================================
    // DASHBOARD
    // =================================================

    Route::middleware('permission:dashboard.view')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
    });

    // =================================================
// INFOGRAFIS - SEMUA PENGGUNA BISA AKSES
// =================================================

    Route::get('/infografis', [InfografisController::class, 'index'])
        ->name('infografis.index');


    // =================================================
    // LOGOUT
    // =================================================

    Route::post('/logout', LogoutController::class)
        ->name('logout');



    // pengguna
    Route::middleware(['auth', 'role:user'])->group(function () {
        Route::get('/data-saya', [DataSayaController::class, 'index'])
            ->name('data-saya.index');
    });


    Route::get('/pengumuman', [PengumumanController::class, 'index'])
        ->name('pengumuman.index');

    Route::get('/pengumuman/{pengumuman}', [PengumumanController::class, 'show'])
        ->name('pengumuman.show');
    // =================================================
    // PROFIL
    // =================================================

    Route::prefix('profil')
        ->name('profil.')
        ->group(function () {

            // HALAMAN PROFIL
            Route::get('/', [ProfileController::class, 'index'])
                ->name('index');

            // UPDATE PROFIL
            Route::put('/', [ProfileController::class, 'update'])
                ->name('update');

            // UPDATE PASSWORD (POPUP)
            Route::put('/password', [ProfileController::class, 'updatePassword'])
                ->name('password.update');

        });


    // =================================================
    // REFERENSI
    // =================================================

    Route::prefix('referensi')
        ->name('referensi.')
        ->middleware('permission:referensi.view')
        ->group(function () {

            // AGAMA
            Route::get('/agama', [RefAgamaController::class, 'index'])
                ->name('agama.index');

            Route::post('/agama', [RefAgamaController::class, 'store'])
                ->middleware('permission:referensi.manage')
                ->name('agama.store');

            Route::put('/agama/{id}', [RefAgamaController::class, 'update'])
                ->middleware('permission:referensi.manage')
                ->name('agama.update');

            Route::delete('/agama/{id}', [RefAgamaController::class, 'destroy'])
                ->middleware('permission:referensi.manage')
                ->name('agama.destroy');


            // PENDIDIKAN
            Route::get('/pendidikan', [RefPendidikanController::class, 'index'])
                ->name('pendidikan.index');

            Route::post('/pendidikan', [RefPendidikanController::class, 'store'])
                ->middleware('permission:referensi.manage')
                ->name('pendidikan.store');

            Route::put('/pendidikan/{id}', [RefPendidikanController::class, 'update'])
                ->middleware('permission:referensi.manage')
                ->name('pendidikan.update');

            Route::delete('/pendidikan/{id}', [RefPendidikanController::class, 'destroy'])
                ->middleware('permission:referensi.manage')
                ->name('pendidikan.destroy');


            // KEPANGKATAN
            Route::get('/kepangkatan', [RefKepangkatanController::class, 'index'])
                ->name('kepangkatan.index');

            Route::post('/kepangkatan', [RefKepangkatanController::class, 'store'])
                ->middleware('permission:referensi.manage')
                ->name('kepangkatan.store');

            Route::put('/kepangkatan/{id}', [RefKepangkatanController::class, 'update'])
                ->middleware('permission:referensi.manage')
                ->name('kepangkatan.update');

            Route::delete('/kepangkatan/{id}', [RefKepangkatanController::class, 'destroy'])
                ->middleware('permission:referensi.manage')
                ->name('kepangkatan.destroy');


            // DOKUMEN
            Route::get('/dokumen', [RefDokumenController::class, 'index'])
                ->name('dokumen.index');

            Route::post('/dokumen', [RefDokumenController::class, 'store'])
                ->middleware('permission:referensi.manage')
                ->name('dokumen.store');

            Route::put('/dokumen/{id}', [RefDokumenController::class, 'update'])
                ->middleware('permission:referensi.manage')
                ->name('dokumen.update');

            Route::delete('/dokumen/{id}', [RefDokumenController::class, 'destroy'])
                ->middleware('permission:referensi.manage')
                ->name('dokumen.destroy');


            // PENEMPATAN
            Route::get('/penempatan', [RefPenempatanController::class, 'index'])
                ->name('penempatan.index');

            Route::post('/penempatan', [RefPenempatanController::class, 'store'])
                ->middleware('permission:referensi.manage')
                ->name('penempatan.store');

            Route::put('/penempatan/{id}', [RefPenempatanController::class, 'update'])
                ->middleware('permission:referensi.manage')
                ->name('penempatan.update');

            Route::delete('/penempatan/{id}', [RefPenempatanController::class, 'destroy'])
                ->middleware('permission:referensi.manage')
                ->name('penempatan.destroy');


            // FUNGSIONAL
            Route::get('/fungsional', [RefFungsionalController::class, 'index'])
                ->name('fungsional.index');

            Route::post('/fungsional', [RefFungsionalController::class, 'store'])
                ->middleware('permission:referensi.manage')
                ->name('fungsional.store');

            Route::put('/fungsional/{id}', [RefFungsionalController::class, 'update'])
                ->middleware('permission:referensi.manage')
                ->name('fungsional.update');

            Route::delete('/fungsional/{id}', [RefFungsionalController::class, 'destroy'])
                ->middleware('permission:referensi.manage')
                ->name('fungsional.destroy');


            // STRUKTURAL
            Route::get('/struktural', [RefStrukturalController::class, 'index'])
                ->name('struktural.index');

            Route::post('/struktural', [RefStrukturalController::class, 'store'])
                ->middleware('permission:referensi.manage')
                ->name('struktural.store');

            Route::put('/struktural/{id}', [RefStrukturalController::class, 'update'])
                ->middleware('permission:referensi.manage')
                ->name('struktural.update');

            Route::delete('/struktural/{id}', [RefStrukturalController::class, 'destroy'])
                ->middleware('permission:referensi.manage')
                ->name('struktural.destroy');

        });


    // =================================================
    // PENGATURAN
    // =================================================

    Route::prefix('pengaturan')
        ->name('pengaturan.')
        ->group(function () {

            // LOG SISTEM
            Route::middleware('permission:logs.view')->group(function () {

                Route::get('/log', [LogController::class, 'index'])
                    ->name('log.index');

            });


            // MANAJEMEN USER
            Route::middleware('permission:users.view')->group(function () {

                Route::get('/users', [UserController::class, 'index'])
                    ->name('users.index');

            });

            Route::middleware('permission:users.create')->group(function () {

                Route::post('/users', [UserController::class, 'store'])
                    ->name('users.store');

            });

            Route::middleware('permission:users.update')->group(function () {

                Route::put('/users/{user}', [UserController::class, 'update'])
                    ->name('users.update');

            });

            Route::middleware('permission:users.delete')->group(function () {

                Route::delete('/users/{user}', [UserController::class, 'destroy'])
                    ->name('users.destroy');

            });


            Route::prefix('/sinkronisasi-akun')
                ->name('pengaturan.sinkronisasi-akun.')
                ->middleware('role:superadmin')
                ->group(function () {
                    Route::get('/', [SsoAccountController::class, 'index'])
                        ->name('index');

                    Route::put('/{ssoAccount}/sinkronisasi', [
                        SsoAccountController::class,
                        'sinkronisasi'
                    ])->name('sinkronisasi');

                    Route::put('/{ssoAccount}/batalkan', [
                        SsoAccountController::class,
                        'batalkan'
                    ])->name('batalkan');


                    Route::get(
                        '/pencarian',
                        [SsoAccountController::class, 'pencarian']
                    )->name('pengaturan.sinkronisasi-akun.pencarian');
                });

        });


    Route::prefix('pengumuman')
        ->name('pengumuman.')
        ->middleware('permission:pengumuman.view')
        ->group(function () {
            Route::get('/', [PengumumanController::class, 'index'])->name('index');

            Route::post('/', [PengumumanController::class, 'store'])
                ->middleware('permission:pengumuman.create')
                ->name('store');

            Route::put('/{pengumuman}', [PengumumanController::class, 'update'])
                ->middleware('permission:pengumuman.update')
                ->name('update');

            Route::delete('/{pengumuman}', [PengumumanController::class, 'destroy'])
                ->middleware('permission:pengumuman.delete')
                ->name('destroy');

            Route::get('/{pengumuman}', [PengumumanController::class, 'show'])->name('show');
        });


    Route::prefix('kepegawaian')->group(function () {

        // Program Kerja
        Route::prefix('program')->name('program-kerja.')->group(function () {
            Route::get('/', [ProgramKerjaController::class, 'index'])->name('index');
            Route::post('/', [ProgramKerjaController::class, 'store'])->name('store');
            Route::put('/{programKerja}', [ProgramKerjaController::class, 'update'])->name('update');
            Route::delete('/{programKerja}', [ProgramKerjaController::class, 'destroy'])->name('destroy');
            Route::get('/{programKerja}/download', [ProgramKerjaController::class, 'download'])->name('download');
        });

        // Dokumen Kepegawaian
        Route::prefix('dokumen')->name('dokumen-kepegawaian.')->group(function () {
            Route::get('/', [DokumenKepegawaianController::class, 'index'])->name('index');
            Route::post('/', [DokumenKepegawaianController::class, 'store'])->name('store');
            Route::put('/{dokumen}', [DokumenKepegawaianController::class, 'update'])->name('update');
            Route::delete('/{dokumen}', [DokumenKepegawaianController::class, 'destroy'])->name('destroy');
            Route::get('/{dokumen}/download', [DokumenKepegawaianController::class, 'download'])->name('download');
        });

        Route::prefix('presensi')->name('presensi.')->group(function () {
            Route::get('/', [AbsensiController::class, 'index'])
                ->name('index');
            Route::get('/setting', [AbsensiController::class, 'setting'])
                ->name('setting');
            Route::post('/setting', [AbsensiController::class, 'updateSetting'])
                ->name('setting.update');

            Route::get('/import', [AbsensiController::class, 'import'])
                ->name('import');

            Route::post('/simpan-import', [AbsensiController::class, 'simpanImport'])
                ->name('simpan-import');

            Route::get('/export', [AbsensiController::class, 'exportPage'])
                ->name('presensi.export');

            Route::put('/{absensi}', [AbsensiController::class, 'update'])
                ->name('presensi.update');

            Route::delete('/{id}', [AbsensiController::class, 'destroy'])
                ->name('destroy');

            Route::delete('/', [AbsensiController::class, 'destroyAll'])
                ->name('destroyAll');
        });

    });




    Route::prefix('pegawai')->name('pegawai.')->group(function () {
        Route::get('/', [PegawaiController::class, 'index'])->name('index');
        Route::post('/', [PegawaiController::class, 'store'])->name('store');

        // Detail pegawai beserta seluruh riwayat
        Route::get('/{pegawai}/detail', [PegawaiController::class, 'detail'])
            ->name('detail');

        // Edit dan update pegawai
        Route::get('/{pegawai}/edit', [PegawaiController::class, 'edit'])
            ->name('edit');

        Route::put('/{pegawai}', [PegawaiController::class, 'update'])
            ->name('update');

        Route::delete('/{pegawai}', [PegawaiController::class, 'destroy'])
            ->name('destroy');

        // CRUD enam jenis riwayat
        Route::post('/{pegawai}/riwayat/{jenis}', [PegawaiController::class, 'storeRiwayat'])
            ->name('riwayat.store');

        Route::put('/{pegawai}/riwayat/{jenis}/{id}', [PegawaiController::class, 'updateRiwayat'])
            ->name('riwayat.update');

        Route::delete('/{pegawai}/riwayat/{jenis}/{id}', [PegawaiController::class, 'destroyRiwayat'])
            ->name('riwayat.destroy');
    });


    // DATA DOSEN
    Route::prefix('pegawai/dosen')->name('pegawai.dosen.')->group(function () {

        // Seluruh Dosen
        Route::get('/', [DosenController::class, 'index'])
            ->name('index')
            ->middleware('permission:pegawai.view');

        // Sertifikasi Dosen
        Route::get('/sertifikasi', [DosenController::class, 'sertifikasi'])
            ->name('sertifikasi')
            ->middleware('permission:pegawai.view');

    });



    Route::prefix('pegawai/sertifikat')
        ->name('pegawai.sertifikat.')
        ->group(function () {

            // Halaman utama sertifikat
            Route::get('/', [SertifikatController::class, 'index'])
                ->name('index')
                ->middleware('permission:pegawai.view');

            // Sertifikat Pendidik
            Route::get('/pendidik', [SertifikatController::class, 'pendidik'])
                ->name('pendidik')
                ->middleware('permission:pegawai.view');

            // Sertifikat Kompetensi
            Route::get('/kompetensi', [SertifikatController::class, 'kompetensi'])
                ->name('kompetensi')
                ->middleware('permission:pegawai.view');

            // Sertifikat Tendik
            Route::get('/tendik', [SertifikatController::class, 'tendik'])
                ->name('tendik')
                ->middleware('permission:pegawai.view');

        });





});


// =====================================================
// CUSTOM 404
// =====================================================

Route::fallback(function () {

    return Inertia::render('Errors/404')
        ->toResponse(request())
        ->setStatusCode(404);

});
