<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\ClaimsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MatchesController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UsersController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportMatchController;
use App\Livewire\ReportBrowser;
use App\Livewire\ReportForm;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SupportController;

Route::get('/', HomeController::class)->name('home');
Route::get('/reports', ReportBrowser::class)->name('reports.index');

// Public route for suspended users
Route::get('/suspended', function () {
    return view('auth.suspended');
})->name('suspended');

// Signed, private photo access: the signature stops guessing, the policy stops snooping.
Route::get('/media/{media}', [MediaController::class, 'show'])->middleware('signed')->name('media.show');

// ---- Guests -------------------------------------------------------------
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.update');
});

// ---- Signed-in users ----------------------------------------------------
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
});

// ---- Verified users: posting, claiming, matching -----------------------
Route::middleware(['auth', 'verified', 'active'])->group(function (): void {
    Route::get('/reports/new/{type}', ReportForm::class)->whereIn('type', ['lost', 'found'])->name('reports.create');
    Route::get('/reports/{report}/edit', ReportForm::class)->name('reports.edit');
    Route::get('/my/reports', [ReportController::class, 'mine'])->name('reports.mine');

    Route::post('/reports/{report}/close', [ReportController::class, 'close'])->name('reports.close');
    Route::post('/reports/{report}/renew', [ReportController::class, 'renew'])->name('reports.renew');
    Route::post('/reports/{report}/flag', [ReportController::class, 'flag'])->middleware('throttle:10,1')->name('reports.flag');

    Route::get('/reports/{report}/matches', [ReportMatchController::class, 'index'])->name('reports.matches');
    Route::get('/reports/{report}/poster', [ReportController::class, 'poster'])->name('reports.poster');
    Route::post('/matches/{reportMatch}/dismiss', [ReportMatchController::class, 'dismiss'])->name('matches.dismiss');

    Route::get('/reports/{report}/claim', [ClaimController::class, 'create'])->name('claims.create');
    Route::post('/reports/{report}/claim', [ClaimController::class, 'store'])->middleware('throttle:10,1')->name('claims.store');

    Route::get('/claims', [ClaimController::class, 'index'])->name('claims.index');
    Route::get('/claims/{claim}', [ClaimController::class, 'show'])->name('claims.show');
    Route::post('/claims/{claim}/approve', [ClaimController::class, 'approve'])->name('claims.approve');
    Route::post('/claims/{claim}/reject', [ClaimController::class, 'reject'])->name('claims.reject');
    Route::post('/claims/{claim}/withdraw', [ClaimController::class, 'withdraw'])->name('claims.withdraw');
    Route::post('/claims/{claim}/complete', [ClaimController::class, 'complete'])->middleware('throttle:10,1')->name('claims.complete');
});

// ---- Admin panel ---------------------------------------------------------
Route::middleware(['auth', 'verified', 'active', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::post('/reports/{report}/hide', [ReportsController::class, 'hide'])->name('reports.hide');
    Route::post('/reports/{report}/restore', [ReportsController::class, 'restore'])->name('reports.restore');
    Route::post('/reports/{report}/dismiss-flags', [ReportsController::class, 'dismiss'])->name('reports.dismiss');
    Route::post('/reports/{report}/clear-review', [ReportsController::class, 'clear'])->name('reports.clear');

    Route::get('/matches', [MatchesController::class, 'index'])->name('matches.index');
    Route::post('/matches/{reportMatch}/review', [MatchesController::class, 'review'])->name('matches.review');
    Route::post('/matches/{reportMatch}/reopen', [MatchesController::class, 'reopen'])->name('matches.reopen');

    Route::get('/claims', [ClaimsController::class, 'index'])->name('claims.index');
    Route::get('/users', [UsersController::class, 'index'])->name('users.index');
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');

    Route::get('/support', [\App\Http\Controllers\Admin\SupportController::class, 'index'])->name('support.index');
    Route::put('/support/{ticket}', [\App\Http\Controllers\Admin\SupportController::class, 'update'])->name('support.update');

    // Administrators only
    Route::middleware('can:manage-settings')->group(function (): void {
        Route::post('/users/{user}/suspend', [UsersController::class, 'suspend'])->name('users.suspend');
        Route::post('/users/{user}/restore', [UsersController::class, 'restore'])->name('users.restore');
        Route::post('/users/{user}/role', [UsersController::class, 'role'])->name('users.role');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});

// Public report page last: its optional {slug} would swallow the routes above.
Route::get('/reports/{report}/{slug?}', [ReportController::class, 'show'])->name('reports.show');

// Public help page
Route::view('/help', 'help')->name('help');
Route::view('/guidelines', 'guidelines')->name('guidelines');

// Just maps the URL to the Controller. Nothing else.
Route::post('/support', [SupportController::class, 'store'])
    ->middleware('throttle:support')->name('support.store');
