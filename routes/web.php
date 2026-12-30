<?php

use App\Http\Controllers\BoardController;
use App\Http\Controllers\ChangeController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::post('/preferences', [SessionController::class, 'preferences'])->name('preferences');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/', [BoardController::class, 'home'])->name('home');
    Route::get('/programs', [BoardController::class, 'programs'])->name('programs');
    Route::get('/programs/{key}/enter', [BoardController::class, 'enter'])->middleware('throttle:30,1')->name('programs.enter');

    Route::middleware('can:see-board')->group(function () {
        Route::get('/board', [BoardController::class, 'board'])->name('board');
        Route::get('/board/study-zone', [BoardController::class, 'studyZone'])->name('study-zone');
        Route::get('/reports', [BoardController::class, 'reports'])->name('reports');
        Route::post('/board/refresh', [BoardController::class, 'refresh'])->middleware('throttle:4,1')->name('board.refresh');
        Route::put('/desk', [BoardController::class, 'saveDesk'])->name('desk');
    });

    Route::middleware('can:see-names')->group(function () {
        Route::get('/families', [FamilyController::class, 'index'])->name('families');
        Route::post('/families', [FamilyController::class, 'search'])->middleware('throttle:60,1');
        Route::get('/families/{household}', [FamilyController::class, 'show'])->name('families.show');
        Route::post('/families/{household}/changes', [FamilyController::class, 'propose'])->name('families.propose');
        Route::get('/matches', [MatchController::class, 'index'])->name('matches');
        Route::post('/matches/{review}', [MatchController::class, 'answer'])->name('matches.answer');
        Route::post('/matches/{review}/reopen', [MatchController::class, 'reopen'])->name('matches.reopen');
        Route::get('/changes', [ChangeController::class, 'index'])->name('changes');
        Route::post('/changes/{change}/decision', [ChangeController::class, 'decide'])->name('changes.decide');
        Route::post('/changes/{change}/take-back', [ChangeController::class, 'takeBack'])->name('changes.take-back');
        Route::post('/changes/{change}/comments', [ChangeController::class, 'comment'])->name('changes.comment');
    });
});
