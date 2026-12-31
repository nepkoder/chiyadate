import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../../app/di.dart';
import '../../core/services/location.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/page_parts.dart';
import '../../core/widgets/sheets.dart';
import '../../data/models/models.dart';
import '../../data/repositories/repositories.dart';

/// Each switch saves by itself.
class PrivacyPage extends StatefulWidget {
  const PrivacyPage({super.key});

  @override
  State<PrivacyPage> createState() => _PrivacyPageState();
}

class _PrivacyPageState extends State<PrivacyPage> {
  late Privacy _now = sl<Session>().user.privacy;
  bool _saving = false;

  Future<void> _set({bool? discoverable, bool? guests, bool? invitations, bool? showAge}) async {
    final before = _now;
    setState(() {
      _now = Privacy(discoverable: discoverable ?? before.discoverable, guests: guests ?? before.guests, invitations: invitations ?? before.invitations, showAge: showAge ?? before.showAge);
      _saving = true;
    });
    final me = await attempt(() => sl<AccountRepository>().savePrivacy(_now));
    if (me != null) sl<Session>().update(me);
    if (mounted) {
      setState(() {
        _saving = false;
        if (me == null) _now = before;
      });
    }
  }

  Future<void> _setLocation(bool share) async {
    final place = share ? await findMe() : null;
    if (share && place == null || !mounted) return;
    setState(() => _saving = true);
    final me = await attempt(() => place == null ? sl<AccountRepository>().forgetLocation() : sl<AccountRepository>().saveLocation(place));
    if (me != null) sl<Session>().update(me);
    if (mounted) setState(() => _saving = false);
  }

  Widget _row(IconData icon, String key, bool value, ValueChanged<bool> set) => MergeSemantics(
        child: MenuRow(icon, key.tr, hint: '${key}_hint'.tr, onTap: _saving ? null : () => set(!value), trailing: Switch(value: value, onChanged: _saving ? null : set)),
      );

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text('privacy'.tr)),
        body: PageBody(children: [
          RowGroup(children: [
            _row(LucideIcons.compass, 'privacy_discoverable', _now.discoverable, (v) => _set(discoverable: v)),
            if (_now.discoverable) _row(LucideIcons.globe, 'privacy_guests', _now.guests, (v) => _set(guests: v)),
            _row(LucideIcons.mail, 'privacy_invitations', _now.invitations, (v) => _set(invitations: v)),
            _row(LucideIcons.cake, 'privacy_age', _now.showAge, (v) => _set(showAge: v)),
            _row(LucideIcons.mapPin, 'share_area', sl<Session>().me.value?.hasLocation ?? false, _setLocation),
          ]),
          InfoLine(LucideIcons.info, 'privacy_activity'.tr, maxLines: 3, color: context.colors.soft),
        ]),
      );
}
