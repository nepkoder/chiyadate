/// Values that change between builds. Override with --dart-define or
/// --dart-define-from-file=config/dev.json
abstract final class Config {
  /// The live server, in every build. For a local one: --dart-define=API_URL=http://10.0.2.2:8000/api/v1
  static const apiUrl = String.fromEnvironment('API_URL', defaultValue: 'https://chiya.fantasynepal.online/api/v1');

  /// A public page on the same server, such as the terms.
  static Uri page(String path, Map<String, String> query) => Uri.parse(apiUrl).replace(path: path, queryParameters: query);

  /// The web OAuth client of the Firebase project. Public, not a secret.
  static const googleServerClientId = String.fromEnvironment(
    'GOOGLE_SERVER_CLIENT_ID',
    defaultValue: '193816418365-2p5g6pl6nai4nqbuelk82pq6gta9n8u0.apps.googleusercontent.com',
  );

  static const appVersion = '1.0.0';
}
