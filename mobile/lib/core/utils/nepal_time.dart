/// Every meetup is at a tea shop in Nepal, so times are picked and shown as a
/// clock there would show them, wherever the phone is or however it is set.
/// Values hold the Nepal clock (marked UTC so no phone setting can shift them).
abstract final class NepalTime {
  static const _offset = Duration(hours: 5, minutes: 45);

  static DateTime now() => DateTime.now().toUtc().add(_offset);
  static DateTime at(int year, int month, int day, [int hour = 0, int minute = 0]) => DateTime.utc(year, month, day, hour, minute);
  static DateTime parse(String fromServer) => DateTime.parse(fromServer).toUtc().add(_offset);
  static String toServer(DateTime nepal) => nepal.subtract(_offset).toIso8601String();
}
