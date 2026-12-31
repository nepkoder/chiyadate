import '../../core/network/api_client.dart';
import '../../core/utils/format.dart';
import '../../core/utils/nepal_time.dart';

/// An Explore section. Closed ones are only announced as "Soon".
typedef Feature = ({String key, bool isOpen, String? photoUrl});

typedef Named = ({int id, String name});

DateTime _time(Object? value) => NepalTime.parse(value! as String);

List<T> _list<T>(Object? value, T Function(dynamic) map) => [for (final v in (value as List?) ?? const []) map(v)];

enum Purpose {
  friendship('friendship'),
  romantic('romantic'),
  casualGuff('casual_guff'),
  networking('networking'),
  sharedInterests('shared_interests');

  const Purpose(this.key);
  final String key;

  static Purpose of(Object? key) => values.firstWhere((p) => p.key == key, orElse: () => friendship);
}

enum Gender { man, woman, other, undisclosed }

enum Connection { none, sent, received, meetup }

enum InvitationStatus { pending, accepted, declined, expired, withdrawn }

enum MeetupStatus { upcoming, completed, cancelled }

/// Another person, as the server lets us see them.
class Person {
  Person({
    required this.id, required this.name, this.isAvailable = true, this.photoUrl, this.age, this.bio,
    this.acceptsInvitations = true, this.purposes = const [], this.interests = const [],
    this.favouriteTea, this.connection = Connection.none,
  });

  factory Person.fromJson(Json j) => Person(
        id: j['id'] as String,
        name: j['name'] as String,
        isAvailable: j['is_available'] as bool? ?? true,
        photoUrl: j['photo_url'] as String?,
        age: j['age'] as int?,
        bio: j['bio'] as String?,
        acceptsInvitations: j['accepts_invitations'] as bool? ?? true,
        purposes: _list(j['purposes'], Purpose.of),
        interests: _list(j['interests'], (i) => (id: i['id'] as int, name: i['name'] as String)),
        favouriteTea: j['favourite_tea'] as String?,
        connection: Connection.values.asNameMap()[j['connection']] ?? Connection.none,
      );

  final String id, name;
  final bool isAvailable, acceptsInvitations;
  final String? photoUrl, bio, favouriteTea;
  final int? age;
  final List<Purpose> purposes;
  final List<Named> interests;
  final Connection connection;

  String get title => age == null ? name : '$name, ${Format.number(age!)}';
  String get firstName => name.split(' ').first;
  bool get canInvite => isAvailable && acceptsInvitations && connection == Connection.none;
}

class Venue {
  Venue({required this.id, required this.name, this.address = '', this.description, this.opensAt, this.closesAt, this.mapUrl, this.photoUrl});

  factory Venue.fromJson(Json j) => Venue(
        id: j['id'] as int,
        name: j['name'] as String,
        address: j['address'] as String? ?? '',
        description: j['description'] as String?,
        opensAt: j['opens_at'] as String?,
        closesAt: j['closes_at'] as String?,
        mapUrl: j['map_url'] as String?,
        photoUrl: j['photo_url'] as String?,
      );

  final int id;
  final String name, address;
  final String? description, mapUrl, photoUrl;

  /// Nepal clock, "07:00". Null when the hours are not known.
  final String? opensAt, closesAt;

  String? get hours => opensAt == null || closesAt == null ? null : '${Format.clock(opensAt!)} – ${Format.clock(closesAt!)}';

  /// The server checks the same rule. Unknown hours never stop anyone.
  bool isOpenAt(DateTime t) {
    final opens = opensAt, closes = closesAt;
    if (opens == null || closes == null) return true;
    final at = t.toIso8601String().substring(11, 16);
    final afterOpening = at.compareTo(opens) >= 0, beforeClosing = at.compareTo(closes) < 0;
    return closes.compareTo(opens) > 0 ? afterOpening && beforeClosing : afterOpening || beforeClosing;
  }
}

