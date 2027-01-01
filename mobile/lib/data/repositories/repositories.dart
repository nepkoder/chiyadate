import 'package:dio/dio.dart' show FormData, MultipartFile;

import '../../core/network/api_client.dart';
import '../../core/utils/nepal_time.dart';
import '../models/models.dart';

/// Details we get from Google after a successful sign-in.
typedef GoogleProfile = ({String email, String name, String id});

class AccountRepository {
  AccountRepository(this._api);
  final ApiClient _api;

  Future<({String token, Me me, bool isNew})> signIn(GoogleProfile google) async {
    final data = await _api.post('auth/google', {
      'email': google.email,
      'name': google.name.isEmpty ? google.email.split('@').first : google.name,
      'google_id': google.id,
    });
    return (token: data['token'] as String, me: Me.fromJson(data['user'] as Json), isNew: data['is_new'] as bool);
  }

  Future<void> signOut(String? deviceToken) => _api.post('auth/logout', {'device_token': deviceToken});

  Future<Me> me() async => Me.fromJson(await _api.get('me') as Json);

  Future<Me> saveProfile(Json profile) async => Me.fromJson(await _api.put('me/profile', profile) as Json);

  Future<Me> savePreferences(Preferences p) async => Me.fromJson(await _api.put('me/preferences', p.toJson()) as Json);

  Future<Me> savePrivacy(Privacy p) async => Me.fromJson(await _api.put('me/privacy', p.toJson()) as Json);

  Future<Me> saveTeas(TeaChoices t) async => Me.fromJson(await _api.put('me/teas', t.toJson()) as Json);

  Future<Me> uploadPhoto(List<int> bytes) async =>
      Me.fromJson(await _api.post('me/photo', FormData.fromMap({'photo': MultipartFile.fromBytes(bytes, filename: 'photo.jpg')})) as Json);

  /// Two live pictures: looking straight, then with the head turned.
  Future<Me> scanFace(List<int> straight, List<int> turned) async => Me.fromJson(await _api.post('me/face', FormData.fromMap({
        'selfie': MultipartFile.fromBytes(straight, filename: 'selfie.jpg'), 'turned': MultipartFile.fromBytes(turned, filename: 'turned.jpg'),
      })) as Json);

  Future<void> saveLanguage(String code) => _api.put('me/locale', {'locale': code});

  Future<void> registerDevice(String token, String platform) => _api.post(_api.token == null ? 'guest/devices' : 'me/devices', {'token': token, 'platform': platform});

  Future<void> deleteAccount() => _api.delete('me');
}

/// What Discover is narrowed down to.
class PeopleFilter {
  const PeopleFilter({this.purpose, this.gender, this.interests = const {}, this.minAge, this.maxAge, this.invitable = false});

  final Purpose? purpose;
  final Gender? gender;
  final int? minAge, maxAge;
  final Set<int> interests;

  /// Leaves out people who cannot be invited right now.
  final bool invitable;

  int get count => [purpose, gender, minAge ?? maxAge].nonNulls.length + (interests.isEmpty ? 0 : 1);

  /// Guests can only filter by what profiles show to everyone.
  PeopleFilter get forGuests => PeopleFilter(purpose: purpose, interests: interests);

  Json toQuery() => {
        'purpose': ?purpose?.key,
        'gender': ?gender?.name,
        'min_age': ?minAge,
        'max_age': ?maxAge,
        if (interests.isNotEmpty) 'interests[]': [...interests],
        if (invitable) 'invitable': 1,
      };
}

class PeopleRepository {
  PeopleRepository(this._api);
  final ApiClient _api;

  Future<PageOf<Person>> discover(PeopleFilter filter, int page) =>
      _api.page('discover', Person.fromJson, page: page, query: filter.toQuery());

  Future<Person> person(String id) async => Person.fromJson(await _api.get('people/$id') as Json);

  /// The same without an account.
  Future<PageOf<Person>> guestPeople(PeopleFilter filter, int page) =>
      _api.page('guest/people', Person.fromJson, page: page, query: filter.forGuests.toQuery());

  Future<Person> guestPerson(String id) async => Person.fromJson(await _api.get('guest/people/$id') as Json);

  Future<PageOf<Person>> blocked() => _api.page('blocks', Person.fromJson);

