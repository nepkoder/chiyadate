import 'package:get/get.dart' hide ContextExtensionss;
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../app/di.dart';
import '../../core/services/catalogue_store.dart';
import '../../core/services/session.dart';
import '../../core/theme/colors.dart';
import '../../core/widgets/common.dart';
import '../../core/widgets/detail_view.dart';
import '../../core/widgets/sheets.dart';
import '../../core/widgets/toast.dart';
import '../../data/repositories/repositories.dart';

/// Contact us. Works with and without an account.
class MessagePage extends StatefulWidget {
  const MessagePage({super.key});

  @override
  State<MessagePage> createState() => _MessagePageState();
}

class _MessagePageState extends State<MessagePage> {
  /// What people can write to us about. The keys are known to the server.
  static const _topics = ['account', 'meetups', 'safety', 'business', 'other'];

  final _text = TextEditingController(), _name = TextEditingController(), _email = TextEditingController();
  String? _topic;
  bool _sent = false;

  @override
  void dispose() {
    for (final field in [_text, _name, _email]) {
      field.dispose();
    }
    super.dispose();
  }

  Future<void> _send() async {
    final guest = sl<Session>().me.value == null;
    final text = _text.text.trim(), name = _name.text.trim(), email = _email.text.trim();
    final missing = [
      if (_topic == null) 'message_topic',
      if (text.isEmpty) 'message',
      if (guest && name.isEmpty) 'name',
      if (guest && email.isEmpty) 'email',
    ];
    if (missing.isNotEmpty) return Toast.info('missing_fields'.trParams({'fields': missing.map((f) => f.tr).join(', ')}));
    if (guest && !GetUtils.isEmail(email)) return Toast.info('email_wrong'.tr);

    FocusManager.instance.primaryFocus?.unfocus();
    final sent = await attempt(() async {
      await sl<ContentRepository>().writeToTeam({
        'kind': 'contact', 'topic': _topic, 'message': text, if (guest) 'name': name, if (guest) 'email': email,
      });
      return true;
    });
    if (sent != null && mounted) setState(() => _sent = true);
  }

  @override
  Widget build(BuildContext context) {
    final me = sl<Session>().me.value;
    final soft = context.text.bodySmall;
    final support = sl<CatalogueStore>().data.supportEmail;
    return Scaffold(
      appBar: AppBar(title: Text('contact'.tr)),
      body: _sent
          ? StateView(
              anim: Anim.cheers, title: 'message_sent'.tr, body: 'message_sent_answer'.tr,
              action: 'done'.tr, onAction: () => Navigator.pop(context),
            )
          : PageBody(children: [
              Text('contact_intro'.tr, style: context.text.bodyMedium?.copyWith(color: context.colors.soft)),
              Panel(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  SectionTitle('message_topic'.tr),
                  Wrap(spacing: 8, runSpacing: 8, children: [
                    for (final topic in _topics) Choice(label: 'about_$topic'.tr, selected: _topic == topic, onTap: () => setState(() => _topic = topic)),
                  ]),
                  const SizedBox(height: 16),
                  SectionTitle('message'.tr),
                  TextField(
                    controller: _text, maxLength: 2000, minLines: 4, maxLines: 10, textCapitalization: TextCapitalization.sentences,
                    decoration: InputDecoration(hintText: 'contact_hint'.tr, counterText: ''),
                  ),
                ]),
              ),
              if (me == null)
                Panel(
                  child: AutofillGroup(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                      SectionTitle('answer_to'.tr),
                      TextField(controller: _name, maxLength: 60, textCapitalization: TextCapitalization.words, textInputAction: TextInputAction.next, autofillHints: const [AutofillHints.name], decoration: InputDecoration(hintText: 'name'.tr, counterText: '')),
                      const SizedBox(height: 9),
                      TextField(controller: _email, keyboardType: TextInputType.emailAddress, autocorrect: false, autofillHints: const [AutofillHints.email], decoration: InputDecoration(hintText: 'email'.tr)),
                    ]),
                  ),
                )
              else
                InfoLine(LucideIcons.mail, 'answer_by_email'.trParams({'email': me.email}), maxLines: 2),
              if (support.isNotEmpty)
                Wrap(crossAxisAlignment: WrapCrossAlignment.center, alignment: WrapAlignment.center, children: [
                  Text('or_email'.tr, style: soft),
                  TextButton(onPressed: () => launchUrl(Uri(scheme: 'mailto', path: support, query: 'subject=Chiya%20Date')), child: Text(support)),
                ]),
            ]),
      bottomNavigationBar: _sent ? null : ActionBar(children: [Expanded(child: BusyButton(label: 'send'.tr, icon: LucideIcons.send, onPressed: _send))]),
    );
  }
}
