<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\ThemeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// Sudhu logout na kora user der jonno
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Sudhu login kora user der jonno
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::post('/theme', [ThemeController::class, 'update'])->name('theme.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Shob role nijer profile ar password dekhte/bodlate pare
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('profile.password');

    Route::middleware('role:director')->group(function () {
        Route::get('/director/dashboard', [DashboardController::class, 'director'])->name('director.dashboard');

        // Department: create, list, edit ar delete (show nei)
        Route::resource('departments', DepartmentController::class)->except(['show']);

        Route::resource('employees', EmployeeController::class)
            ->parameters(['employees' => 'user'])
            ->except(['show', 'destroy']);
        Route::patch('/employees/{user}/status', [EmployeeController::class, 'toggleStatus'])->name('employees.status');
        Route::post('/employees/{user}/appoint-head', [EmployeeController::class, 'appointHead'])->name('employees.appoint-head');

        // Sudhu Director project toiri, edit ar delete korte pare
        Route::resource('projects', ProjectController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

        // Sudhu Director simple report dekhte pare
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    });

    Route::middleware('role:head')->group(function () {
        Route::get('/head/dashboard', [DashboardController::class, 'head'])->name('head.dashboard');

        // Sudhu Head task toiri, edit ar delete korte pare
        Route::resource('tasks', TaskController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

        // Sudhu Head submission review korte pare
        Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
        Route::post('/tasks/{task}/approve', [ReviewController::class, 'approve'])->name('tasks.approve');
        Route::post('/tasks/{task}/corrections', [ReviewController::class, 'requestCorrections'])->name('tasks.corrections');
    });

    Route::middleware('role:employee')->group(function () {
        Route::get('/employee/dashboard', [DashboardController::class, 'employee'])->name('employee.dashboard');

        // Sudhu Employee board e card drag kore status bodlate pare
        Route::patch('/board/tasks/{task}/status', [BoardController::class, 'move'])->name('board.move');

        // Sudhu Employee kaj submit korte pare
        Route::post('/tasks/{task}/submit', [SubmissionController::class, 'submit'])->name('tasks.submit');
    });

    // Director ar Head dujon-i project dekhte pare
    Route::middleware('role:director,head')->group(function () {
        Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])
            ->whereNumber('project')
            ->name('projects.show');
    });

    // Head ar Employee dujon-i task, board, submission file ar notification dekhte pare
    Route::middleware('role:head,employee')->group(function () {
        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])
            ->whereNumber('task')
            ->name('tasks.show');
        Route::get('/tasks/{task}/file', [SubmissionController::class, 'file'])
            ->whereNumber('task')
            ->name('tasks.file');

        Route::get('/board', [BoardController::class, 'index'])->name('board.index');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    });
});