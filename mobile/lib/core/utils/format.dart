import 'package:get/get.dart';
import 'package:intl/intl.dart';

import 'nepal_time.dart';

/// Dates and numbers in the chosen language (Nepali uses Devanagari digits).
abstract final class Format {
  static String get _lang => Get.locale?.languageCode ?? 'en';

  static String number(Object value) =>
      _lang == 'ne' ? '$value'.replaceAllMapped(RegExp('[0-9]'), (m) => String.fromCharCode(0x0966 + int.parse(m[0]!))) : '$value';

  static bool sameDay(DateTime a, DateTime b) => a.year == b.year && a.month == b.month && a.day == b.day;

  static String day(DateTime d) {
    final now = NepalTime.now();
    if (sameDay(d, now)) return 'today'.tr;
    if (sameDay(d, NepalTime.at(now.year, now.month, now.day + 1))) return 'tomorrow'.tr;
    return DateFormat('EEE, d MMM', _lang).format(d);
  }

  static String weekday(DateTime d) => DateFormat('EEE', _lang).format(d);
  static String dayOfMonth(DateTime d) => DateFormat('d', _lang).format(d);
  static String month(DateTime d) => DateFormat('MMM', _lang).format(d);
  static String time(DateTime d) => DateFormat('h:mm a', _lang).format(d);

  /// "07:00" from the server.
  static String clock(String hhmm) => time(DateTime.parse('2026-01-01T${hhmm}Z'));

  static String fullDate(DateTime d) => DateFormat('d MMMM y', _lang).format(d);
  static String when(DateTime d) => '${day(d)}, ${time(d)}';

  static String ago(DateTime d) {
    final gap = NepalTime.now().difference(d);
    if (gap.inMinutes < 1) return 'now'.tr;
    if (gap.inHours < 1) return 'minutes_ago'.trParams({'n': number(gap.inMinutes)});
    if (gap.inDays < 1) return 'hours_ago'.trParams({'n': number(gap.inHours)});
    if (gap.inDays < 7) return 'days_ago'.trParams({'n': number(gap.inDays)});
    return DateFormat('d MMM', _lang).format(d);
  }
}
