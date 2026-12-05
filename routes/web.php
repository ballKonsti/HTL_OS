<?php

use App\Http\Controllers\Api\EasterEggController;
use App\Http\Controllers\Api\NodeController;
use App\Livewire\Admin\Manager;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::get('admin', Manager::class)->name('admin');
    Route::view('admin/graph', 'admin-graph')->name('admin.graph');
});

require __DIR__.'/settings.php';

Route::prefix('api')
    ->middleware('throttle:120,1')
    ->name('api.')
    ->group(function (): void {
        Route::get('nodes', [NodeController::class, 'index'])->name('nodes.index');
        Route::get('nodes/{node}', [NodeController::class, 'show'])->name('nodes.show');
        Route::get('eggs', [EasterEggController::class, 'index'])->name('eggs.index');
        Route::post('eggs/check', [EasterEggController::class, 'check'])->name('eggs.check');
    });

Route::view('Rundgang', 'pics')->name('Rundgang');
Route::view('tour', 'tour')->name('tour');
Route::view('design-preview', 'design-preview')->name('design.preview');
