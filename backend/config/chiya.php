<?php

return [
    // Times are stored in UTC. This zone is used for daily logs and admin screens.
    'timezone' => env('CHIYA_TIMEZONE', 'Asia/Kathmandu'),
    'locales' => ['en', 'ne'],
    'support_email' => env('SUPPORT_EMAIL', 'support@chiyadate.test'),

    // Where "Rate the app" leads. Hidden in the app while a link is empty.
    'stores' => [
        'android' => env('PLAY_STORE_URL', 'https://play.google.com/store/apps/details?id=com.bizsoft.chiyadate'),
        'ios' => env('APP_STORE_URL'), // https://apps.apple.com/app/id…, known once the app is in the App Store
    ],

    'min_age' => 18,

    'invitations' => [
        'per_day' => 5,             // new invitations one person may send in 24 hours, withdrawn ones included
        'decline_pause_days' => 7,  // wait after a decline before inviting the same person
        'max_unanswered' => 2,      // to one person, withdrawn or expired, within the days below
        'unanswered_pause_days' => 7,
        'expire_after_days' => 7,   // unanswered invitations expire (or at the proposed time)
        'min_notice_hours' => 2,
        'max_days_ahead' => 30,
        'max_time_changes' => 6,
        'gap_minutes' => 60,        // two meetups of one person are at least this far apart
    ],

    'meetups' => [
        'completed_after_hours' => 3,
        'max_time_changes' => 6,
    ],

    'activity' => [
        'path' => storage_path('logs/activity'),
        'keep_days' => (int) env('ACTIVITY_LOG_DAYS', 90),
    ],

    // The service in the photo-check folder. Without it every photo waits for an admin.
    'photo_check' => [
        'url' => env('PHOTO_CHECK_URL'),
        'key' => env('PHOTO_CHECK_KEY'),
    ],

    // Push notifications only. Leave empty to use in-app notifications alone.
    'firebase' => [
        'project_id' => env('FIREBASE_PROJECT_ID'),
        'credentials' => env('FIREBASE_CREDENTIALS') ? base_path(env('FIREBASE_CREDENTIALS')) : null, // service account JSON, relative to the project
    ],

    // Whole words that are never allowed in bios and invitation notes.
    'blocked_words' => [
        'sex', 'sexy', 'nude', 'nudes', 'naked', 'escort', 'hookup', 'xxx', 'porn',
        'fuck', 'bitch', 'whore', 'slut', 'randi', 'muji', 'machikne', 'रण्डी', 'मुजी', 'माचिक्ने',
    ],
];
