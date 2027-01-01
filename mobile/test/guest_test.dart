import 'dart:convert';
import 'dart:io' show File;

import 'package:chiyadate/app/app.dart';
import 'package:chiyadate/app/di.dart';
import 'package:chiyadate/core/services/google_auth.dart';
import 'package:chiyadate/core/services/pulse.dart';
import 'package:chiyadate/core/services/session.dart';
import 'package:chiyadate/core/widgets/common.dart' show Face;
import 'package:chiyadate/core/widgets/page_parts.dart' show Segments;
import 'package:chiyadate/core/widgets/photo_viewer.dart';
import 'package:chiyadate/data/repositories/repositories.dart';
import 'package:chiyadate/features/auth/sign_in_page.dart';
import 'package:chiyadate/features/create/create_page.dart';
import 'package:chiyadate/features/people/person_page.dart';
import 'package:chiyadate/features/setup/profile_form.dart' show MyFace;
import 'package:chiyadate/features/setup/setup_page.dart';
import 'package:chiyadate/features/shell/shell_page.dart';
import 'package:chiyadate/features/verify/verify_page.dart';
import 'package:dio/dio.dart';
import 'package:flutter/services.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:get/get.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:image_picker_platform_interface/image_picker_platform_interface.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart' show AppBar, CircularProgressIndicator, FilledButton, InteractiveViewer, TextField;
import 'package:shared_preferences/shared_preferences.dart';

