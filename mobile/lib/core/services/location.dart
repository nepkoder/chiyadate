import 'package:geolocator/geolocator.dart';
import 'package:get/get.dart' hide ContextExtensionss;

import '../widgets/toast.dart';

typedef Place = ({double latitude, double longitude});

/// Roughly where the phone is, asked once and only after a tap. Null when the person says no; nothing depends on it.
Future<Place?> findMe() async {
  try {
    if (!await Geolocator.isLocationServiceEnabled()) return _no('location_off');
    var allowed = await Geolocator.checkPermission();
    if (allowed == LocationPermission.denied) allowed = await Geolocator.requestPermission();
    if (allowed == LocationPermission.denied) return _no('location_denied');
    if (allowed == LocationPermission.deniedForever) return _no('location_blocked');
    final here = await Geolocator.getCurrentPosition(locationSettings: const LocationSettings(accuracy: LocationAccuracy.low, timeLimit: Duration(seconds: 12)));
    return (latitude: _area(here.latitude), longitude: _area(here.longitude));
  } catch (_) { // no signal, or it took too long
    return _no('location_failed');
  }
}

/// About a kilometre: the exact spot never leaves the phone.
double _area(double degrees) => (degrees * 100).roundToDouble() / 100;

Place? _no(String why) {
  Toast.info(why.tr);
  return null;
}
