import 'dart:convert';

import 'package:get/get.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';
import '../network/api_client.dart';
import '../network/api_exception.dart';
import 'settings.dart';

/// The lists used in forms. Starts from the last saved copy, then refreshes.
class CatalogueStore {
  CatalogueStore(this._content, this._store, this._settings);
  final ContentRepository _content;
  final SharedPreferences _store;
  final Settings _settings;

  static const _key = 'catalogue';
  final _data = Rxn<Catalogue>();

  Catalogue? get maybe => _data.value;
  Catalogue get data => _data.value!;

  Future<void> load() async {
    final saved = _store.getString(_key);
    if (saved != null) {
      _data.value = Catalogue.fromJson(jsonDecode(saved) as Json);
      _refresh().ignore();
    } else {
      await _refresh();
    }
  }

  Future<void> _refresh() async {
    try {
      final json = await _content.catalogue();
      _data.value = Catalogue.fromJson(json);
      await _store.setString(_key, jsonEncode(json));
    } on ApiException {
      if (_data.value == null) rethrow;
    }
  }

  String label(CatalogueItem item) => item.name(_settings.isNepali);
  String? describe(CatalogueItem item) => item.description(_settings.isNepali);

  String? teaName(int? id) => _name(data.teas, id);

  List<String> names(List<CatalogueItem> items, Iterable<int> ids) => [for (final i in items) if (ids.contains(i.id)) label(i)];

  String? _name(List<CatalogueItem> items, int? id) {
    final item = items.firstWhereOrNull((i) => i.id == id);
    return item == null ? null : label(item);
  }
}