/// A small stand-in for our server: refuses what needs an account, like the real one.
class _Server implements HttpClientAdapter {
  final calls = <String>[];
  final sent = <Object?>[];
  bool complete = true, fits = true, online = true;
  String verification = 'approved';
  String? next, refusal, theirPhoto;
  Map<String, dynamic>? photo;
  Map<String, dynamic>? newTime = {'starts_at': '2030-01-05T11:15:00Z', 'by_me': false};
  int? invitesLeft;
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
        'id': 'asha', 'name': name, 'age': 26, 'bio': 'Tea and hills', 'photo_url': theirPhoto, 'accepts_invitations': true, 'connection': 'none',
        'purposes': ['friendship'], 'interests': [{'id': 1, 'name': 'Music'}],
      };

  Map<String, dynamic> get me => {
        'id': 'me', 'name': 'Bibek', 'email': 'b@x.test', 'profile_complete': complete, 'verification': {'status': verification, 'next': next}, 'interest_ids': [1], 'photo': photo,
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
    if (path == 'me/photo') {
      await Future<void>.delayed(const Duration(seconds: 2));
      if (refusal != null) return _reply({'message': refusal, 'code': 'photo_refused'}, 422);
      photo = {'url': 'http://x.test/storage/profiles/new.jpg', 'status': 'pending'};
      next = 'face';
    }
    return _reply({
      'data': switch (path) {
        'catalogue' => {'interests': [{'id': 1, 'name': 'Music'}], 'teas': <Object>[], 'features': <Object>[], 'support_email': 'a@x.test', 'stores': {'android': 'https://play.test/app', 'ios': null}},
        'auth/google' => {'token': 'abc', 'is_new': !complete, 'user': me},
        'guest/people' => [person('Asha')],
        'guest/people/asha' => person('Asha'),
        'me' || 'me/photo' => me,
        'discover' => [person('Asha Rai')],
        'people/asha' => person('Asha Rai'),
        'badges' => {'notifications': 0, 'invitations': 0, 'meetups': newTime == null ? 0 : 1, if (invitesLeft != null) 'invites': {'left': invitesLeft, 'per_day': 5}},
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
  Future<GoogleProfile?> signIn() async => agrees ? (email: 'b@x.test', name: 'Bibek', id: '1') : null;

  @override
  Future<void> signOut() async {}
}

/// Always picks the same photo from the gallery.
class _Gallery extends ImagePickerPlatform {
  static final photo = File('assets/brand/google.png').readAsBytesSync();

  @override
  Future<XFile?> getImageFromSource({required ImageSource source, ImagePickerOptions options = const ImagePickerOptions()}) async => XFile.fromData(photo);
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

  testWidgets('back leads to Discover first, then asks before closing the app', (tester) async {
    await open(tester);
    tester.view.physicalSize = const Size(320, 568) * 2;
    var closed = 0;
    tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(SystemChannels.platform, (call) async {
      if (call.method == 'SystemNavigator.pop') closed++;
      return null;
    });
    addTearDown(() => tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(SystemChannels.platform, null));
    Future<void> back() async {
      await tester.binding.handlePopRoute();
      await settle(tester);
    }

    final question = find.text('Leave Chiya Date?');
    for (final tab in ['Invitations', 'My Chiya', 'Explore', 'Profile']) {
      await tap(tester, find.text(tab).last);
      await back();
      expect(ShellController.to.tab.value, 0, reason: tab);
      expect(question, findsNothing, reason: tab);
    }

    await tap(tester, find.text('Asha, 26')); // a page on top just closes
    await back();
    expect(find.byType(PersonPage), findsNothing);
    expect(question, findsNothing);

    await back();
    expect(question.hitTestable(), findsOneWidget);
    await back(); // closes the question, not the app
    expect(question, findsNothing);

    await back();
    await tap(tester, find.text('Stay'));
    expect(question, findsNothing);
    expect(closed, 0);

    await back();
    await tap(tester, find.text('Exit'));
    expect(closed, 1);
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

  testWidgets('with no invitations left today, people hear it before they write one', (tester) async {
    await open(tester);
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    server.invitesLeft = 0;
    await tap(tester, find.text('Invite for Chiya'));
    expect(find.text('That is all for today'), findsOneWidget);
    expect(find.textContaining('5 invitations a day'), findsOneWidget);
    await tap(tester, find.text('Got it'));
    expect(find.byType(CreatePage), findsNothing);

    server.invitesLeft = 1; // one more is possible
    await tap(tester, find.text('Invite for Chiya'));
    expect(find.text('That is all for today'), findsNothing);
    expect(find.text('Friendship').hitTestable(), findsWidgets);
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

  testWidgets('setup is two short screens, then the photo and face check', (tester) async {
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
    expect(find.textContaining(RegExp('location|area', caseSensitive: false)), findsNothing);
    expect(find.text('Show that it is you'), findsOneWidget);
    expect(find.text('Add your photo'), findsOneWidget);

    await tap(tester, find.text('Later'));
    expect(find.byType(CreatePage), findsNothing);
    await close(tester);
  });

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

  testWidgets('a new photo shows at once, stays after sending, and is on the profile', (tester) async {
    ImagePickerPlatform.instance = _Gallery();
    final myPhoto = find.byWidgetPredicate((w) => w is Image && w.image is ResizeImage && (w.image as ResizeImage).imageProvider is MemoryImage);
    final sending = find.descendant(of: find.byType(MyFace), matching: find.byType(CircularProgressIndicator));
    await open(tester);
    server
      ..verification = 'none'
      ..next = 'photo';
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    await tap(tester, find.text('Invite'));
    expect(find.byType(VerifyPage), findsOneWidget);
    expect(myPhoto, findsNothing);

    // Refused by the photo check: the preview goes away again.
    server.refusal = 'No face here';
    await tap(tester, find.text('Add your photo'));
    expect(find.textContaining('Google'), findsNothing);
    await tap(tester, find.text('Choose from gallery'));
    expect(myPhoto, findsOneWidget);
    expect(sending, findsOneWidget);
    await settle(tester);
    expect(find.text('No face here'), findsOneWidget);
    expect(myPhoto, findsNothing);
    await tap(tester, find.text('Cancel'));

    server.refusal = null;
    await tap(tester, find.text('Add your photo'));
    await tap(tester, find.text('Choose from gallery'));
    expect(myPhoto, findsOneWidget);
    await settle(tester);
    expect(sending, findsNothing);
    expect(myPhoto.hitTestable(), findsOneWidget); // still here, and the scan waits for a tap
    expect(find.text('Scan my face'), findsOneWidget);

    Get.back<void>();
    await settle(tester);
    await tap(tester, find.text('Profile').last);
    expect(myPhoto.hitTestable(), findsOneWidget);
    await close(tester);
  });

  testWidgets('photos open on the whole screen and can be zoomed', (tester) async {
    final viewer = find.byType(PhotoViewer);
    double zoom() => tester.widget<InteractiveViewer>(find.byType(InteractiveViewer)).transformationController!.value.getMaxScaleOnAxis();
    Future<void> tapTwice() async {
      await tester.tapAt(const Offset(120, 300));
      await tester.pump(const Duration(milliseconds: 80));
      await tester.tapAt(const Offset(120, 300));
      await settle(tester);
    }

    await open(tester);
    await tap(tester, find.text('Asha, 26'));
    expect(find.descendant(of: find.byType(AppBar), matching: find.text('Asha')), findsOneWidget);
    await tap(tester, find.byType(Face).last); // no photo, nothing to open
    expect(viewer, findsNothing);
    server.theirPhoto = 'http://x.test/storage/profiles/asha.jpg';
    sl<Pulse>().people.value++;
    await settle(tester);
    await tap(tester, find.byIcon(LucideIcons.maximize2));
    expect(viewer, findsOneWidget);
    await tester.binding.handlePopRoute();
    await settle(tester);
    expect(viewer, findsNothing);
    expect(find.byType(PersonPage), findsOneWidget);
    Get.back<void>();
    await settle(tester);

    // Your own photo: a tap shows it, the camera changes it.
    server.photo = {'url': 'http://x.test/storage/profiles/me.jpg', 'status': 'approved'};
    sl<Session>().picked.value = (bytes: _Gallery.photo, url: 'http://x.test/storage/profiles/me.jpg');
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    await tap(tester, find.text('Profile').last);
    await tap(tester, find.byType(MyFace));
    expect(viewer, findsOneWidget);

    expect(zoom(), 1);
    await tapTwice();
    expect(zoom(), closeTo(2.5, .01));
    await tapTwice();
    expect(zoom(), closeTo(1, .01));

    final one = await tester.startGesture(const Offset(190, 400)), two = await tester.startGesture(const Offset(220, 400));
    for (var i = 0; i < 10; i++) {
      await one.moveBy(const Offset(-9, 0));
      await two.moveBy(const Offset(9, 0));
      await tester.pump(const Duration(milliseconds: 16));
    }
    await one.up();
    await two.up();
    await settle(tester);
    expect(zoom(), greaterThan(1.5));
    expect(zoom(), lessThanOrEqualTo(5));

    await tap(tester, find.byIcon(LucideIcons.x));
    expect(viewer, findsNothing);
    await tap(tester, find.byIcon(LucideIcons.camera));
    expect(find.text('Choose from gallery'), findsOneWidget);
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

  testWidgets('an account can be deleted from the profile, below the privacy policy', (tester) async {
    await open(tester);
    await tap(tester, find.text('Profile').last);
    expect(find.text('Delete account'), findsNothing); // a guest has none
    await tap(tester, find.text('Discover'));
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));

    await openFromProfile(tester, 'Delete account');
    expect(tester.getTopLeft(find.text('Delete account')).dy, greaterThan(tester.getTopLeft(find.text('Privacy Policy')).dy));
    expect(find.text('Delete your account?'), findsOneWidget);
    await tap(tester, find.text('Keep it')); // nothing happens without a yes
    expect(server.calls, isNot(contains('DELETE me')));

    await tap(tester, find.text('Delete account'));
    await tap(tester, find.text('Delete for good'));
    expect(server.calls, contains('DELETE me'));
    expect(sl<Session>().me.value, isNull);
    expect(find.text('You are looking around'), findsOneWidget);
    await close(tester);
  });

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

  testWidgets('the top of Discover shows who is signed in, and leads to the profile', (tester) async {
    await open(tester);
    tester.view.physicalSize = const Size(320, 568) * 2;
    await settle(tester);
    expect(find.text('b@x.test'), findsNothing);
    expect(find.byIcon(LucideIcons.bell), findsNothing);
    expect(find.text('Chiya Date'), findsNothing);
    expect(find.text('Guest').hitTestable(), findsOneWidget);

    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    expect(find.text('Bibek').hitTestable(), findsOneWidget);
    expect(find.text('b@x.test').hitTestable(), findsOneWidget);
    expect(find.byType(MyFace).hitTestable(), findsOneWidget);
    expect(find.byIcon(LucideIcons.bell).hitTestable(), findsOneWidget);

    // It stays in place while the people scroll.
    final place = tester.getTopLeft(find.byType(MyFace).hitTestable()), title = tester.getTopLeft(find.text('Ready for a little Chiya?'));
    await tester.drag(find.text('Ready for a little Chiya?'), const Offset(0, -150));
    await settle(tester);
    expect(tester.getTopLeft(find.text('Ready for a little Chiya?', skipOffstage: false)).dy, lessThan(title.dy));
    expect(tester.getTopLeft(find.byType(MyFace).hitTestable()), place);

    await tap(tester, find.byType(MyFace));
    expect(ShellController.to.tab.value, 4);
    await close(tester);
  });

  testWidgets('Received and Sent can be swiped, and so can the meetups', (tester) async {
    await open(tester);
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    int selected() => tester.widget<Segments>(find.byType(Segments).hitTestable()).selected;
    Future<void> swipe(double by) async {
      await tester.flingFrom(const Offset(206, 600), Offset(by, 0), 900);
      await settle(tester);
    }

    await tap(tester, find.text('Invitations'));
    final received = find.text('No invitations yet').hitTestable(), sent = find.text('You have not invited anyone').hitTestable();
    expect(received, findsOneWidget);
    await swipe(-250);
    expect(selected(), 1);
    expect(received, findsNothing);
    expect(sent, findsOneWidget);
    await swipe(-250); // there is nothing after the last one
    expect(selected(), 1);
    await swipe(250);
    expect(selected(), 0);
    expect(received, findsOneWidget);
    await tap(tester, find.text('Sent')); // a tap still works
    expect(selected(), 1);
    expect(sent, findsOneWidget);

    // The highlight follows the finger.
    final finger = await tester.startGesture(const Offset(100, 600));
    for (var i = 0; i < 8; i++) {
      await finger.moveBy(const Offset(20, 0));
      await tester.pump(const Duration(milliseconds: 16));
    }
    expect(tester.widget<Segments>(find.byType(Segments).hitTestable()).position, allOf(greaterThan(.4), lessThan(.9)));
    await finger.up();
    await settle(tester);

    await tap(tester, find.text('My Chiya'));
    expect(selected(), 0);
    expect(find.text('Asha Rai').hitTestable(), findsOneWidget);
    for (final (by, tab, text) in [(-250.0, 1, 'No meetups yet'), (-250.0, 2, 'Nothing cancelled'), (250.0, 1, 'No meetups yet'), (250.0, 0, 'Asha Rai')]) {
      await swipe(by);
      expect(selected(), tab);
      expect(find.text(text).hitTestable(), findsOneWidget);
    }
    await tap(tester, find.text('Cancelled')); // over the one in between
    expect(selected(), 2);
    expect(find.text('Nothing cancelled').hitTestable(), findsOneWidget);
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

  testWidgets('a member writes to us without typing who they are', (tester) async {
    await open(tester);
    await tap(tester, find.text('Sign in'));
    await tap(tester, find.text('Continue with Google'));
    await openFromProfile(tester, 'Contact us');
    expect(find.byType(TextField), findsOneWidget);
    await tap(tester, find.text('Something else'));
    await tester.enterText(find.byType(TextField), 'I have an idea');
    await tap(tester, find.text('Send'));
    expect(server.sent.single, {'kind': 'contact', 'topic': 'other', 'message': 'I have an idea'});
    expect(find.text('Thank you!'), findsOneWidget);
    Get.back<void>();
    await settle(tester);
    expect(find.text('Give feedback'), findsNothing);
    await close(tester);
  });
}
