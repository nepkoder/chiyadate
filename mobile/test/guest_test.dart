import 'dart:convert';
import 'dart:typed_data';

import 'package:chiyadate/app/app.dart';
import 'package:chiyadate/app/di.dart';
import 'package:chiyadate/core/services/google_auth.dart';
import 'package:chiyadate/core/services/session.dart';
import 'package:chiyadate/data/repositories/repositories.dart';
import 'package:chiyadate/features/auth/sign_in_page.dart';
import 'package:chiyadate/features/create/create_page.dart';
import 'package:chiyadate/features/people/person_page.dart';
import 'package:chiyadate/features/setup/setup_page.dart';
import 'package:chiyadate/features/shell/shell_page.dart';
import 'package:chiyadate/features/verify/verify_page.dart';
import 'package:dio/dio.dart';
import 'package:flutter/services.dart' show MethodChannel;
import 'package:flutter/widgets.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart' show FilledButton, TextField;
import 'package:shared_preferences/shared_preferences.dart';

/// A small stand-in for our server: refuses what needs an account, like the real one.
class _Server implements HttpClientAdapter {
  final calls = <String>[];
  final sent = <Object?>[];
  bool complete = true, fits = true, online = true;
  String verification = 'approved';
  String? next;
  Map<String, dynamic>? newTime = {'starts_at': '2030-01-05T11:15:00Z', 'by_me': false};
  String meetsAt = '2030-01-04T10:15:00Z';

  Map<String, dynamic> get meetup => {
        'id': 7, 'people': [person('Asha Rai')], 'purpose': 'friendship', 'status': 'upcoming', 'starts_at': meetsAt, 'venue_name': 'Patan cafe',
        'can_change_time': true, 'new_time': newTime,
      };

  Map<String, dynamic> agree() {
    meetsAt = newTime!['starts_at'] as String;
    newTime = null;
    return meetup;
  }

  Map<String, dynamic> person(String name) => {
        'id': 'asha', 'name': name, 'age': 26, 'bio': 'Tea and hills', 'accepts_invitations': true, 'connection': 'none',
        'purposes': ['friendship'], 'interests': [{'id': 1, 'name': 'Music'}],
      };

  Map<String, dynamic> get me => {
        'id': 'me', 'name': 'Bibek', 'email': 'b@x.test', 'profile_complete': complete, 'verification': {'status': verification, 'next': next}, 'interest_ids': [1],
        'preferences': {'purposes': ['friendship'], 'meet_men': true, 'meet_women': true, 'meet_others': true, 'min_age': 18, 'max_age': 99},
        'privacy': {'is_discoverable': true, 'allow_invitations': true, 'show_age': true},
        'teas': {'favourite_id': null, 'second_id': null, 'to_try_ids': <int>[]},
      };

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? body, Future<void>? cancel) async {
    final path = options.path, signedIn = options.headers.containsKey('Authorization');
    calls.add('${options.method} $path');
    if (!online) throw DioException.connectionError(requestOptions: options, reason: 'offline');
    if (path == 'messages' || path.endsWith('/time/agree')) sent.add(options.data);
    final open = path.startsWith('guest/') || path == 'catalogue' || path == 'messages' || path == 'auth/google';
    if (!open && !signedIn) return _reply({'message': 'Please sign in again.', 'code': 'signed_out'}, 401);
    if (path == 'people/asha' && !fits) return _reply({'message': 'Gone', 'code': 'not_found'}, 404);
    return _reply({
      'data': switch (path) {
        'catalogue' => {'interests': [{'id': 1, 'name': 'Music'}], 'teas': <Object>[], 'topics': <Object>[], 'features': <Object>[], 'support_email': 'a@x.test', 'stores': {'android': 'https://play.test/app', 'ios': null}},
        'auth/google' => {'token': 'abc', 'is_new': !complete, 'user': me},
        'guest/people' => [person('Asha')],
        'guest/people/asha' => person('Asha'),
        'me' => me,
        'discover' => [person('Asha Rai')],
        'people/asha' => person('Asha Rai'),
        'badges' => {'notifications': 0, 'invitations': 0, 'meetups': newTime == null ? 0 : 1},
        'meetups/7' => meetup,
        'meetups/7/time/agree' => agree(),
        'notifications' => [
            for (final (i, (type, target)) in const [('photo_rejected', 'verify'), ('verified', 'people'), ('announcement', 'notifications')].indexed)
              {'id': '$i', 'type': type, 'title': 'About $type', 'body': 'Text', 'target': target, 'target_id': null, 'is_read': false, 'created_at': '2026-01-01T10:00:00Z'},
          ],
        'meetups' => [if (options.queryParameters['status'] == 'upcoming') meetup],
        'invitations' || 'guest/spots' => <Object>[],
        'me/profile' => me,
        'me/preferences' => me..['profile_complete'] = complete = true,
        _ => <String, Object>{},
      },
    }, 200);
  }

  ResponseBody _reply(Object data, int status) =>
      ResponseBody.fromString(jsonEncode(data), status, headers: {Headers.contentTypeHeader: [Headers.jsonContentType]});

  @override
  void close({bool force = false}) {}
}

