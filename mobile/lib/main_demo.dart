import 'core/services/google_auth.dart';
import 'data/repositories/repositories.dart';
import 'main.dart' as app;

/// Development only: signs in as a demo person without opening Google.
///   flutter run -t lib/main_demo.dart --dart-define=DEMO_EMAIL=sanjana@demo.chiyadate.test
/// Release builds start from main.dart, so none of this is shipped.
Future<void> main() => app.start(googleAuth: _DemoAuth());

class _DemoAuth implements GoogleAuth {
  static const _email = String.fromEnvironment('DEMO_EMAIL', defaultValue: 'aarav@demo.chiyadate.test');
  static const _name = String.fromEnvironment('DEMO_NAME', defaultValue: 'Demo Person');

  @override
  Future<GoogleProfile?> signIn() async => (email: _email, name: _name, photoUrl: null, id: 'demo-$_email');

  @override
  Future<void> signOut() async {}
}
