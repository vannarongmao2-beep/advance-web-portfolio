<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BacklogController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BugTriageController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RiskController;
use App\Http\Controllers\SprintController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('projects.index') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::post('/quick-login/{role}', [AuthController::class, 'quickLogin'])->name('login.quick');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::post('/projects/{project}/activate', [ProjectController::class, 'activate'])->name('projects.activate');

    Route::get('/projects/{project}/board', [BoardController::class, 'index'])->name('board.index');
    Route::patch('/projects/{project}/board/items/{workItem}/status', [BoardController::class, 'moveStatus'])->name('board.move');
    Route::patch('/projects/{project}/board/items/{workItem}/block', [BoardController::class, 'toggleBlock'])->name('board.block');
    Route::patch('/projects/{project}/board/wip', [BoardController::class, 'updateWip'])->name('board.wip');

    Route::get('/projects/{project}/backlog', [BacklogController::class, 'index'])->name('backlog.index');
    Route::post('/projects/{project}/backlog/items', [BacklogController::class, 'storeItem'])->name('backlog.items.store');
    Route::post('/projects/{project}/backlog/reorder', [BacklogController::class, 'reorder'])->name('backlog.reorder');

    Route::post('/projects/{project}/sprints', [SprintController::class, 'store'])->name('sprints.store');
    Route::post('/projects/{project}/sprints/{sprint}/start', [SprintController::class, 'start'])->name('sprints.start');
    Route::post('/projects/{project}/sprints/{sprint}/complete', [SprintController::class, 'complete'])->name('sprints.complete');
    Route::delete('/projects/{project}/sprints/{sprint}', [SprintController::class, 'destroy'])->name('sprints.destroy');

    Route::get('/projects/{project}/bugs/create', [BugTriageController::class, 'create'])->name('bugs.create');
    Route::get('/projects/{project}/bugs/preview', [BugTriageController::class, 'preview'])->name('bugs.preview');
    Route::post('/projects/{project}/bugs', [BugTriageController::class, 'store'])->name('bugs.store');

    Route::get('/projects/{project}/risks', [RiskController::class, 'index'])->name('risks.index');
    Route::post('/projects/{project}/risks', [RiskController::class, 'store'])->name('risks.store');
    Route::delete('/projects/{project}/risks/{risk}', [RiskController::class, 'destroy'])->name('risks.destroy');
});
