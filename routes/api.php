<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BankController;
use App\Http\Controllers\Api\V1\ExchangeController;
use App\Http\Controllers\Api\V1\FamilyGroupController;
use App\Http\Controllers\Api\V1\FeeController;
use App\Http\Controllers\Api\V1\FeeYearController;
use App\Http\Controllers\Api\V1\MandateController;
use App\Http\Controllers\Api\V1\MemberController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\OpenApiController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
 * API version 1 (REQ-017). The interface uses only these routes.
 * A change that breaks existing behaviour goes into a new version (v2).
 */
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('openapi.json', OpenApiController::class)->name('openapi');

    Route::prefix('auth')->name('auth.')->middleware('throttle:30,1')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::get('two-factor/setup', [AuthController::class, 'setup'])->name('two-factor.setup');
        Route::post('two-factor/setup', [AuthController::class, 'confirmSetup'])->name('two-factor.confirm');
        Route::post('two-factor', [AuthController::class, 'verify'])->name('two-factor.verify');
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::put('auth/password', [AuthController::class, 'changePassword'])->name('auth.password');
        Route::get('auth/tokens', [AuthController::class, 'tokens'])->name('auth.tokens.index');
        Route::post('auth/tokens', [AuthController::class, 'createToken'])->name('auth.tokens.store');
        Route::delete('auth/tokens/{id}', [AuthController::class, 'deleteToken'])->whereNumber('id')->name('auth.tokens.destroy');

        Route::get('options', [MetaController::class, 'options'])->name('options');
        Route::get('dashboard', [MetaController::class, 'dashboard'])->name('dashboard');
        Route::get('retention/due', [MetaController::class, 'retentionDue'])->name('retention.due');
        Route::get('banks/lookup', [BankController::class, 'lookup'])->name('banks.lookup');

        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::post('members', [MemberController::class, 'store'])->name('members.store');
        Route::get('members/export', [MemberController::class, 'export'])->name('members.export');
        Route::get('members/next-number', [MemberController::class, 'nextNumber'])->name('members.next-number');
        Route::get('members/{member}', [MemberController::class, 'show'])->name('members.show');
        Route::patch('members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
        Route::post('members/{member}/archive', [MemberController::class, 'archive'])->name('members.archive');
        Route::post('members/{member}/restore', [MemberController::class, 'restore'])->name('members.restore');
        Route::post('members/{member}/anonymise', [MemberController::class, 'anonymise'])->name('members.anonymise');
        Route::get('members/{member}/data-export', [MemberController::class, 'dataExport'])->name('members.data-export');
        Route::get('members/{member}/history', [MemberController::class, 'history'])->name('members.history');
        Route::get('members/{member}/fees', [MemberController::class, 'fees'])->name('members.fees');
        Route::post('members/{member}/fees', [FeeController::class, 'storeManual'])->name('members.fees.store');
        Route::get('members/{member}/fees/preview/{feeYear:year}', [FeeController::class, 'preview'])->name('members.fees.preview');
        Route::get('members/{member}/mandates', [MandateController::class, 'index'])->name('members.mandates.index');
        Route::post('members/{member}/mandates', [MandateController::class, 'store'])->name('members.mandates.store');
        Route::patch('mandates/{mandate}', [MandateController::class, 'update'])->name('mandates.update');
        Route::delete('mandates/{mandate}', [MandateController::class, 'destroy'])->name('mandates.destroy');

        Route::get('family-groups', [FamilyGroupController::class, 'index'])->name('family-groups.index');
        Route::post('family-groups', [FamilyGroupController::class, 'store'])->name('family-groups.store');
        Route::patch('family-groups/{familyGroup}', [FamilyGroupController::class, 'update'])->name('family-groups.update');
        Route::delete('family-groups/{familyGroup}', [FamilyGroupController::class, 'destroy'])->name('family-groups.destroy');

        Route::get('fee-years', [FeeYearController::class, 'index'])->name('fee-years.index');
        Route::post('fee-years', [FeeYearController::class, 'store'])->name('fee-years.store');
        Route::get('fee-years/{feeYear:year}', [FeeYearController::class, 'show'])->name('fee-years.show');
        Route::patch('fee-years/{feeYear:year}', [FeeYearController::class, 'update'])->name('fee-years.update');
        Route::delete('fee-years/{feeYear:year}', [FeeYearController::class, 'destroy'])->name('fee-years.destroy');
        Route::post('fee-years/{feeYear:year}/calculate', [FeeYearController::class, 'calculate'])->name('fee-years.calculate');
        Route::post('fee-years/{feeYear:year}/bill', [FeeYearController::class, 'bill'])->name('fee-years.bill');
        Route::post('fee-years/{feeYear:year}/close', [FeeYearController::class, 'close'])->name('fee-years.close');
        Route::get('fee-years/{feeYear:year}/fees', [FeeYearController::class, 'fees'])->name('fee-years.fees');
        Route::get('fee-years/{feeYear:year}/fee-list.csv', [FeeYearController::class, 'exportFeeList'])->name('fee-years.fee-list');

        Route::get('fees/{fee}', [FeeController::class, 'show'])->name('fees.show');
        Route::delete('fees/{fee}', [FeeController::class, 'destroy'])->name('fees.destroy');
        Route::post('fees/{fee}/override', [FeeController::class, 'override'])->name('fees.override');
        Route::delete('fees/{fee}/override', [FeeController::class, 'resetOverride'])->name('fees.override.destroy');
        Route::post('fees/{fee}/payments', [FeeController::class, 'storePayment'])->name('fees.payments.store');
        Route::delete('payments/{payment}', [FeeController::class, 'destroyPayment'])->name('payments.destroy');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])->name('users.reset-two-factor');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('exports', [ExchangeController::class, 'tables'])->name('exports.index');
        Route::get('exports/{table}', [ExchangeController::class, 'export'])->name('exports.show');
        Route::post('imports/json', [ExchangeController::class, 'previewJson'])->name('imports.json');
        Route::post('imports/members-csv', [ExchangeController::class, 'previewMemberCsv'])->name('imports.members-csv');
        Route::get('imports/members-csv/template', [ExchangeController::class, 'memberCsvTemplate'])->name('imports.members-csv.template');
        Route::post('imports/{import}/confirm', [ExchangeController::class, 'confirm'])->name('imports.confirm');
    });
});
