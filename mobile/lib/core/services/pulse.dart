import 'package:get/get.dart';

/// Tells open screens that something changed, so they can refresh quietly.
class Pulse {
  final people = 0.obs, invitations = 0.obs, meetups = 0.obs, language = 0.obs;

  /// Someone became a member, or signed out: what is on the screens belongs to somebody else.
  final account = 0.obs;

  void everything() {
    people.value++;
    invitations.value++;
    meetups.value++;
  }
}
