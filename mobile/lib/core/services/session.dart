import 'dart:typed_data';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:get/get.dart' hide ContextExtensionss;

import '../../app/routes.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import '../widgets/toast.dart';
import 'google_auth.dart';
import 'pulse.dart';
import 'push.dart';
import 'telemetry.dart';
import 'tracker.dart';

/// Who is signed in, if anybody: the app also works for guests. The token is kept in the phone's secure storage.
class Session {
  Session(this._api, this._accounts, this._google, this._push, this._telemetry, this._tracker, this._pulse, {FlutterSecureStorage? storage})
      : _storage = storage ?? const FlutterSecureStorage() {
    _api.onSignedOut = (error) => _leave(error);
  }

  final ApiClient _api;
  final AccountRepository _accounts;
  final GoogleAuth _google;
  final Push _push;
  final Telemetry _telemetry;
  final Tracker _tracker;
  final Pulse _pulse;
  final FlutterSecureStorage _storage;

  static const _tokenKey = 'token';

  final me = Rxn<Me>();

  /// The photo just chosen on this phone. It is shown at once; [url] is null while it is being sent.
  final picked = Rxn<({Uint8List bytes, String? url})>();

  /// The picture of [picked], unless another photo took its place since.
  Uint8List? get pickedPhoto => switch (picked.value) {
        (:final bytes, :final url) when url == null || url == me.value?.photoUrl => bytes,
        _ => null,
      };

  Me get user => me.value!;

  /// Signed in with a finished profile. Everybody else looks around as a guest.
  bool get isMember => me.value?.isComplete ?? false;

  /// Photo and face were checked: this person is shown to others and can invite them.
  bool get isVerified => isMember && user.isVerified;

  /// Restores the last sign-in. Throws an [ApiException] when offline.
  Future<void> restore() async {
    try {
      _api.token ??= await _storage.read(key: _tokenKey);
    } catch (_) {
      await _storage.deleteAll(); // unreadable after a phone restore: sign in again
    }
    if (_api.token == null) return;
    try {
      _arrive(await _accounts.me());
    } on ApiException catch (e) {
      if (e.status != 401 && e.code != 'account_suspended') rethrow;
    }
  }

  /// False when the person changed their mind.
  Future<bool> signIn() async {
    final google = await _google.signIn();
    if (google == null) return false;

    final result = await _accounts.signIn(google);
    _api.token = result.token;
    await _storage.write(key: _tokenKey, value: result.token);
    _arrive(result.me);
    _telemetry.event(result.isNew ? 'sign_up' : 'login', {'method': 'google'});
    return true;
  }

  void _arrive(Me user) {
    _telemetry.user(user.id);
    update(user);
  }

  void update(Me? user) {
    final before = (isMember, isVerified);
    me.value = user;
    if ((isMember, isVerified) != before) _pulse.account.value++;
  }

  /// Asks again who we are, quietly. An admin may have approved the photo.
  Future<void> refresh() async {
    if (me.value == null) return;
    try {
      update(await _accounts.me());
    } on ApiException {
      // Next time.
    }
  }

  Future<void> signOut() async {
    await _tracker.send(); // the last steps still belong to this account
    try {
      await _accounts.signOut(_push.token);
    } on ApiException {
      // Leave anyway; the server drops unused sign-ins by itself.
    }
    await _leave();
  }

  Future<void> deleteAccount() async {
    await _accounts.deleteAccount();
    await _leave();
  }

  Future<void> _leave([ApiException? why]) async {
    if (_api.token == null) return;
    _api.token = null;
    await _storage.delete(key: _tokenKey);
    await _google.signOut();
    _telemetry.user(null);
    _tracker.startOver();
    picked.value = null;
    if (me.value != null) {
      // Back to the tabs, which carry on as a guest. While starting up there are none yet.
      Get.until((route) => route.settings.name == Routes.shell);
      update(null);
    }
    if (why != null) Toast.info(why.message);
  }
}
