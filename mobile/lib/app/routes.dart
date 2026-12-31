import 'package:get/get.dart' hide ContextExtensionss;
import 'package:material_ui/material_ui.dart';

import '../core/services/session.dart';
import '../data/models/models.dart';
import '../features/auth/sign_in_page.dart';
import '../features/auth/splash_page.dart';
import '../features/create/create_page.dart';
import '../features/explore/spots_page.dart';
import '../features/explore/teas_page.dart';
import '../features/explore/topics_page.dart';
import '../features/invitations/invitation_page.dart';
import '../features/legal/legal_page.dart';
import '../features/meetups/meetup_page.dart';
import '../features/notifications/notifications_page.dart';
import '../features/people/person_page.dart';
import '../features/profile/edit_profile_page.dart';
import '../features/profile/help_page.dart';
import '../features/profile/message_page.dart';
import '../features/profile/personality_page.dart';
import '../features/profile/preferences_page.dart';
import '../features/profile/privacy_page.dart';
import '../features/profile/safety_page.dart';
import '../features/profile/settings_page.dart';
import '../features/setup/setup_page.dart';
import '../features/shell/shell_page.dart';
import '../features/verify/face_scan_page.dart';
import '../features/verify/verify_page.dart';
import 'di.dart';
import 'member_gate.dart';

abstract final class Routes {
  static const splash = '/', signIn = '/sign-in', setup = '/setup', verify = '/verify', faceScan = '/face-scan', shell = '/home';
  static const person = '/person', create = '/invite', invitation = '/invitation', meetup = '/meetup', notifications = '/notifications';
  static const spots = '/spots', teas = '/teas', topics = '/topics';
  static const editProfile = '/profile/edit', preferences = '/profile/preferences', personality = '/profile/personality';
  static const privacy = '/profile/privacy', safety = '/profile/safety', settings = '/profile/settings', help = '/profile/help';
  static const feedback = '/profile/feedback', contact = '/profile/contact';
  static const legal = '/legal';

  static Route<dynamic> build(RouteSettings route) {
    final args = route.arguments;
    final page = switch (route.name) {
      signIn => () => SignInPage(reason: args is AskFor ? args : AskFor.general),
      setup => () => const SetupPage(),
      verify => () => const VerifyPage(),
      faceScan => () => const FaceScanPage(),
      shell => () => const ShellPage(),
      person => () => PersonPage(person: args! as Person),
      create => () => CreatePage(person: args is Person ? args : null, venue: args is Venue ? args : null),
      invitation => () => InvitationPage(id: args! as int),
      meetup => () => MeetupPage(id: args! as int),
      notifications => () => const NotificationsPage(),
      spots => () => const SpotsPage(),
      teas => () => const TeasPage(),
      topics => () => const TopicsPage(),
      editProfile => () => const EditProfilePage(),
      preferences => () => const PreferencesPage(),
      personality => () => const PersonalityPage(),
      privacy => () => const PrivacyPage(),
      safety => () => const SafetyPage(),
      settings => () => const SettingsPage(),
      help => () => const HelpPage(),
      feedback => () => const MessagePage(MessageKind.feedback),
      contact => () => const MessagePage(MessageKind.contact),
      legal => () => LegalPage(args! as Legal),
      _ => () => const SplashPage(),
    };
    final isRoot = const {splash, signIn, setup, shell, faceScan}.contains(route.name);
    return GetPageRoute<dynamic>(
      settings: route, page: page,
      transition: isRoot ? Transition.fadeIn : Transition.cupertino,
      customTransition: route.name == shell ? SplashReveal() : null,
      transitionDuration: Duration(milliseconds: route.name == shell ? 650 : isRoot ? 220 : 300),
    );
  }
}

/// Opens what a notification is about.
void openTarget(String? target, int? id) {
  if (!sl<Session>().isMember) return; // an old message, opened after signing out
  // Another invitation may be open already, so the same page must be able to open twice.
  void open(String route, [Object? about]) => Get.toNamed<void>(route, arguments: about, preventDuplicates: false);
  switch (target) {
    case 'invitation' when id != null:
      open(Routes.invitation, id);
    case 'meetup' when id != null:
      open(Routes.meetup, id);
    case 'verify':
      open(Routes.verify);
    case 'notifications' when Get.currentRoute != Routes.notifications:
      open(Routes.notifications);
    case 'people':
      Get.until((route) => route.isFirst);
      if (Get.isRegistered<ShellController>()) ShellController.to.open(0);
  }
}
