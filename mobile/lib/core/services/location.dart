import 'package:geolocator/geolocator.dart';

typedef Place = ({double latitude, double longitude});

/// Where the phone is. The phone asks for permission in its own window.
/// Null without permission or signal; nothing depends on it, so nothing is said about it.
Future<Place?> findMe() async {
  try {
    if (!await Geolocator.isLocationServiceEnabled()) return null;
    var allowed = await Geolocator.checkPermission();
    if (allowed == LocationPermission.denied) allowed = await Geolocator.requestPermission();
    if (allowed != LocationPermission.whileInUse && allowed != LocationPermission.always) return null;
    final here = await Geolocator.getCurrentPosition(locationSettings: const LocationSettings(accuracy: LocationAccuracy.high, timeLimit: Duration(seconds: 20)));
    return (latitude: here.latitude, longitude: here.longitude);
  } catch (_) {
    return null;
  }
}
