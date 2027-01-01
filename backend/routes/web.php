<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CatalogueController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FeatureController;
use App\Http\Controllers\Admin\LegalController as AdminLegalController;
use App\Http\Controllers\Admin\MeetingController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\PhotoController;
use App\Http\Controllers\Admin\PushController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SafetyController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VenueController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PictureController;
use App\Http\Middleware\LogActivity;
use App\Http\Middleware\RedirectInPlace;
use App\Models\LegalPage;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');
Route::get('{page}', LegalController::class)->whereIn('page', array_keys(LegalPage::TITLES))->name('legal');

// The web server sends these itself through the public/storage link. This answers when that link is missing or an old copy.
Route::get('storage/{path}', PictureController::class)->where('path', '[\w/-]+\.(?:jpe?g|png|webp)')->withoutMiddleware('web')->name('picture');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [SessionController::class, 'create'])->name('login');
        Route::post('login', [SessionController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
    });

    Route::middleware([RedirectInPlace::class, 'auth:admin', LogActivity::class])->group(function () {
        Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('journeys', [DashboardController::class, 'journeys'])->name('journeys');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/export', [UserController::class, 'export'])->name('users.export');
        Route::get('users/{user}', [UserController::class, 'show'])->withTrashed()->name('users.show');
        Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
        Route::post('users/{user}/reactivate', [UserController::class, 'reactivate'])->name('users.reactivate');

        Route::get('photos', [PhotoController::class, 'index'])->name('photos.index');
        Route::get('photos/check', [PhotoController::class, 'safety'])->name('photos.safety');
        Route::get('photos/{photo}/selfie', [PhotoController::class, 'selfie'])->name('photos.selfie');
        Route::post('photos/{photo}/approve', [PhotoController::class, 'approve'])->name('photos.approve');
        Route::post('photos/{photo}/reject', [PhotoController::class, 'reject'])->name('photos.reject');

        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::put('reports/{report}', [ReportController::class, 'update'])->name('reports.update');

        Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
        Route::put('messages/{message}', [MessageController::class, 'update'])->name('messages.update');

        Route::get('feedback', [SafetyController::class, 'feedback'])->name('feedback.index');
        Route::post('feedback/{feedback}/check', [SafetyController::class, 'check'])->name('feedback.check');
        Route::get('watch', [SafetyController::class, 'watch'])->name('watch');
        Route::get('blocks', [SafetyController::class, 'blocks'])->name('blocks.index');

        Route::get('invitations/export', [MeetingController::class, 'exportInvitations'])->name('invitations.export');
        Route::get('meetups/export', [MeetingController::class, 'exportMeetups'])->name('meetups.export');
        Route::get('invitations', [MeetingController::class, 'invitations'])->name('invitations');
        Route::get('meetups', [MeetingController::class, 'meetups'])->name('meetups');

        Route::get('push', [PushController::class, 'create'])->name('push.create');
        Route::post('push', [PushController::class, 'store'])->name('push.store');

        Route::get('activity', [ActivityController::class, 'index'])->name('activity.index');
        Route::get('activity/{date}/download', [ActivityController::class, 'download'])->name('activity.download');

        Route::get('admins', [AdminController::class, 'index'])->name('admins.index');
        Route::post('admins', [AdminController::class, 'store'])->name('admins.store');
        Route::put('admins/password', [AdminController::class, 'password'])->name('admins.password');
        Route::delete('admins/{admin}', [AdminController::class, 'destroy'])->name('admins.destroy');

        Route::resource('venues', VenueController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('features', [FeatureController::class, 'index'])->name('features.index');
        Route::put('features/{feature}', [FeatureController::class, 'update'])->name('features.update');

        Route::get('legal/{page}', [AdminLegalController::class, 'edit'])->whereIn('page', LegalPage::EDITED)->name('legal.edit');
        Route::put('legal/{page}', [AdminLegalController::class, 'update'])->whereIn('page', LegalPage::EDITED)->name('legal.update');

        Route::get('lists/{list}', [CatalogueController::class, 'index'])->name('catalogue.index');
        Route::post('lists/{list}', [CatalogueController::class, 'store'])->name('catalogue.store');
        Route::put('lists/{list}/{id}', [CatalogueController::class, 'update'])->whereNumber('id')->name('catalogue.update');
        Route::delete('lists/{list}/{id}', [CatalogueController::class, 'destroy'])->whereNumber('id')->name('catalogue.destroy');
    });
});
