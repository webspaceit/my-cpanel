<?php

use App\Http\Controllers\CpanelController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::prefix('cpanel')->name('cpanel.')->group(function () {
        Route::get('/', [CpanelController::class, 'dashboard'])->name('dashboard');
        Route::get('/files', [CpanelController::class, 'files'])->name('files');
        Route::get('/databases', [CpanelController::class, 'databases'])->name('databases');
        Route::post('/databases/create', [CpanelController::class, 'createDatabase'])->name('databases.create');
        Route::post('/databases/drop', [CpanelController::class, 'dropDatabase'])->name('databases.drop');
        Route::post('/databases/create-user', [CpanelController::class, 'createDatabaseUser'])->name('databases.create-user');
        Route::post('/databases/grant', [CpanelController::class, 'grantPrivileges'])->name('databases.grant');
        Route::get('/domains', [CpanelController::class, 'domains'])->name('domains');
        Route::post('/domains/create', [CpanelController::class, 'createDomain'])->name('domains.create');
        Route::get('/emails', [CpanelController::class, 'emails'])->name('emails');
        Route::get('/ftp', [CpanelController::class, 'ftp'])->name('ftp');
        Route::post('/ftp/create', [CpanelController::class, 'createFtpUser'])->name('ftp.create');
        Route::get('/backups', [CpanelController::class, 'backups'])->name('backups');
        Route::post('/backups/create', [CpanelController::class, 'createBackup'])->name('backups.create');
        Route::get('/ssl', [CpanelController::class, 'ssl'])->name('ssl');
        Route::post('/ssl/install', [CpanelController::class, 'installSsl'])->name('ssl.install');
        Route::get('/metrics', [CpanelController::class, 'metrics'])->name('metrics');
        Route::post('/restart-service', [CpanelController::class, 'restartService'])->name('restart-service');
        Route::get('/advanced', [CpanelController::class, 'advanced'])->name('advanced');
    });
});

require __DIR__.'/settings.php';
