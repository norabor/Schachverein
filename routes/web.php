<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BankLookupController;
use App\Http\Controllers\MemberArchiveController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberImportController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/members');

Route::middleware('auth')->group(function () {
    // Two-factor setup and password change; reachable before two-factor is set up.
    Route::get('/security', [SecurityController::class, 'show'])->name('security.show');

    Route::middleware('two-factor')->group(function () {
        // REQ-001 to REQ-003: every officer.
        Route::resource('members', MemberController::class)->except(['destroy']);
        Route::post('/members/{member}/archive', [MemberArchiveController::class, 'store'])->name('members.archive');
        Route::delete('/members/{member}/archive', [MemberArchiveController::class, 'destroy'])->name('members.reactivate');

        // REQ-005: suggest BIC and bank name from an IBAN.
        Route::post('/bank-lookup', BankLookupController::class)
            ->middleware('can:manage-bank-details')->name('bank-lookup');

        // REQ-013, REQ-015: administrator only.
        Route::middleware('can:administer')->group(function () {
            Route::get('/import', [MemberImportController::class, 'create'])->name('import.create');
            Route::post('/import', [MemberImportController::class, 'store'])->name('import.store');
            Route::get('/import/template', [MemberImportController::class, 'template'])->name('import.template');

            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::post('/users/{user}/disable', [UserController::class, 'disable'])->name('users.disable');
            Route::post('/users/{user}/enable', [UserController::class, 'enable'])->name('users.enable');
            Route::post('/users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');

            Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
        });
    });
});
