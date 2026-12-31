import 'dart:async';
import 'dart:convert';
import 'dart:math';

import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../network/api_client.dart';
import '../network/api_exception.dart';
import 'telemetry.dart';

/// Records the path people take: screens, steps and actions. Never what they type.
/// Events wait on the phone and are sent to our server in small groups.
class Tracker extends NavigatorObserver with WidgetsBindingObserver {
  Tracker(this._api, this._telemetry, this._store) {
    _api.guest = _store.getString(_guestKey) ?? _newGuest();
  }
  final ApiClient _api;
  final Telemetry _telemetry;
  final SharedPreferences _store;

  static const _key = 'events', _guestKey = 'guest', _group = 20, _most = 300;

  /// Route name to screen name. Tabs report themselves.
  static const _screens = {
    '/sign-in': 'sign_in', '/setup': 'setup', '/verify': 'verify', '/face-scan': 'face_scan', '/person': 'person', '/invite': 'create', '/invitation': 'invitation', '/meetup': 'meetup', '/notifications': 'notifications',
    '/spots': 'spots', '/teas': 'teas', '/topics': 'topics', '/profile/edit': 'edit_profile', '/profile/preferences': 'preferences',
    '/profile/personality': 'personality', '/profile/privacy': 'privacy', '/profile/safety': 'safety', '/profile/settings': 'settings', '/profile/help': 'help',
    '/profile/feedback': 'feedback', '/profile/contact': 'contact',
  };

  final _waiting = <Json>[];
  String _session = _newId();
  String _tab = 'discover', _current = '';
  DateTime? _leftAt;
  bool _sending = false;

  void start() {
    WidgetsBinding.instance.addObserver(this);
    for (final line in _store.getStringList(_key) ?? const <String>[]) {
      _waiting.add(jsonDecode(line) as Json);
    }
    Timer.periodic(const Duration(seconds: 15), (_) => send());
    _add('app_open');
  }

  void screen(String name) {
    if (name == _current) return;
    _current = name;
    _add('screen', screen: name);
  }

  void tab(String name) => screen(_tab = name);

  void event(String name, [String? detail]) {
    _add(name, screen: _current.isEmpty ? null : _current, detail: detail);
    _telemetry.event(name, {'detail': ?detail});
  }

  void _add(String name, {String? screen, String? detail}) {
    _waiting.add({
      'session': _session, 'name': name, 'screen': screen, 'at': DateTime.now().toUtc().toIso8601String(),
      'detail': detail == null || detail.length <= 80 ? detail : detail.substring(0, 80),
    });
    if (_waiting.length > _most) _waiting.removeRange(0, _waiting.length - _most);
    if (_waiting.length >= _group) send();
  }

  Future<void> send() async {
    if (_sending || _waiting.isEmpty) return;
    _sending = true;
    try {
      while (_waiting.isNotEmpty) {
        final session = _waiting.first['session'] as String;
        final group = _waiting.takeWhile((e) => e['session'] == session).take(50).toList();
        try {
          await _api.post(_api.token == null ? 'guest/events' : 'events', {'session': session, 'events': [for (final e in group) {...e}..remove('session')]});
        } on ApiException catch (e) {
          if (e.status != 422) rethrow; // a refused group would block all later ones
        }
        _waiting.removeWhere(group.contains);
      }
    } on ApiException {
      // Offline or busy: they stay and are tried again.
    } finally {
      _sending = false;
      await _store.setStringList(_key, [for (final e in _waiting) jsonEncode(e)]);
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused) {
      _leftAt = DateTime.now();
      _add('app_close');
      _store.setStringList(_key, [for (final e in _waiting) jsonEncode(e)]).ignore();
      send();
    } else if (state == AppLifecycleState.resumed && _leftAt != null) {
      // Back within ten minutes is still the same visit.
      if (DateTime.now().difference(_leftAt!).inMinutes >= 10) _session = _newId();
      _leftAt = null;
      _add('app_open');
      if (_current.isNotEmpty) _add('screen', screen: _current);
    }
  }

  void _see(Route<dynamic>? route) {
    final name = route?.settings.name; // sheets and dialogs have none
    if (name == '/home') {
      screen(_tab);
    } else if (_screens[name] case final known?) {
      screen(known);
    }
  }

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) => _see(route);

  @override
  void didPop(Route<dynamic> route, Route<dynamic>? previousRoute) {
    if (route.settings.name != null) _see(previousRoute);
  }

  @override
  void didReplace({Route<dynamic>? newRoute, Route<dynamic>? oldRoute}) => _see(newRoute);

  /// After signing out the phone counts as somebody new, so two people who share it are not mixed up.
  void startOver() {
    _waiting.clear();
    _store.remove(_key).ignore();
    _session = _newId();
    _current = '';
    _api.guest = _newGuest();
  }

  String _newGuest() {
    final id = _newId();
    _store.setString(_guestKey, id).ignore();
    return id;
  }

  static String _newId() {
    final random = Random.secure();
    return [for (var i = 0; i < 16; i++) random.nextInt(256).toRadixString(16).padLeft(2, '0')].join();
  }
}
