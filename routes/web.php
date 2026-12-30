<?php

use Illuminate\Support\Facades\Route;

/*
 * Pages of the interface. They hold no data: every page loads and changes
 * data only through API v1 (REQ-017).
 */
Route::view('/login', 'pages.login')->name('login');

Route::middleware('auth')->group(function () {
    Route::view('/', 'pages.dashboard');
    Route::view('/members', 'pages.members-index');
    Route::get('/members/new', fn () => view('pages.member-form', ['id' => null]));
    Route::get('/members/{id}', fn (int $id) => view('pages.member-show', ['id' => $id]))->whereNumber('id');
    Route::get('/members/{id}/edit', fn (int $id) => view('pages.member-form', ['id' => $id]))->whereNumber('id');
    Route::view('/families', 'pages.families');
    Route::view('/fees', 'pages.fees-index');
    Route::get('/fees/{year}', fn (int $year) => view('pages.fee-year', ['year' => $year]))->whereNumber('year');
    Route::get('/fee-rules', fn () => view('pages.fee-rules', ['year' => null]));
    Route::get('/fee-rules/{year}', fn (int $year) => view('pages.fee-rules', ['year' => $year]))->whereNumber('year');
    Route::view('/accounts', 'pages.accounts');
    Route::view('/audit', 'pages.audit');
    Route::view('/data', 'pages.data');
    Route::view('/profile', 'pages.profile');
    Route::view('/api-docs', 'pages.api-docs');
});
