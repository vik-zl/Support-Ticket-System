<?php

use App\Http\Controllers\ResolutionNoteController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketWorkflowController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tickets');

Route::prefix('tickets')->name('tickets.')->group(function (): void {
    Route::get('/', [TicketController::class, 'index'])->name('index');
    Route::get('/create', [TicketController::class, 'create'])->name('create');
    Route::post('/', [TicketController::class, 'store'])->name('store');
    Route::get('/{ticket}', [TicketController::class, 'show'])->name('show');
    Route::post('/{ticket}/transition', [TicketWorkflowController::class, 'store'])->name('transition');
    Route::post('/{ticket}/notes', [ResolutionNoteController::class, 'store'])->name('notes.store');
});
