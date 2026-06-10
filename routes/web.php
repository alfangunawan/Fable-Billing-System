<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::auth.login')->name('login');
    Route::livewire('/register', 'pages::auth.register')->name('register');
});

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('/store', 'pages::store.index')->name('store');
    Route::livewire('/store/{package:slug}', 'pages::store.show')->name('store.show');
    Route::livewire('/services', 'pages::orders.index')->name('orders');
    Route::livewire('/services/{order:uuid}', 'pages::orders.show')->name('orders.show');
    Route::livewire('/invoices', 'pages::invoices.index')->name('invoices');
    Route::livewire('/invoices/{invoice:number}', 'pages::invoices.show')->name('invoices.show');
    Route::livewire('/wallet', 'pages::wallet')->name('wallet');
    Route::livewire('/profile', 'pages::profile')->name('profile');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('/', 'admin::dashboard')->name('dashboard');
    Route::livewire('/categories', 'admin::categories')->name('categories');
    Route::livewire('/packages', 'admin::packages.index')->name('packages');
    Route::livewire('/packages/{package}/edit', 'admin::packages.edit')->name('packages.edit');
    Route::livewire('/orders', 'admin::orders.index')->name('orders');
    Route::livewire('/orders/{order}', 'admin::orders.show')->name('orders.show');
    Route::livewire('/invoices', 'admin::invoices')->name('invoices');
    Route::livewire('/deposits', 'admin::deposits')->name('deposits');
    Route::livewire('/users', 'admin::users.index')->name('users');
    Route::livewire('/users/{user}', 'admin::users.show')->name('users.show');
    Route::livewire('/settings', 'admin::settings')->name('settings');
});
