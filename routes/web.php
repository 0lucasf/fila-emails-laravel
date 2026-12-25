<?php

use App\Http\Controllers\CadastroController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CadastroController::class, 'create'])->name('inicio');
Route::get('/cadastro', [CadastroController::class, 'create'])->name('cadastro');
Route::post('/cadastro', [CadastroController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('cadastro.store');