class Invitation {
  Invitation.fromJson(Json j)
      : id = j['id'] as int,
        isMine = j['is_mine'] as bool,
        person = Person.fromJson(j['person'] as Json),
        purpose = Purpose.of(j['purpose']),
        status = InvitationStatus.values.byName(j['status'] as String),
        startsAt = _time(j['starts_at']),
        timeChanged = j['time_changed'] as bool? ?? false,
        venueName = j['venue_name'] as String,
        venue = j['venue'] == null ? null : Venue.fromJson(j['venue'] as Json),
        message = j['message'] as String?,
        canAnswer = j['can_answer'] as bool,
        canWithdraw = j['can_withdraw'] as bool,
        meetupId = j['meetup_id'] as int?;

  final int id;
  final bool isMine, timeChanged, canAnswer, canWithdraw;
  final Person person;
  final Purpose purpose;
  final InvitationStatus status;
  final DateTime startsAt;
  final String venueName;
  final Venue? venue;
  final String? message;
  final int? meetupId;
}

class Meetup {
  Meetup.fromJson(Json j)
      : id = j['id'] as int,
        people = _list(j['people'], (p) => Person.fromJson(p as Json)),
        purpose = Purpose.of(j['purpose']),
        status = MeetupStatus.values.byName(j['status'] as String),
        startsAt = _time(j['starts_at']),
        venueName = j['venue_name'] as String,
        venue = j['venue'] == null ? null : Venue.fromJson(j['venue'] as Json),
        canChangeTime = j['can_change_time'] as bool? ?? false,
        newTime = switch (j['new_time']) { final Json n => (startsAt: _time(n['starts_at']), byMe: n['by_me'] as bool), _ => null },
        cancelledByMe = j['cancelled_by_me'] as bool? ?? false,
        cancelReason = j['cancel_reason'] as String?,
        rating = (j['feedback'] as Json?)?['rating'] as int?;

  final int id;
  final List<Person> people;
  final Purpose purpose;
  final MeetupStatus status;
  final DateTime startsAt;
  final String venueName;
  final Venue? venue;
  final bool canChangeTime;

  /// Suggested, but not agreed yet: [startsAt] is still the time to meet.
  final ({DateTime startsAt, bool byMe})? newTime;
  final bool cancelledByMe;
  final String? cancelReason;
  final int? rating;

  Person get person => people.first;
}

class Notice {
  Notice.fromJson(Json j)
      : id = j['id'] as String,
        type = j['type'] as String,
        title = j['title'] as String,
        body = j['body'] as String,
        target = j['target'] as String?,
        targetId = j['target_id'] as int?,
        isRead = j['is_read'] as bool,
        createdAt = _time(j['created_at']);

  final String id, type, title, body;
  final String? target;
  final int? targetId;
  final bool isRead;
  final DateTime createdAt;
}

/// The signed-in person.
/// Is this a real person? Decided by the server, or by an admin when it is not sure.
enum Verification { none, review, approved, rejected }

/// What the person still has to do for it.
enum VerifyStep { none, photo, face }

class Me {
  Me.fromJson(Json j)
      : id = j['id'] as String,
        name = j['name'] as String,
        email = j['email'] as String,
        googlePhotoUrl = j['google_photo_url'] as String?,
        isComplete = j['profile_complete'] as bool,
        verification = Verification.values.asNameMap()[(j['verification'] as Json?)?['status']] ?? Verification.none,
        nextStep = VerifyStep.values.asNameMap()[(j['verification'] as Json?)?['next']] ?? VerifyStep.none,
        photoUrl = (j['photo'] as Json?)?['url'] as String?,
        photoStatus = (j['photo'] as Json?)?['status'] as String?,
        birthDate = DateTime.tryParse('${(j['profile'] as Json?)?['birth_date']}'),
        age = (j['profile'] as Json?)?['age'] as int?,
        gender = Gender.values.asNameMap()[(j['profile'] as Json?)?['gender']],
        bio = (j['profile'] as Json?)?['bio'] as String?,
        interestIds = _list(j['interest_ids'], (i) => i as int),
        preferences = Preferences.fromJson(j['preferences'] as Json),
        privacy = Privacy.fromJson(j['privacy'] as Json),
        teas = TeaChoices.fromJson(j['teas'] as Json);

