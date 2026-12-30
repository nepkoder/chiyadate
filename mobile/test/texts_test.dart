import 'dart:convert';
import 'dart:io';

import 'package:chiyadate/core/utils/format.dart';
import 'package:chiyadate/core/utils/nepal_time.dart';
import 'package:chiyadate/data/models/models.dart';
import 'package:chiyadate/data/repositories/repositories.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:get/get.dart';
import 'package:intl/date_symbol_data_local.dart';

Map<String, dynamic> _texts(String file) => jsonDecode(File('assets/i18n/$file.json').readAsStringSync()) as Map<String, dynamic>;

void main() {
  test('English and Nepali have the same texts with the same blanks to fill', () {
    final en = _texts('en'), np = _texts('np');
    expect(np.keys.toSet(), en.keys.toSet());
    Set<String> blanks(Object? text) => {for (final m in RegExp(r'@\w+').allMatches('$text')) m[0]!};
    for (final key in en.keys) {
      expect(blanks(np[key]), blanks(en[key]), reason: key);
    }
  });

  test('dates and numbers follow the language', () async {
    await initializeDateFormatting();
    Get.locale = const Locale('ne', 'NP');
    expect(Format.number(27), '२७');
    Get.locale = const Locale('en');
    expect(Format.number(27), '27');
    expect(Format.fullDate(DateTime(2026, 1, 5)), '5 January 2026');
  });

  test('meetup times are on the Nepal clock, whatever the phone is set to', () {
    final time = NepalTime.parse('2027-01-01T09:15:00Z');
    expect((time.day, time.hour, time.minute), (1, 15, 0));
    expect(NepalTime.toServer(NepalTime.at(2027, 1, 1, 15)), '2027-01-01T09:15:00.000Z');
    expect(NepalTime.parse('2026-12-31T18:30:00Z').day, 1); // already tomorrow in Nepal
    expect(NepalTime.now().difference(NepalTime.parse(DateTime.now().toUtc().toIso8601String())).inSeconds, 0);
  });

  test('a filter counts and sends only what was chosen', () {
    expect(const PeopleFilter().count, 0);
    const filter = PeopleFilter(purpose: Purpose.casualGuff, minAge: 20, maxAge: 30, interests: {4, 7});
    expect(filter.count, 3);
    expect(filter.toQuery(), {'purpose': 'casual_guff', 'min_age': 20, 'max_age': 30, 'interests[]': [4, 7]});
  });

  test('a person can only be invited when nothing is open between you', () {
    Person person(String connection, {bool accepts = true}) => Person.fromJson({'id': 'a', 'name': 'Asha Rai', 'connection': connection, 'accepts_invitations': accepts});
    expect(person('none').canInvite, isTrue);
    expect(person('sent').canInvite, isFalse);
    expect(person('none', accepts: false).canInvite, isFalse);
    expect(person('none').firstName, 'Asha');
  });
}
