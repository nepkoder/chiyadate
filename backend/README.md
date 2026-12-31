# Chiya Date: API and admin

Laravel 13, MySQL 8, Blade, Tailwind 4 and Livewire (page changes without a browser refresh).

## Run it

```bash
composer install
npm install
cp .env.example .env        # fill in DB_*, ADMIN_EMAIL, ADMIN_PASSWORD
php artisan key:generate
php artisan storage:link
php artisan migrate --seed  # lists, features and the admin account
npm run build

composer serve              # http://localhost:8000/admin, with PHP's code cache on
php artisan queue:work      # sends push messages
php artisan schedule:work   # expires invitations, completes meetups, reminders
```

`composer serve` listens on all network addresses, so a phone on the same Wi-Fi can reach it.

## Demo people

```bash
php artisan db:seed --class=DemoSeeder   # refused in production
php artisan chiya:clear-demo             # removes everything it added; admins and lists stay
```

## Photo and face check

Only approved people are shown in the app and can invite others. The service in [`../photo-check`](../photo-check/README.md) decides that when it is sure, and an admin when it is not. Set `PHOTO_CHECK_URL` and `PHOTO_CHECK_KEY`; without them every photo waits for an admin. Its health, numbers and log are in the admin panel on the right of **Photo review**.

## Rules between two people

- One open invitation between two people, and one planned meetup at a time. Ten new invitations a day.
- After a decline the sender waits 7 days. Two invitations to the same person without an answer: also 7 days.
- Nobody can have two meetups within an hour, and only approved people can be met.
- A block works both ways: no profile, no invitation, open invitations are closed without a message, planned meetups are cancelled. The blocked person can still report the other.

The limits are in `config/chiya.php`. Everything that depends on what two people have planned starts with `User::lockTogether()`, so two taps at the same moment cannot get around a rule.

## Push messages

Put the Firebase service account in `storage/app/private/firebase/service-account.json` and its project ID in `FIREBASE_PROJECT_ID`. The file is not in git; keep it that way. The key must be of the same Firebase project as the app's `google-services.json`.

| When | Who gets it |
| --- | --- |
| Someone sends an invitation, suggests a new time, accepts, declines or cancels | The other person |
| Someone suggests a new time for an accepted meetup | The other person; the old time stays until they agree. The answer goes back to who asked |
| A day and two hours before a meetup | Both |
| An admin approves or rejects a photo | The owner |
| An admin writes under **Notifications** | Everyone, all members, guests, one person, or a group |

- All texts are in `AppNotification`. Members also find every message under the bell in the app; guests only get the push.
- `php artisan queue:work` must always run: it sends the push messages, one job for each phone (`SendPush`), and tries again up to three times when Firebase or the network has a problem. After an update run `php artisan queue:restart`.
- `php artisan schedule:work` (or a cron job for `schedule:run`) sends the reminders.
- Nothing arrives? Look at **Notifications** in the admin panel (is the service connected, are there phones?), then for "Push notification failed" in `storage/logs`.

## Tests

Tests use the MySQL database `chiya_date_test`. Create it once, then run `php artisan test`.

## Where things are

| Part | Place |
| --- | --- |
| App API (`/api/v1`) | `routes/api.php`, `app/Http/Controllers/Api/V1` |
| Looking around without an account (`/api/v1/guest`) | `GuestController`, `GuestPersonResource`, rules in `DiscoveryService` |
| Feedback and questions from the app (`/api/v1/messages`) | `Api/V1/MessageController`, `SupportMessage`; read in the admin panel under Messages |
| Admin pages | `routes/web.php`, `app/Http/Controllers/Admin`, `resources/views/admin` |
| Rules for inviting and meeting | `app/Services`, limits in `config/chiya.php` |
| Photo and face check, Approved / Review / Rejected | `PhotoService`, `PhotoScanner`, `app/Enums/Verification.php`; live pictures wait in `storage/app/private/selfies` until an admin has decided |
| What the app may report about its use | `config/tracking.php` |
| Daily activity files | `storage/logs/activity`, shown under Activity log. Guests appear by the random ID of their phone (`X-Guest`) |

## Before going live

How to install it on Ubuntu with Apache, with or without demo data: [DEPLOY.md](DEPLOY.md).

- Google sign-in is **not** checked by the server (a project decision). Anyone who calls the API with somebody's email is signed in as that person. Check the Firebase ID token in `GoogleSignInService` before real people use the app.
- Run the photo check and try it with your own pictures: `python -m app.check`.
- Set a strong admin password with `php artisan chiya:admin` (the same email again sets a new password) and use a MySQL account other than `root`.
- Set `APP_ENV=production`, `APP_DEBUG=false` and an `https` `APP_URL`.
