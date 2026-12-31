<?php

/* What the app may report, and how an admin reads it. Anything else is refused. */
return [
    'keep_days' => (int) env('TRACKING_DAYS', 180),

    'screens' => [
        'sign_in' => 'Sign in',
        'setup' => 'Profile setup', 'verify' => 'Verify yourself', 'face_scan' => 'Face scan',
        'discover' => 'Discover', 'invitations' => 'Invitations', 'my_chiya' => 'My Chiya', 'explore' => 'Explore', 'profile' => 'Profile',
        'person' => 'A person', 'create' => 'Create meetup', 'invitation' => 'An invitation', 'meetup' => 'A meetup', 'notifications' => 'Notifications',
        'spots' => 'Chiya Spots', 'teas' => 'Chiya Menu', 'topics' => 'Guff Topics',
        'edit_profile' => 'Edit profile', 'preferences' => 'Who to meet', 'personality' => 'Chiya personality',
        'privacy' => 'Privacy', 'safety' => 'Safety', 'settings' => 'Settings', 'help' => 'Help',
        'feedback' => 'App feedback', 'contact' => 'Contact us',
    ],

    'events' => [
        'screen' => 'Opened',
        'app_open' => 'Opened the app',
        'app_close' => 'Left the app',
        'signin_asked' => 'Was asked to sign in',
        'setup_step' => 'Reached a profile setup step',
        'create_step' => 'Reached an invitation step',
        'filter' => 'Filtered people',
        'search' => 'Searched',
        'photo' => 'Chose a photo',
        'face_scan' => 'Started a face scan',
        'map' => 'Opened a map',
        'topic' => 'Picked a guff topic',
        'notification' => 'Opened a notification',
        'language' => 'Switched language',
        'theme' => 'Switched theme',
        'rate' => 'Went to the store to rate the app',
        'problem' => 'Saw a problem message',
    ],

    // Steps in order, for the funnels.
    'setup_steps' => ['about' => 'About you', 'looking' => 'Looking for', 'verify' => 'Photo and face', 'done' => 'Finished'],
    'create_steps' => ['purpose' => 'Purpose', 'person' => 'Person', 'time' => 'Date and time', 'place' => 'Place', 'note' => 'Note', 'review' => 'Review', 'sent' => 'Sent'],
];