  final String id, name, email;
  final String? googlePhotoUrl, photoUrl, photoStatus, bio;
  final bool isComplete;
  final Verification verification;
  final VerifyStep nextStep;
  final DateTime? birthDate;
  final int? age;
  final Gender? gender;
  final List<int> interestIds;
  final Preferences preferences;
  final Privacy privacy;
  final TeaChoices teas;

  /// Others can see this person, and they can invite others.
  bool get isVerified => verification == Verification.approved;
}

class Preferences {
  const Preferences({
    this.purposes = const {}, this.men = true, this.women = true, this.others = true, this.minAge = 18, this.maxAge = 99,
  });

  Preferences.fromJson(Json j)
      : purposes = {..._list(j['purposes'], Purpose.of)},
        men = j['meet_men'] as bool,
        women = j['meet_women'] as bool,
        others = j['meet_others'] as bool,
        minAge = j['min_age'] as int,
        maxAge = j['max_age'] as int;

  final Set<Purpose> purposes;
  final bool men, women, others;
  final int minAge, maxAge;

  bool get isValid => purposes.isNotEmpty && (men || women || others);

  Preferences copyWith({Set<Purpose>? purposes, bool? men, bool? women, bool? others, int? minAge, int? maxAge}) => Preferences(
        purposes: purposes ?? this.purposes, men: men ?? this.men, women: women ?? this.women, others: others ?? this.others,
        minAge: minAge ?? this.minAge, maxAge: maxAge ?? this.maxAge,
      );

  Json toJson() => {
        'purposes': [for (final p in purposes) p.key],
        'meet_men': men, 'meet_women': women, 'meet_others': others, 'min_age': minAge, 'max_age': maxAge,
      };
}

class Privacy {
  const Privacy({required this.discoverable, required this.guests, required this.invitations, required this.showAge});

  Privacy.fromJson(Json j)
      : discoverable = j['is_discoverable'] as bool,
        guests = j['show_to_guests'] as bool? ?? true,
        invitations = j['allow_invitations'] as bool,
        showAge = j['show_age'] as bool;

  final bool discoverable, guests, invitations, showAge;

  Json toJson() => {'is_discoverable': discoverable, 'show_to_guests': guests, 'allow_invitations': invitations, 'show_age': showAge};
}

class TeaChoices {
  const TeaChoices({this.favourite, this.second, this.toTry = const {}});

  TeaChoices.fromJson(Json j)
      : favourite = j['favourite_id'] as int?,
        second = j['second_id'] as int?,
        toTry = {..._list(j['to_try_ids'], (i) => i as int)};

  final int? favourite, second;
  final Set<int> toTry;

  Json toJson() => {'favourite_id': favourite, 'second_id': second, 'to_try_ids': [...toTry]};
}

/// One entry of an administrator-managed list, in both languages.
class CatalogueItem {
  CatalogueItem.fromJson(Json j)
      : id = j['id'] as int,
        _name = j['name'] as String,
        _nameNe = j['name_ne'] as String?,
        _description = j['description'] as String?,
        _descriptionNe = j['description_ne'] as String?,
        photoUrl = j['photo_url'] as String?;

  final int id;
  final String _name;
  final String? _nameNe, _description, _descriptionNe, photoUrl;

  String name(bool nepali) => nepali ? _nameNe ?? _name : _name;
  String? description(bool nepali) => nepali ? _descriptionNe ?? _description : _description;
}

class Catalogue {
  Catalogue.fromJson(Json j)
      : interests = _items(j['interests']),
        teas = _items(j['teas']),
        topics = _items(j['topics']),
        features = _list(j['features'], (f) => (key: f['key'] as String, isOpen: f['status'] == 'live', photoUrl: f['photo_url'] as String?)),
        supportEmail = j['support_email'] as String? ?? '',
        _stores = j['stores'] as Json? ?? const {};

  static List<CatalogueItem> _items(Object? value) => _list(value, (i) => CatalogueItem.fromJson(i as Json));

  final List<CatalogueItem> interests, teas, topics;
  final List<Feature> features;
  final String supportEmail;
  final Json _stores;

  /// Where people can review the app. Null until it is in that store.
  String? store(String platform) => _stores[platform] as String?;
}
