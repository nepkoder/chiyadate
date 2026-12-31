<?php

/*
 | API route name => what the admin reads in the daily activity log.
 | Routes that are not listed (background polling, lists of options) are not logged.
 */
return [
    'auth.google' => 'Signed in with Google',
    'auth.logout' => 'Signed out',

    'me.profile' => 'Updated profile',
    'me.preferences' => 'Updated who to meet',
    'me.privacy' => 'Updated privacy',
    'me.teas' => 'Updated tea choices',
    'me.photo' => 'Uploaded a photo',
    'me.face' => 'Scanned their face',
    'me.location' => 'Allowed the location',
    'me.locale' => 'Changed language',
    'me.destroy' => 'Deleted account',

    'guest.people' => 'Browsed people as a guest',
    'guest.person' => 'Viewed a profile as a guest',
    'guest.spots' => 'Browsed Chiya Spots as a guest',

    'messages.store' => 'Wrote to the team',

    'discover' => 'Browsed people',
    'people.show' => 'Viewed a profile',
    'people.block' => 'Blocked someone',
    'people.unblock' => 'Unblocked someone',
    'people.report' => 'Reported someone',

    'invitations.index' => 'Opened invitations',
    'invitations.store' => 'Sent an invitation',
    'invitations.accept' => 'Accepted an invitation',
    'invitations.decline' => 'Declined an invitation',
    'invitations.suggest' => 'Suggested another time',
    'invitations.withdraw' => 'Withdrew an invitation',

    'meetups.index' => 'Opened My Chiya',
    'meetups.show' => 'Viewed a meetup',
    'meetups.time' => 'Suggested a new meetup time',
    'meetups.time.agree' => 'Agreed to a new meetup time',
    'meetups.time.keep' => 'Kept the meetup time',
    'meetups.cancel' => 'Cancelled a meetup',
    'meetups.feedback' => 'Left meetup feedback',

    'spots.index' => 'Browsed Chiya Spots',
    'notifications.index' => 'Opened notifications',

    // Admin panel
    'admin.logout' => 'Admin signed out',
    'admin.users.suspend' => 'Suspended an account',
    'admin.users.reactivate' => 'Reactivated an account',
    'admin.photos.approve' => 'Approved a photo',
    'admin.photos.reject' => 'Rejected a photo',
    'admin.reports.update' => 'Closed a report',
    'admin.users.export' => 'Exported people',
    'admin.invitations.export' => 'Exported invitations',
    'admin.meetups.export' => 'Exported meetups',
    'admin.feedback.check' => 'Checked meetup feedback',
    'admin.messages.update' => 'Handled a message',
    'admin.admins.store' => 'Added an admin',
    'admin.admins.destroy' => 'Removed an admin',
    'admin.admins.password' => 'Changed their admin password',
    'admin.push.store' => 'Sent a notification',
    'admin.features.update' => 'Changed an Explore section',
    'admin.catalogue.store' => 'Added a list item',
    'admin.catalogue.update' => 'Updated a list item',
    'admin.catalogue.destroy' => 'Removed a list item',
    'admin.legal.update' => 'Changed the terms or privacy page',
    'admin.venues.store' => 'Added a Chiya Spot',
    'admin.venues.update' => 'Updated a Chiya Spot',
    'admin.venues.destroy' => 'Removed a Chiya Spot',
];
