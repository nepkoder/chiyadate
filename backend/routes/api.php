<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\GuestController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeetupController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\PeopleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/google', [AuthController::class, 'google'])->middleware('throttle:sign-in')->name('auth.google');
    Route::get('catalogue', [ContentController::class, 'catalogue'])->middleware('throttle:api')->name('catalogue');

    Route::post('messages', [MessageController::class, 'store'])->middleware('throttle:messages')->name('messages.store');

    // Looking around without an account
    Route::prefix('guest')->name('guest.')->middleware('throttle:api')->group(function () {
        Route::get('people', [GuestController::class, 'people'])->name('people');
        Route::get('people/{person}', [GuestController::class, 'person'])->name('person');
        Route::get('spots', [ContentController::class, 'spots'])->name('spots');
        Route::post('events', [EventController::class, 'store'])->name('events');
        Route::post('devices', [DeviceController::class, 'store'])->name('devices');
    });

    Route::middleware(['auth:sanctum', 'throttle:api', 'ready:account'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        // Screens and actions, for the admin's App flow page
        Route::post('events', [EventController::class, 'store'])->name('events.store');

        // My account
        Route::get('me', [MeController::class, 'show'])->name('me.show');
        Route::put('me/profile', [MeController::class, 'updateProfile'])->name('me.profile');
        Route::put('me/preferences', [MeController::class, 'updatePreferences'])->name('me.preferences');
        Route::post('me/photo', [MeController::class, 'uploadPhoto'])->middleware('throttle:uploads')->name('me.photo');
        Route::post('me/face', [MeController::class, 'scanFace'])->middleware('throttle:faces')->name('me.face');
        Route::put('me/locale', [MeController::class, 'updateLocale'])->name('me.locale');
        Route::post('me/devices', [DeviceController::class, 'store'])->name('me.devices');
        Route::delete('me', [MeController::class, 'destroy'])->name('me.destroy');

        Route::middleware('ready:profile')->group(function () {
            Route::put('me/privacy', [MeController::class, 'updatePrivacy'])->name('me.privacy');
            Route::put('me/location', [MeController::class, 'saveLocation'])->name('me.location');
            Route::put('me/teas', [MeController::class, 'updateTeas'])->name('me.teas');

            // People and safety
            Route::get('discover', [PeopleController::class, 'discover'])->middleware('ready:verified')->name('discover');
            Route::get('blocks', [PeopleController::class, 'blocked'])->name('people.blocked');
            Route::get('people/{person}', [PeopleController::class, 'show'])->name('people.show');
            Route::post('people/{person}/block', [PeopleController::class, 'block'])->name('people.block');
            Route::delete('people/{person}/block', [PeopleController::class, 'unblock'])->name('people.unblock');
            Route::post('people/{person}/report', [PeopleController::class, 'report'])->middleware('throttle:reports')->name('people.report');

            // Invitations
            Route::get('invitations', [InvitationController::class, 'index'])->name('invitations.index');
            Route::post('invitations', [InvitationController::class, 'store'])->middleware('ready:verified')->name('invitations.store');
            Route::get('invitations/{invitation}', [InvitationController::class, 'show'])->name('invitations.show');
            Route::post('invitations/{invitation}/accept', [InvitationController::class, 'accept'])->middleware('ready:verified')->name('invitations.accept');
            Route::post('invitations/{invitation}/decline', [InvitationController::class, 'decline'])->name('invitations.decline');
            Route::post('invitations/{invitation}/suggest', [InvitationController::class, 'suggest'])->middleware('ready:verified')->name('invitations.suggest');
            Route::post('invitations/{invitation}/withdraw', [InvitationController::class, 'withdraw'])->name('invitations.withdraw');

            // Meetups
            Route::get('meetups', [MeetupController::class, 'index'])->name('meetups.index');
            Route::get('meetups/{meetup}', [MeetupController::class, 'show'])->name('meetups.show');
            Route::post('meetups/{meetup}/cancel', [MeetupController::class, 'cancel'])->name('meetups.cancel');
            Route::post('meetups/{meetup}/time', [MeetupController::class, 'suggestTime'])->middleware('ready:verified')->name('meetups.time');
            Route::post('meetups/{meetup}/time/agree', [MeetupController::class, 'agreeToTime'])->middleware('ready:verified')->name('meetups.time.agree');
            Route::delete('meetups/{meetup}/time', [MeetupController::class, 'keepTime'])->name('meetups.time.keep');
            Route::post('meetups/{meetup}/feedback', [MeetupController::class, 'feedback'])->name('meetups.feedback');

            // Explore and notifications
            Route::get('spots', [ContentController::class, 'spots'])->name('spots.index');
            Route::get('notifications', [ContentController::class, 'notifications'])->name('notifications.index');
            Route::post('notifications/read', [ContentController::class, 'readNotifications'])->name('notifications.read');
            Route::get('badges', [ContentController::class, 'badges'])->name('badges');
        });
    });
});
