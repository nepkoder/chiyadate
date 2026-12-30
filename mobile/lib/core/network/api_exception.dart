/// A failure with words we can show to the person using the app.
class ApiException implements Exception {
  const ApiException(this.message, {this.code = 'unknown', this.status, this.fields = const {}});

  final String message;
  final String code;
  final int? status;
  final Map<String, String> fields;

  bool get isOffline => code == 'offline';

  @override
  String toString() => 'ApiException($status, $code)';
}
