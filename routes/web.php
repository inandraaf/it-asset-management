<?php

use App\Http\Controllers\AssetAssignmentController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetCredentialController;
use App\Http\Controllers\BulkComponentController;
use App\Http\Controllers\ComponentController;
use App\Http\Controllers\ComponentInstallationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ZabbixController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Route Form (anti bfcache)
|--------------------------------------------------------------------------
|
| Tombol Back browser dapat menampilkan kembali form yang sudah terisi dari
| memori (bfcache), sehingga menyimpan ulang menghasilkan data DUPLIKAT.
| Middleware `prevent-back-cache` mengirim `no-store` agar form dimuat ulang
| dari server dan kembali kosong.
|
| @see dokumentasi/15-feedback-dan-tindak-lanjut.md W2
|
*/

Route::middleware('auth')->group(function () {
    // Baca: admin + viewer.
    // whereNumber mencegah /employees/create tertangkap sebagai /employees/{employee}.
    Route::resource('departments', DepartmentController::class)
        ->only(['index'])
        ->whereNumber('department');
    Route::resource('employees', EmployeeController::class)
        ->only(['index', 'show'])
        ->whereNumber('employee');

    Route::get('assets', [AssetController::class, 'index'])->name('assets.index');
    Route::get('assets/{asset}', [AssetController::class, 'show'])
        ->whereNumber('asset')
        ->name('assets.show');

    // Zabbix monitoring (hanya untuk aset komputer yang sudah diisi Zabbix Host ID)
    Route::get('assets/{asset}/zabbix/metrics', [ZabbixController::class, 'metrics'])
        ->whereNumber('asset')
        ->name('assets.zabbix.metrics');
    Route::post('assets/{asset}/zabbix/refresh', [ZabbixController::class, 'refresh'])
        ->whereNumber('asset')
        ->name('assets.zabbix.refresh');

    // Komponen: baca untuk semua role
    Route::get('components', [ComponentController::class, 'index'])->name('components.index');
    Route::get('components/{component}', [ComponentController::class, 'show'])
        ->whereNumber('component')->name('components.show');

    Route::get('maintenance', [\App\Http\Controllers\MaintenanceController::class, 'index'])
        ->name('maintenance.index');
    Route::get('maintenance/create', [\App\Http\Controllers\MaintenanceController::class, 'create'])
        ->middleware('prevent-back-cache')
        ->name('maintenance.create');
    Route::post('maintenance', [\App\Http\Controllers\MaintenanceController::class, 'store'])
        ->name('maintenance.store');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('prevent-back-cache')->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    // Tulis: hanya admin
    Route::resource('departments', DepartmentController::class)
        ->except(['index', 'show'])
        ->whereNumber('department')
        ->middleware('prevent-back-cache');
    Route::resource('employees', EmployeeController::class)
        ->except(['index', 'show'])
        ->whereNumber('employee')
        ->middleware('prevent-back-cache');

    // Aset: route statis (create, trashed) didahulukan agar tidak tertangkap
    // oleh {asset}, dan whereNumber menjadi pengaman kedua.
    Route::get('assets/create', [AssetController::class, 'create'])
        ->middleware('prevent-back-cache')->name('assets.create');
    Route::post('assets', [AssetController::class, 'store'])->name('assets.store');
    Route::get('assets/trashed', [AssetController::class, 'trashed'])->name('assets.trashed');
    Route::get('assets/{asset}/edit', [AssetController::class, 'edit'])
        ->middleware('prevent-back-cache')
        ->whereNumber('asset')->name('assets.edit');
    Route::put('assets/{asset}', [AssetController::class, 'update'])
        ->whereNumber('asset')->name('assets.update');
    Route::delete('assets/{asset}', [AssetController::class, 'destroy'])
        ->whereNumber('asset')->name('assets.destroy');
    Route::post('assets/{id}/restore', [AssetController::class, 'restore'])
        ->whereNumber('id')->name('assets.restore');
    Route::delete('assets/{id}/force-delete', [AssetController::class, 'forceDelete'])
        ->whereNumber('id')->name('assets.force-delete');

    // Alokasi aset: assign, return, transfer
    Route::get('assets/{asset}/assign', [AssetAssignmentController::class, 'create'])
        ->middleware('prevent-back-cache')
        ->whereNumber('asset')->name('assets.assign.create');
    Route::post('assets/{asset}/assign', [AssetAssignmentController::class, 'store'])
        ->whereNumber('asset')->name('assets.assign.store');
    Route::post('assignments/{assignment}/return', [AssetAssignmentController::class, 'return'])
        ->whereNumber('assignment')->name('assignments.return');
    Route::get('assets/{asset}/transfer', [AssetAssignmentController::class, 'transferCreate'])
        ->middleware('prevent-back-cache')
        ->whereNumber('asset')->name('assets.transfer.create');
    Route::post('assets/{asset}/transfer', [AssetAssignmentController::class, 'transfer'])
        ->whereNumber('asset')->name('assets.transfer.store');

    // Komponen: route statis (create, trashed) didahulukan, plus whereNumber.
    Route::get('components/create', [ComponentController::class, 'create'])
        ->middleware('prevent-back-cache')->name('components.create');
    Route::post('components', [ComponentController::class, 'store'])->name('components.store');
    Route::get('components/trashed', [ComponentController::class, 'trashed'])->name('components.trashed');
    Route::get('components/{component}/edit', [ComponentController::class, 'edit'])
        ->middleware('prevent-back-cache')
        ->whereNumber('component')->name('components.edit');
    Route::put('components/{component}', [ComponentController::class, 'update'])
        ->whereNumber('component')->name('components.update');
    Route::delete('components/{component}', [ComponentController::class, 'destroy'])
        ->whereNumber('component')->name('components.destroy');
    Route::post('components/{id}/restore', [ComponentController::class, 'restore'])
        ->whereNumber('id')->name('components.restore');

    // Pemasangan & pelepasan komponen
    Route::get('assets/{asset}/components/install', [ComponentInstallationController::class, 'create'])
        ->middleware('prevent-back-cache')
        ->whereNumber('asset')->name('components.install.create');
    Route::post('assets/{asset}/components/install', [ComponentInstallationController::class, 'store'])
        ->whereNumber('asset')->name('components.install.store');
    Route::post('installations/{installation}/remove', [ComponentInstallationController::class, 'remove'])
        ->whereNumber('installation')->name('components.remove');
    Route::get('components/{component}/move', [ComponentInstallationController::class, 'moveCreate'])
        ->middleware('prevent-back-cache')
        ->whereNumber('component')->name('components.move.create');
    Route::post('components/{component}/move', [ComponentInstallationController::class, 'move'])
        ->whereNumber('component')->name('components.move.store');

    // Kredensial aset (S5) — hanya Admin IT.
    Route::post('assets/{asset}/credentials', [AssetCredentialController::class, 'store'])
        ->whereNumber('asset')->name('assets.credentials.store');
    Route::put('credentials/{credential}', [AssetCredentialController::class, 'update'])
        ->whereNumber('credential')->name('credentials.update');
    Route::delete('credentials/{credential}', [AssetCredentialController::class, 'destroy'])
        ->whereNumber('credential')->name('credentials.destroy');

    // Manajemen akun user (S3) — hanya Admin IT.
    Route::resource('users', UserController::class)
        ->except(['show'])
        ->whereNumber('user')
        ->middleware('prevent-back-cache');

    // Pemasangan dari sisi komponen (pilih host)
    Route::get('components/{component}/install', [ComponentInstallationController::class, 'attachCreate'])
        ->middleware('prevent-back-cache')
        ->whereNumber('component')->name('components.attach.create');
    Route::post('components/{component}/install', [ComponentInstallationController::class, 'attach'])
        ->whereNumber('component')->name('components.attach.store');

    // Operasi komponen massal (FB-6)
    Route::get('assets/{asset}/components/bulk-install', [BulkComponentController::class, 'installForm'])
        ->middleware('prevent-back-cache')
        ->whereNumber('asset')->name('components.bulk-install.create');
    Route::post('assets/{asset}/components/bulk-install', [BulkComponentController::class, 'install'])
        ->whereNumber('asset')->name('components.bulk-install.store');

    Route::get('assets/{asset}/components/bulk-remove', [BulkComponentController::class, 'removeForm'])
        ->middleware('prevent-back-cache')
        ->whereNumber('asset')->name('components.bulk-remove.create');
    Route::post('assets/{asset}/components/bulk-remove', [BulkComponentController::class, 'remove'])
        ->whereNumber('asset')->name('components.bulk-remove.store');

    Route::get('assets/{asset}/components/bulk-move', [BulkComponentController::class, 'moveForm'])
        ->middleware('prevent-back-cache')
        ->whereNumber('asset')->name('components.bulk-move.create');
    Route::post('assets/{asset}/components/bulk-move', [BulkComponentController::class, 'move'])
        ->whereNumber('asset')->name('components.bulk-move.store');
});

require __DIR__.'/auth.php';
