<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('check-in', 'pages::check-in')->name('check-in');
    Route::livewire('entries/{entryId}', 'pages::entry-result')->whereNumber('entryId')->name('entry-result');
    Route::livewire('history', 'pages::history')->name('history');
    Route::livewire('support', 'pages::support')->name('support');
});

require __DIR__.'/settings.php';
