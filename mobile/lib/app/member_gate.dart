import 'package:get/get.dart' hide ContextExtensionss;

import '../core/services/pulse.dart';
import '../core/services/push.dart';
import '../core/services/session.dart';
import '../core/services/tracker.dart';
import '../core/widgets/sheets.dart';
import '../core/widgets/toast.dart';
import '../data/models/models.dart';
import '../data/repositories/repositories.dart';
import 'di.dart';
import 'routes.dart';

/// Why someone is asked to sign in. The sign-in page explains it in these words.
enum AskFor {
  general, invite, answer, report, tea;

  /// Only checked people meet others.
  bool get needsVerified => this == invite || this == answer;
}

/// Everybody may look around. This is the one door to everything that needs an account:
/// it signs people in, finishes their profile, checks who they are, and brings them back to where they were.
/// True when the action can go on.
Future<bool> ensureMember([AskFor reason = AskFor.general]) async {
  final session = sl<Session>();
  if (reason.needsVerified ? session.isVerified : session.isMember) return true;
  if (session.me.value == null) {
    sl<Tracker>().event('signin_asked', reason.name);
    await Get.toNamed<dynamic>(Routes.signIn, arguments: reason);
    if (session.me.value == null) return false;
  }
  if (!session.isMember) await Get.toNamed<dynamic>(Routes.setup);
  if (!session.isMember) return false;

  sl<Push>().start().ignore(); // now it is clear what notifications are for
  if (reason.needsVerified && !session.isVerified) await Get.toNamed<dynamic>(Routes.verify);
  return !reason.needsVerified || session.isVerified;
}

/// Starts an invitation to this person. A guest signs in first; only then can the
/// server say whether the two fit each other, so that is asked before going on.
Future<void> invitePerson(Person person) async {
  final known = sl<Session>().isVerified;
  if (!await ensureMember(AskFor.invite)) return;
  if (person.id == sl<Session>().me.value?.id) return Toast.info('own_profile'.tr);
  if (known) return Get.toNamed<void>(Routes.create, arguments: person);

  final fresh = await attempt(() => sl<PeopleRepository>().person(person.id), otherwise: {404: 'not_a_match'.trParams({'name': person.firstName})});
  if (fresh == null) {
    sl<Pulse>().people.value++; // an open profile closes when it is no longer available
    return;
  }
  // They may already have invited you, or have a meetup with you.
  await Get.toNamed<void>(fresh.canInvite ? Routes.create : Routes.person, arguments: fresh);
}

/// Whatever is still missing: an account, a profile, or the photo and face check.
Future<void> join() => ensureMember(sl<Session>().isMember ? AskFor.invite : AskFor.general);

/// Opens a page that needs an account.
Future<void> openAsMember(String route, {Object? arguments, AskFor reason = AskFor.general}) async {
  if (await ensureMember(reason)) await Get.toNamed<void>(route, arguments: arguments);
}
