/// Values that change between builds. Override with --dart-define or
/// --dart-define-from-file=config/dev.json
abstract final class Config {
  /// 10.0.2.2 is "this computer" when seen from the Android emulator.
  static const apiUrl = String.fromEnvironment('API_URL', defaultValue: 'http://10.0.2.2:8000/api/v1');

  /// The web OAuth client of the Firebase project. Public, not a secret.
  static const googleServerClientId = String.fromEnvironment(
    'GOOGLE_SERVER_CLIENT_ID',
    defaultValue: '193816418365-2p5g6pl6nai4nqbuelk82pq6gta9n8u0.apps.googleusercontent.com',
  );

  static const appVersion = '1.0.0';
}
