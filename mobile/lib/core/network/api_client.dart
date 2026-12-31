import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:get/get_utils/get_utils.dart';

import '../config.dart';
import 'api_exception.dart';

typedef Json = Map<String, dynamic>;

/// One page of a list.
class PageOf<T> {
  const PageOf(this.items, {this.hasMore = false});
  final List<T> items;
  final bool hasMore;
}

/// The only place that talks HTTP. Everything above it sees plain data or an [ApiException].
class ApiClient {
  ApiClient({Dio? dio})
      : _dio = dio ??
            Dio(BaseOptions(
              baseUrl: '${Config.apiUrl}/',
              connectTimeout: const Duration(seconds: 12),
              receiveTimeout: const Duration(seconds: 20),
              headers: {
                'Accept': 'application/json',
                'X-App-Version': Config.appVersion,
                'X-Platform': kIsWeb ? 'web' : defaultTargetPlatform.name,
              },
            ));

  final Dio _dio;

  String? token;
  String language = 'en';

  /// A random ID for this phone, so the path of a guest can be followed without an account.
  String? guest;

  /// Called when the server no longer accepts our sign-in.
  void Function(ApiException error)? onSignedOut;

  Future<dynamic> get(String path, [Json? query]) async => (await _send('GET', path, query: query))['data'];

  Future<dynamic> post(String path, [Object? body]) async => (await _send('POST', path, body: body))['data'];

  Future<dynamic> put(String path, Object body) async => (await _send('PUT', path, body: body))['data'];

  Future<dynamic> delete(String path) async => (await _send('DELETE', path))['data'];

  Future<PageOf<T>> page<T>(String path, T Function(Json) parse, {int page = 1, Json query = const {}}) async {
    final json = await _send('GET', path, query: {...query, 'page': page});
    return PageOf(
      [for (final item in json['data'] as List) parse(item as Json)],
      hasMore: (json['meta'] as Json?)?['has_more'] == true,
    );
  }

  Future<Json> _send(String method, String path, {Object? body, Json? query}) async {
    try {
      final response = await _dio.request<dynamic>(
        path,
        data: body,
        queryParameters: query,
        options: Options(method: method, headers: {
          'Accept-Language': language,
          'X-Guest': ?guest,
          if (token != null) 'Authorization': 'Bearer $token',
        }),
      );
      final data = response.data;
      return data is Json ? data : const {};
    } on DioException catch (e) {
      final error = _explain(e);
      final signedOut = error.status == 401 || error.code == 'account_suspended';
      if (signedOut && token != null) onSignedOut?.call(error);
      throw error;
    }
  }

  ApiException _explain(DioException e) {
    final status = e.response?.statusCode;
    final data = e.response?.data;
    if (status == null) return ApiException('error_offline'.tr, code: 'offline');
    if (status >= 500 || data is! Json) return ApiException('error_server'.tr, code: 'server', status: status);

    final errors = data['errors'];
    final fields = errors is Json
        ? errors.map((key, value) => MapEntry(key, value is List && value.isNotEmpty ? '${value.first}' : '$value'))
        : const <String, String>{};
    return ApiException(
      fields.isNotEmpty ? fields.values.first : (data['message'] as String? ?? 'error_server'.tr),
      code: data['code'] as String? ?? (fields.isNotEmpty ? 'invalid' : 'unknown'),
      status: status,
      fields: fields,
    );
  }
}
