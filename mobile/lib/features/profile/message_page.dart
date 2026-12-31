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

/// What people can write to us about. The keys are known to the server.
enum MessageKind {
  feedback(['idea', 'problem', 'praise', 'other']),
  contact(['account', 'meetups', 'safety', 'business', 'other']);

  const MessageKind(this.topics);
  final List<String> topics;
}

/// Feedback about the app, or a question. Works with and without an account.
class MessagePage extends StatefulWidget {
  const MessagePage(this.kind, {super.key});
  final MessageKind kind;

  @override
  State<MessagePage> createState() => _MessagePageState();
}

class _MessagePageState extends State<MessagePage> {
  final _text = TextEditingController(), _name = TextEditingController(), _email = TextEditingController();
  int _rating = 0;
  String? _topic;
  bool _sent = false;

  bool get _asks => widget.kind == MessageKind.contact;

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
      if (!_asks && _rating == 0) 'rating',
      if (_topic == null) 'message_topic',
      if (_asks && text.isEmpty) 'message',
      if (_asks && guest && name.isEmpty) 'name',
      if (_asks && guest && email.isEmpty) 'email',
    ];
    if (missing.isNotEmpty) return Toast.info('missing_fields'.trParams({'fields': missing.map((f) => f.tr).join(', ')}));
    if (guest && email.isNotEmpty && !GetUtils.isEmail(email)) return Toast.info('email_wrong'.tr);

    FocusManager.instance.primaryFocus?.unfocus();
    final sent = await attempt(() async {
      await sl<ContentRepository>().writeToTeam({
        'kind': widget.kind.name, 'topic': _topic, if (!_asks) 'rating': _rating, if (text.isNotEmpty) 'message': text,
        if (guest && name.isNotEmpty) 'name': name, if (guest && email.isNotEmpty) 'email': email,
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
    final answered = _asks || me != null || _email.text.trim().isNotEmpty; // we can write back
    return Scaffold(
      appBar: AppBar(title: Text((_asks ? 'contact' : 'app_feedback').tr)),
      body: _sent
          ? StateView(
              anim: Anim.cheers, title: 'message_sent'.tr, body: (answered && _asks ? 'message_sent_answer' : 'message_sent_body').tr,
              action: 'done'.tr, onAction: () => Navigator.pop(context),
            )
          : PageBody(children: [
              Text((_asks ? 'contact_intro' : 'app_feedback_intro').tr, style: context.text.bodyMedium?.copyWith(color: context.colors.soft)),
              if (!_asks)
                Panel(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                    SectionTitle('app_rating'.tr),
                    CupRating(value: _rating, onChanged: (v) => setState(() => _rating = v)),
                  ]),
                ),
              Panel(
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  SectionTitle('message_topic'.tr),
                  Wrap(spacing: 8, runSpacing: 8, children: [
                    for (final topic in widget.kind.topics) Choice(label: 'about_$topic'.tr, selected: _topic == topic, onTap: () => setState(() => _topic = topic)),
                  ]),
                  const SizedBox(height: 16),
                  SectionTitle('message'.tr, hint: _asks ? null : 'optional'.tr.capitalizeFirst),
                  TextField(
                    controller: _text, maxLength: 2000, minLines: 4, maxLines: 10, textCapitalization: TextCapitalization.sentences,
                    decoration: InputDecoration(hintText: (_asks ? 'contact_hint' : 'app_feedback_hint').tr, counterText: ''),
                  ),
                ]),
              ),
              if (me == null)
                Panel(
                  child: AutofillGroup(
                    child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                      SectionTitle('answer_to'.tr, hint: _asks ? null : 'answer_optional'.tr),
                      if (_asks) ...[
                        TextField(controller: _name, maxLength: 60, textCapitalization: TextCapitalization.words, textInputAction: TextInputAction.next, autofillHints: const [AutofillHints.name], decoration: InputDecoration(hintText: 'name'.tr, counterText: '')),
                        const SizedBox(height: 9),
                      ],
                      TextField(controller: _email, keyboardType: TextInputType.emailAddress, autocorrect: false, autofillHints: const [AutofillHints.email], decoration: InputDecoration(hintText: 'email'.tr)),
                    ]),
                  ),
                )
              else if (_asks)
                InfoLine(LucideIcons.mail, 'answer_by_email'.trParams({'email': me.email}), maxLines: 2),
              if (_asks && support.isNotEmpty)
                Wrap(crossAxisAlignment: WrapCrossAlignment.center, alignment: WrapAlignment.center, children: [
                  Text('or_email'.tr, style: soft),
                  TextButton(onPressed: () => launchUrl(Uri(scheme: 'mailto', path: support, query: 'subject=Chiya%20Date')), child: Text(support)),
                ]),
            ]),
      bottomNavigationBar: _sent ? null : ActionBar(children: [Expanded(child: BusyButton(label: 'send'.tr, icon: LucideIcons.send, onPressed: _send))]),
    );
  }
}
