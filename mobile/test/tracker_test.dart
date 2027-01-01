import 'dart:convert';
import 'dart:typed_data';

import 'package:chiyadate/core/network/api_client.dart';
import 'package:chiyadate/core/services/telemetry.dart';
import 'package:chiyadate/core/services/tracker.dart';
import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Answers every request with the next status, and remembers what was sent.
class _Server implements HttpClientAdapter {
  final sent = <Map<String, dynamic>>[];
  final paths = <String>[];
  final guests = <Object?>[];
  int status = 200;

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? body, Future<void>? cancel) async {
    if (status == 0) throw DioException.connectionError(requestOptions: options, reason: 'offline');
    paths.add(options.path);
    guests.add(options.headers['X-Guest']);
    sent.add(jsonDecode(jsonEncode(options.data)) as Map<String, dynamic>);
    return ResponseBody.fromString('{"data":{}}', status, headers: {Headers.contentTypeHeader: [Headers.jsonContentType]});
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  late _Server server;
  late ApiClient api;
  late Tracker tracker;

  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    server = _Server();
    api = ApiClient(dio: Dio(BaseOptions(baseUrl: 'http://x.test/'))..httpClientAdapter = server);
    tracker = Tracker(api, Telemetry(), await SharedPreferences.getInstance());
  });

  List<String> names() => [for (final group in server.sent) for (final e in group['events'] as List) (e as Map)['name'] as String];

  test('events go out together with their screen, for guests and for accounts', () async {
    tracker
      ..tab('discover')
      ..tab('discover') // staying on a tab is not a new visit
      ..event('filter', 'purpose');
    await tracker.send();
    expect(server.paths, ['guest/events']);
    expect(server.guests.single, matches(RegExp(r'^[a-f0-9]{32}$')));
    expect(names(), ['screen', 'filter']);
    final filter = (server.sent.single['events'] as List).last as Map;
    expect(filter['screen'], 'discover');
    expect(filter['detail'], 'purpose');
    expect(filter.containsKey('session'), isFalse);

    api.token = 'abc';
    tracker.event('map');
    await tracker.send();
    expect(server.paths.last, 'events');
  });

  test('the phone keeps its guest ID until someone signs out', () async {
    final id = api.guest;
    expect(Tracker(ApiClient(), Telemetry(), await SharedPreferences.getInstance()), isNotNull);
    final again = ApiClient();
    Tracker(again, Telemetry(), await SharedPreferences.getInstance());
    expect(again.guest, id);

    tracker
      ..event('map')
      ..startOver();
    await tracker.send();
    expect(server.sent, isEmpty);
    expect(api.guest, isNot(id));
  });

  test('nothing is lost offline, and a refused group does not block later ones', () async {
    api.token = 'abc';
    server.status = 0;
    tracker.event('map');
    await tracker.send();
    server.status = 200;
    await tracker.send();
    expect(names(), ['map']);

    server.status = 422;
    tracker.event('filter');
    await tracker.send();
    server
      ..status = 200
      ..sent.clear();
    tracker.event('theme');
    await tracker.send();
    expect(names(), ['theme']);
  });
}
