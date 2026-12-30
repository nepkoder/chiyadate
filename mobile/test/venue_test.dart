import 'package:chiyadate/core/utils/nepal_time.dart';
import 'package:chiyadate/data/models/models.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  bool open(String? from, String? to, int hour, [int minute = 0]) =>
      Venue(id: 1, name: 'Spot', opensAt: from, closesAt: to).isOpenAt(NepalTime.at(2027, 1, 2, hour, minute));

  test('a spot is open from its first minute until closing time', () {
    expect([open('09:00', '20:00', 8, 30), open('09:00', '20:00', 9), open('09:00', '20:00', 19, 30), open('09:00', '20:00', 20)], [false, true, true, false]);
  });

  test('late spots and unknown hours', () {
    expect([open('18:00', '01:00', 0, 30), open('18:00', '01:00', 12), open(null, null, 3)], [true, false, true]);
  });
}
