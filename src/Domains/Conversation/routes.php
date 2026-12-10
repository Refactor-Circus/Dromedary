<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Controllers\AnswerController;
use RefactorCircus\Dromedary\Domains\Conversation\Http\Controllers\ConversationController;

Route::get('conversations', [ConversationController::class, 'index'])->name('conversations.index');
Route::post('conversations', [ConversationController::class, 'store'])->middleware('throttle:dromedary-ask')->name('conversations.store');
Route::get('conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
Route::delete('conversations/{conversation}', [ConversationController::class, 'destroy'])->name('conversations.destroy');
Route::get('answers/{answer}', [AnswerController::class, 'show'])->name('answers.show');
Route::post('answers/{answer}/cancel', [AnswerController::class, 'cancel'])->name('answers.cancel');
Route::post('answers/{answer}/verify', [AnswerController::class, 'verify'])->name('answers.verify');