  Future<void> block(String id) => _api.post('people/$id/block');

  Future<void> unblock(String id) => _api.delete('people/$id/block');

  Future<void> report(String id, String reason, String details, {int? meetupId}) =>
      _api.post('people/$id/report', {'reason': reason, 'details': details, 'meetup_id': meetupId});
}

class InvitationRepository {
  InvitationRepository(this._api);
  final ApiClient _api;

  Future<PageOf<Invitation>> list({required bool sent, int page = 1}) =>
      _api.page('invitations', Invitation.fromJson, page: page, query: {'box': sent ? 'sent' : 'received'});

  Future<Invitation> one(int id) async => Invitation.fromJson(await _api.get('invitations/$id') as Json);

  Future<Invitation> send({
    required String personId, required Purpose purpose, required DateTime startsAt, required Venue venue, String? message,
  }) async =>
      Invitation.fromJson(await _api.post('invitations', {
        'person_id': personId, 'purpose': purpose.key, 'starts_at': NepalTime.toServer(startsAt),
        'venue_id': venue.id, 'message': message,
      }) as Json);

  Future<Meetup> accept(int id) async => Meetup.fromJson(await _api.post('invitations/$id/accept') as Json);

  Future<Invitation> decline(int id) async => Invitation.fromJson(await _api.post('invitations/$id/decline') as Json);

  Future<Invitation> withdraw(int id) async => Invitation.fromJson(await _api.post('invitations/$id/withdraw') as Json);

  Future<Invitation> suggest(int id, DateTime time) async =>
      Invitation.fromJson(await _api.post('invitations/$id/suggest', {'starts_at': NepalTime.toServer(time)}) as Json);
}

class MeetupRepository {
  MeetupRepository(this._api);
  final ApiClient _api;

  Future<PageOf<Meetup>> list(MeetupStatus status, int page) =>
      _api.page('meetups', Meetup.fromJson, page: page, query: {'status': status.name});

  Future<Meetup> one(int id) async => Meetup.fromJson(await _api.get('meetups/$id') as Json);

  Future<Meetup> cancel(int id, String reason) async =>
      Meetup.fromJson(await _api.post('meetups/$id/cancel', {'reason': reason}) as Json);

  Future<Meetup> suggestTime(int id, DateTime time) async =>
      Meetup.fromJson(await _api.post('meetups/$id/time', {'starts_at': NepalTime.toServer(time)}) as Json);

  /// [time] is the one the person saw, so nobody agrees to a time that was replaced meanwhile.
  Future<Meetup> agreeToTime(int id, DateTime time) async =>
      Meetup.fromJson(await _api.post('meetups/$id/time/agree', {'starts_at': NepalTime.toServer(time)}) as Json);

  /// Says no to a new time, or takes back your own suggestion.
  Future<Meetup> keepTime(int id) async => Meetup.fromJson(await _api.delete('meetups/$id/time') as Json);

  Future<Meetup> feedback(int id, {required int rating, required bool feltSafe, required String note}) async =>
      Meetup.fromJson(await _api.post('meetups/$id/feedback', {'rating': rating, 'felt_safe': feltSafe, 'note': note}) as Json);
}

class ContentRepository {
  ContentRepository(this._api);
  final ApiClient _api;

  Future<Json> catalogue() async => await _api.get('catalogue') as Json;

  Future<PageOf<Venue>> spots(int page) => _api.page('guest/spots', Venue.fromJson, page: page); // open to everyone

  Future<PageOf<Notice>> notices(int page) => _api.page('notifications', Notice.fromJson, page: page);

  /// Feedback or a question for the team. Open to everyone.
  Future<void> writeToTeam(Json message) => _api.post('messages', message);

  Future<void> markNoticesRead() => _api.post('notifications/read');

  /// [invites] is how many new invitations may still be sent today, out of how many.
  Future<({int notices, int invitations, int meetups, ({int left, int perDay})? invites})> badges() async {
    final data = await _api.get('badges');
    final invites = data['invites'] as Json?;
    return (
      notices: data['notifications'] as int, invitations: data['invitations'] as int, meetups: data['meetups'] as int? ?? 0,
      invites: invites == null ? null : (left: invites['left'] as int, perDay: invites['per_day'] as int),
    );
  }
}
