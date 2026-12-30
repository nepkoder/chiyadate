import 'package:firebase_auth/firebase_auth.dart';
import 'package:google_sign_in/google_sign_in.dart';

import '../../data/repositories/repositories.dart';
import '../config.dart';

/// Signs in with Google through Firebase Auth and returns the Google details.
class GoogleAuth {
  bool _ready = false;

  /// Null when the person closed the Google window.
  Future<GoogleProfile?> signIn() async {
    if (!_ready) {
      await GoogleSignIn.instance.initialize(serverClientId: Config.googleServerClientId);
      _ready = true;
    }
    try {
      final account = await GoogleSignIn.instance.authenticate();
      final credential = GoogleAuthProvider.credential(idToken: account.authentication.idToken);
      final user = (await FirebaseAuth.instance.signInWithCredential(credential)).user!;
      return (
        email: user.email ?? account.email,
        name: user.displayName ?? account.displayName ?? '',
        photoUrl: user.photoURL ?? account.photoUrl,
        id: account.id,
      );
    } on GoogleSignInException catch (e) {
      // Google also says "canceled" when it does not know this app's signature (SHA-1 in Firebase).
      if (e.description?.contains('[16]') ?? false) rethrow;
      if (e.code == GoogleSignInExceptionCode.canceled || e.code == GoogleSignInExceptionCode.interrupted) return null;
      rethrow;
    }
  }

  Future<void> signOut() async {
    try {
      await FirebaseAuth.instance.signOut();
      await GoogleSignIn.instance.signOut();
    } catch (_) {
      // Signing out of the app must work even when Google is unreachable.
    }
  }
}
