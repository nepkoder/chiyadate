<?php

use App\Services\ActivityLogger;
use App\Services\AppTracker;
use App\Services\InvitationService;
use App\Services\MeetupService;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn (InvitationService $s) => $s->expireOverdue())->name('invitations:expire')->everyFiveMinutes();
Schedule::call(fn (MeetupService $s) => $s->sendReminders())->name('meetups:remind')->everyFiveMinutes()->withoutOverlapping();
Schedule::call(fn (MeetupService $s) => $s->completeFinished())->name('meetups:complete')->everyFifteenMinutes();
Schedule::call(fn (ActivityLogger $s) => $s->prune())->name('activity:prune')->daily();
Schedule::call(fn (AppTracker $s) => $s->prune())->name('events:prune')->daily();
Schedule::command('sanctum:prune-expired --hours=24')->daily();
