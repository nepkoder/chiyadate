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
  int status = 200;

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? body, Future<void>? cancel) async {
    if (status == 0) throw DioException.connectionError(requestOptions: options, reason: 'offline');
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

  test('events wait for sign-in, then go out together with their screen', () async {
    tracker
      ..tab('discover')
      ..tab('discover') // staying on a tab is not a new visit
      ..event('filter', 'purpose');
    await tracker.send();
    expect(server.sent, isEmpty);

    api.token = 'abc';
    await tracker.send();
    expect(names(), ['screen', 'filter']);
    final filter = (server.sent.single['events'] as List).last as Map;
    expect(filter['screen'], 'discover');
    expect(filter['detail'], 'purpose');
    expect(filter.containsKey('session'), isFalse);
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
    tracker.event('topic');
    await tracker.send();
    server
      ..status = 200
      ..sent.clear();
    tracker.event('theme');
    await tracker.send();
    expect(names(), ['theme']);
  });
}
