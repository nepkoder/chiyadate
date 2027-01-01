# Chiya Date: the app

Flutter with GetX (state and routes), GetIt (services), Dio, Firebase and Lottie.

## Run it

```bash
flutter pub get
flutter run                                                          # uses the live server
flutter run --dart-define=API_URL=http://10.0.2.2:8000/api/v1        # Android emulator, server on this computer
flutter run --dart-define=API_URL=http://192.168.1.20:8000/api/v1    # a real phone, server on this computer: its address
flutter run -t lib/main_demo.dart                                    # signs in as a demo person, without Google
flutter build apk                                                    # release, to install directly
flutter build appbundle                                              # release, for the Play Store
```

Every build uses `https://chiya.fantasynepal.online` unless you pass another `API_URL` (see `lib/core/config.dart`). Release builds only accept `https` servers.

The release key is `android/app/chiyadate.jks`, with its alias and passwords in `android/key.properties` (`storeFile`, `storePassword`, `keyAlias`, `keyPassword`). Neither is in git. Keep a copy of both: without them, nobody can publish an update of the app.

## Google sign-in on Android

Add the SHA-1 of the signing key to the Android app in the Firebase console, then replace `android/app/google-services.json` with the new download. Without it Google sign-in ends with an error. iOS needs its own `GoogleService-Info.plist`.

## Push messages

`lib/core/services/push.dart` registers the phone, for members and for guests. The phone asks for permission after sign-in, or after a guest looked at somebody. A tap opens what the message is about (`openTarget` in `lib/app/routes.dart`). Android shows them in the channel `chiya`, made in `MainActivity.kt`.

iPhones also need `GoogleService-Info.plist`, the capability *Push Notifications* in Xcode, and an Apple push key (APNs) in the Firebase console.

## Guests and members

The app opens without an account. Reading is free; anything that needs an account goes through `ensureMember()` in `lib/app/member_gate.dart`, which signs in, finishes the profile and then carries on. Use it (or `openAsMember`) for every new action or page of that kind.

## Where things are

| Part | Place |
| --- | --- |
| Start, routes, services | `lib/app` |
| Theme, API client, shared widgets | `lib/core` |
| Models and repositories | `lib/data` |
| Screens, one folder each | `lib/features` |
| Texts | `assets/i18n/en.json`, `np.json` (the phone's language, or the choice in Settings) |
| Colours | `lib/core/theme/colors.dart` |

The Android icon is made by hand in `android/app/src/main/res/mipmap-*`. After changing the logo in `assets/brand`: `dart run flutter_launcher_icons` (iPhone and web) and `dart run flutter_native_splash:create`.
