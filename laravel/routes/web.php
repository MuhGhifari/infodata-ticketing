<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketExportController;
use App\Http\Controllers\TicketNoteController;
use App\Http\Controllers\TicketStatusController;
use App\Http\Controllers\TicketStepController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('active')->group(function () {
        Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
        Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
    });
});

Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::redirect('/', '/dashboard')->name('home');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/board/{team:code?}', BoardController::class)->name('board');

    Route::get('/tickets/export', TicketExportController::class)->name('tickets.export');
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket:number}', [TicketController::class, 'show'])->name('tickets.show');
    Route::patch('/tickets/{ticket:number}', [TicketController::class, 'update'])->name('tickets.update');
    Route::patch('/tickets/{ticket:number}/status', [TicketStatusController::class, 'update'])->name('tickets.status.update');
    Route::post('/tickets/{ticket:number}/notes', [TicketNoteController::class, 'store'])->name('tickets.notes.store');
    Route::post('/tickets/{ticket:number}/steps', [TicketStepController::class, 'store'])->name('tickets.steps.store');
    Route::scopeBindings()->group(function () {
        Route::patch('/tickets/{ticket:number}/steps/{step}', [TicketStepController::class, 'update'])->name('tickets.steps.update');
        Route::delete('/tickets/{ticket:number}/steps/{step}', [TicketStepController::class, 'destroy'])->name('tickets.steps.destroy');
    });

    Route::prefix('admin')->name('admin.')->middleware('can:admin')->group(function () {
        Route::redirect('/', '/admin/sla')->name('index');
        Route::get('/sla', [Admin\SlaPolicyController::class, 'edit'])->name('sla.edit');
        Route::put('/sla', [Admin\SlaPolicyController::class, 'update'])->name('sla.update');
        Route::post('/holidays', [Admin\HolidayController::class, 'store'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [Admin\HolidayController::class, 'destroy'])->name('holidays.destroy');
        Route::get('/statuses', [Admin\TeamStatusController::class, 'index'])->name('statuses');
        Route::get('/teams/{team:code}/statuses', [Admin\TeamStatusController::class, 'edit'])->name('teams.statuses.edit');
        Route::put('/teams/{team:code}/statuses', [Admin\TeamStatusController::class, 'update'])->name('teams.statuses.update');
        Route::get('/step-templates', [Admin\StepTemplateController::class, 'edit'])->name('step-templates.edit');
        Route::put('/step-templates', [Admin\StepTemplateController::class, 'update'])->name('step-templates.update');
        Route::get('/ticket-code', [Admin\TicketCodeController::class, 'edit'])->name('ticket-code.edit');
        Route::post('/ticket-code/preview', [Admin\TicketCodeController::class, 'previewJson'])->name('ticket-code.preview');
        Route::put('/ticket-code', [Admin\TicketCodeController::class, 'update'])->name('ticket-code.update');
        Route::resource('teams', Admin\TeamController::class)->only(['index', 'store', 'update'])->scoped(['team' => 'code']);
        Route::resource('users', Admin\UserController::class)->only(['index', 'store', 'update']);
    });
});
