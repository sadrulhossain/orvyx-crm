<?php

use App\Http\Controllers\Web\ContactFormController;
use App\Http\Controllers\Web\LoginController;
use Illuminate\Support\Facades\Route;

// Login for the OAuth authorization step (session guard "web"). The admin SPA never sees the password.
Route::get('login', [LoginController::class, 'show'])->name('login');
Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
Route::get('logout', [LoginController::class, 'destroy'])->name('logout');

// Public contact form: becomes a lead. Spam protection lives in ContactFormController and `throttle:form`.
Route::get('forms/contact', [ContactFormController::class, 'show'])->name('contact-form');
Route::post('forms/contact', [ContactFormController::class, 'store'])->middleware('throttle:form');