class _Google implements GoogleAuth {
  bool agrees = true;

  @override
  Future<GoogleProfile?> signIn() async => agrees ? (email: 'b@x.test', name: 'Bibek', photoUrl: null, id: '1') : null;

  @override
  Future<void> signOut() async {}
}

void main() {
  late _Server server;
  late _Google google;

  Future<void> settle(WidgetTester tester) async {
    for (var i = 0; i < 12; i++) {
      await tester.pump(const Duration(milliseconds: 100)); // the steam never stops, so pumpAndSettle would not return
    }
  }

  Future<void> open(WidgetTester tester, {bool online = true}) async {
    tester.view.physicalSize = const Size(412, 915) * 2;
    tester.view.devicePixelRatio = 2;
    addTearDown(tester.view.reset);
    GoogleFonts.config.allowRuntimeFetching = false;
    SharedPreferences.setMockInitialValues({});
    FlutterSecureStorage.setMockInitialValues({});
    server = _Server()..online = online;
    google = _Google();
    await tester.runAsync(() async {
      await initializeDateFormatting();
      await setUpServices(googleAuth: google, dio: Dio(BaseOptions(baseUrl: 'http://x.test/'))..httpClientAdapter = server);
    });
    await tester.pumpWidget(const ChiyaDateApp());
    await settle(tester);
    await tester.runAsync(GoogleFonts.pendingFonts);
    for (var i = 0; i < 3; i++) {
      await settle(tester); // the splash pours a glass first
    }
  }

  /// Ends the timers of the tabs, and forgets everything for the next test.
  Future<void> close(WidgetTester tester) async {
    await tester.pump(const Duration(seconds: 8)); // toasts
    await tester.pumpWidget(const SizedBox());
    await tester.pump(const Duration(seconds: 1));
    await Get.deleteAll(force: true);
    Get.reset();
    await sl.reset();
  }

  Future<void> tap(WidgetTester tester, Finder what) async {
    await tester.tap(what.hitTestable().first);
    await settle(tester);
  }

  testWidgets('the very first start opens the main page, not a sign-in', (tester) async {
    await open(tester);
    expect(find.byType(SignInPage), findsNothing);
    expect(find.byType(ShellPage), findsOneWidget);
    expect(find.text('Asha, 26'), findsOneWidget);
    expect(find.text('Tea and hills'), findsOneWidget);
    await close(tester);
  });

  testWidgets('the sign-in page fits a small phone, each step on one line', (tester) async {
    await open(tester);
    tester.view.physicalSize = const Size(320, 568) * 2;
    await tap(tester, find.text('Sign in'));
    expect(find.byType(SignInPage), findsOneWidget);
    for (final step in ['Find someone', 'Send invite', 'Meet for Chiya']) {
      expect(tester.widget<Text>(find.text(step)).maxLines, 1);
    }
    await close(tester); // an overflow would have failed the test
  });

  testWidgets('a guest can open every tab and a profile, and the server never has to refuse', (tester) async {
    await open(tester);
    expect(find.byType(SignInPage), findsNothing);
    for (final (tab, text) in [('Invitations', 'Your invitations will be here'), ('My Chiya', 'Your Chiya plans will be here'), ('Explore', 'Nothing to explore yet'), ('Profile', 'You are looking around'), ('Discover', 'Asha, 26')]) {
      await tap(tester, find.text(tab));
      expect(find.text(text).hitTestable(), findsOneWidget, reason: tab);
    }
    await tap(tester, find.text('Asha, 26'));
    expect(find.byType(PersonPage), findsOneWidget);
    expect(server.calls.where((c) => !c.contains(' guest/') && !c.endsWith('catalogue')), isEmpty);
    await close(tester);
  });

  testWidgets('inviting asks for a sign-in, then goes on with the same person', (tester) async {
    await open(tester);
    await tap(tester, find.text('Asha, 26'));
    await tap(tester, find.text('Invite Asha'));
    expect(find.text('Sign in to send an invitation'), findsOneWidget);
    await tap(tester, find.text('Continue with Google'));
    expect(find.byType(CreatePage), findsOneWidget);
    expect(tester.widget<CreatePage>(find.byType(CreatePage)).person!.name, 'Asha Rai');
    expect(server.calls, containsAllInOrder(['POST auth/google', 'GET people/asha']));
    await close(tester);
  });

  testWidgets('changing your mind leads back to the same page', (tester) async {
    await open(tester);
    await tap(tester, find.text('Asha, 26'));
    google.agrees = false;
    await tap(tester, find.text('Invite Asha'));
    await tap(tester, find.text('Continue with Google'));
    expect(find.byType(SignInPage), findsOneWidget);
    await tap(tester, find.text('Not now'));
    expect(find.byType(PersonPage).hitTestable(), findsOneWidget);
    expect(find.byType(CreatePage), findsNothing);
    await close(tester);
  });

  testWidgets('people who do not fit each other are told so before they write an invitation', (tester) async {
    await open(tester);
    server.fits = false;
    await tap(tester, find.text('Asha, 26'));
    await tap(tester, find.text('Invite Asha'));
    await tap(tester, find.text('Continue with Google'));
    expect(find.textContaining('are not a match'), findsOneWidget);
    expect(find.byType(CreatePage), findsNothing);
    expect(find.byType(PersonPage), findsNothing);
    await close(tester);
  });

  testWidgets('a new person sets up a profile first, and can leave that for later', (tester) async {
    await open(tester);
    server.complete = false;
    await tap(tester, find.text('Invite'));
    await tap(tester, find.text('Continue with Google'));
    expect(find.byType(SetupPage), findsOneWidget);
    await tap(tester, find.text('Not now'));
    expect(find.byType(CreatePage), findsNothing);
    expect(find.text('Asha, 26').hitTestable(), findsOneWidget);
    expect(find.text('Finish profile').hitTestable(), findsWidgets);
    await close(tester);
  });

  testWidgets('tabs work after signing in on top of them, and are empty again after signing out', (tester) async {
    await open(tester);
    await tap(tester, find.text('Invitations'));
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    expect(find.text('No invitations yet').hitTestable(), findsOneWidget);
    expect(sl<Session>().isMember, isTrue);
    await tap(tester, find.text('Discover'));
    expect(find.text('Asha Rai, 26').hitTestable(), findsOneWidget);

    await tap(tester, find.text('Profile').last);
    await tester.drag(find.text('Settings').hitTestable(), const Offset(0, -600));
    await settle(tester);
    await tap(tester, find.text('Sign out'));
    await tap(tester, find.widgetWithText(FilledButton, 'Sign out'));
    expect(find.text('You are looking around').hitTestable(), findsOneWidget);
    server.calls.clear();
    await tap(tester, find.text('Discover'));
    expect(find.text('Asha Rai, 26'), findsNothing);
    expect(find.text('Asha, 26').hitTestable(), findsOneWidget);
    await tap(tester, find.text('Invitations'));
    expect(find.text('Your invitations will be here').hitTestable(), findsOneWidget);
    expect(server.calls.where((c) => !c.contains(' guest/')), isEmpty);
    await close(tester);
  });

  /// Plays the location part of the phone.
  void phoneAt(WidgetTester tester, {required bool allowed}) {
    const channel = MethodChannel('flutter.baseflow.com/geolocator');
    tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(channel, (call) async => switch (call.method) {
          'isLocationServiceEnabled' => true,
          'checkPermission' => 0,
          'requestPermission' => allowed ? 2 : 0,
          'getCurrentPosition' => {'latitude': 27.717245, 'longitude': 85.323959, 'timestamp': 0, 'accuracy': 5.0, 'altitude': 0.0, 'heading': 0.0, 'speed': 0.0, 'speed_accuracy': 0.0},
          _ => null,
        });
    addTearDown(() => tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(channel, null));
  }

  for (final allowed in [true, false]) {
    testWidgets('setup is two short screens, then the photo and face check, location allowed: $allowed', (tester) async {
      phoneAt(tester, allowed: allowed);
      await open(tester);
      server
        ..complete = false
        ..verification = 'none'
        ..next = 'photo';
      await tap(tester, find.text('Invite'));
      await tap(tester, find.text('Continue with Google'));
      expect(find.text('About me'), findsNothing); // can be written later
      await tap(tester, find.text('Choose your birthday'));
      await tap(tester, find.text('2000'));
      await tap(tester, find.text('OK'));
      await tap(tester, find.text('Man'));
      await tap(tester, find.text('Next'));
      await tap(tester, find.text('Networking'));
      await tap(tester, find.text('Next'));
      expect(server.calls, containsAllInOrder(['PUT me/profile', 'PUT me/preferences']));
      expect(server.calls.contains('PUT me/location'), allowed);
      expect(find.textContaining(RegExp('location|area', caseSensitive: false)), findsNothing);
      expect(find.text('Show that it is you'), findsOneWidget);
      expect(find.text('Add your photo'), findsOneWidget);

      await tap(tester, find.text('Later'));
      expect(find.byType(CreatePage), findsNothing);
      await close(tester);
    });
  }

  testWidgets('before the photo check people can look around, but not invite', (tester) async {
    await open(tester);
    server
      ..verification = 'none'
      ..next = 'face';
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    expect(find.text('Asha, 26').hitTestable(), findsOneWidget); // still the guest's view, without family names
    expect(find.text('One step left before you can meet people.'), findsOneWidget);
    expect(server.calls, isNot(contains('GET discover')));

    await tap(tester, find.text('Invite'));
    expect(find.byType(CreatePage), findsNothing);
    expect(find.text('Scan my face'), findsOneWidget);

    // An admin approves while the page is open.
    server
      ..verification = 'approved'
      ..next = null;
    sl<Session>().refresh().ignore();
    await settle(tester);
    expect(find.text('You are verified!'), findsOneWidget);
    await tap(tester, find.text('Start meeting people'));
    await tap(tester, find.byIcon(LucideIcons.x));
    expect(server.calls, contains('GET discover'));
    await close(tester);
  });

  testWidgets('a photo that an admin looks at is explained, not asked for again', (tester) async {
    await open(tester);
    server.verification = 'review';
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    expect(find.textContaining('We are checking your photo'), findsOneWidget);
    await tap(tester, find.text('Asha, 26'));
    await tap(tester, find.text('Invite Asha'));
    expect(find.text('We are taking a look'), findsOneWidget);
    await tap(tester, find.text('Got it'));
    expect(find.byType(PersonPage), findsOneWidget);
    await close(tester);
  });

  testWidgets('without internet the splash offers to try again', (tester) async {
    await open(tester, online: false);
    expect(find.byType(ShellPage), findsNothing);
    server.online = true;
    await tap(tester, find.text('Try again'));
    await settle(tester);
    await settle(tester);
    expect(find.byType(ShellPage), findsOneWidget);
    expect(find.text('Asha, 26'), findsOneWidget);
    await close(tester);
  });

  Future<void> openFromProfile(WidgetTester tester, String row) async {
    await tap(tester, find.text('Profile').last);
    await tester.ensureVisible(find.text(row));
    await settle(tester);
    await tap(tester, find.text(row));
  }

  testWidgets('a guest can ask a question, and says where to answer', (tester) async {
    await open(tester);
    await openFromProfile(tester, 'Contact us');
    await tap(tester, find.text('Tea shop or partner'));
    await tester.enterText(find.byType(TextField).at(0), 'Can my shop join?');
    await tap(tester, find.text('Send'));
    expect(server.sent, isEmpty); // no address yet

    await tester.enterText(find.byType(TextField).at(1), 'Maya');
    await tester.enterText(find.byType(TextField).at(2), 'maya@');
    await tap(tester, find.text('Send'));
    expect(server.sent, isEmpty);

    await tester.enterText(find.byType(TextField).at(2), 'maya@x.test');
    await tap(tester, find.text('Send'));
    expect(server.sent.single, {'kind': 'contact', 'topic': 'business', 'message': 'Can my shop join?', 'name': 'Maya', 'email': 'maya@x.test'});
    expect(find.byType(SignInPage), findsNothing);
    await tap(tester, find.text('Done'));
    expect(find.text('Rate the app'), findsOneWidget);
    await close(tester);
  });

  testWidgets('a new meetup time counts only after agreeing', (tester) async {
    await open(tester);
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    await tap(tester, find.text('My Chiya'));
    await tap(tester, find.text('New time, please answer'));
    expect(find.text('Asha suggested a new time'), findsOneWidget);
    expect(find.textContaining('4:00'), findsOneWidget); // still the agreed time
    expect(find.text('Change time'), findsOneWidget);

    await tap(tester, find.text('Agree'));
    expect(server.sent.single, {'starts_at': '2030-01-05T11:15:00.000Z'});
    expect(find.text('Asha suggested a new time'), findsNothing);
    expect(find.textContaining('5:00'), findsOneWidget);
    await close(tester);
  });

  testWidgets('the history opens what each message is about', (tester) async {
    await open(tester);
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    await tap(tester, find.byIcon(LucideIcons.bell));
    expect(server.calls, contains('POST notifications/read'));

    await tap(tester, find.text('About announcement'));
    expect(find.text('About announcement'), findsOneWidget); // all of it can be read right here
    await tap(tester, find.text('About photo_rejected'));
    expect(find.byType(VerifyPage), findsOneWidget);
    Get.back<void>();
    await settle(tester);
    await tap(tester, find.text('About verified'));
    expect(find.byType(ShellPage), findsOneWidget);
    expect(find.text('About verified'), findsNothing);
    await close(tester);
  });

  testWidgets('a member gives feedback without typing who they are', (tester) async {
    await open(tester);
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    await openFromProfile(tester, 'Give feedback');
    expect(find.byType(TextField), findsOneWidget);
    await tap(tester, find.byIcon(LucideIcons.coffee).at(3));
    await tap(tester, find.text('An idea'));
    await tap(tester, find.text('Send'));
    expect(server.sent.single, {'kind': 'feedback', 'topic': 'idea', 'rating': 4});
    expect(find.text('Thank you!'), findsOneWidget);
    await close(tester);
  });
}
