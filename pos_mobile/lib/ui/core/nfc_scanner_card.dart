import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';

class NfcScannerCard extends StatefulWidget {
  const NfcScannerCard({
    super.key,
    required this.title,
    required this.subtitle,
    required this.onUidCaptured,
    this.isBusy = false,
  });

  final String title;
  final String subtitle;
  final ValueChanged<String> onUidCaptured;
  final bool isBusy;

  @override
  State<NfcScannerCard> createState() => _NfcScannerCardState();
}

class _NfcScannerCardState extends State<NfcScannerCard> {
  final _uidController = TextEditingController();

  @override
  void dispose() {
    _uidController.dispose();
    super.dispose();
  }

  void _submitManual() {
    final text = _uidController.text.trim();
    if (text.length < 4 || widget.isBusy) return;
    widget.onUidCaptured(text);
  }

  @override
  Widget build(BuildContext context) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Row(
              children: [
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: AppTheme.brandNavy,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(Icons.nfc, color: Colors.white),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(widget.title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
                      const SizedBox(height: 2),
                      Text(widget.subtitle, style: Theme.of(context).textTheme.bodySmall),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _uidController,
                    textCapitalization: TextCapitalization.characters,
                    decoration: const InputDecoration(
                      labelText: 'UID Kartu NFC (Tap reader atau ketik manual)',
                      hintText: 'Contoh: 04A1B2C3',
                    ),
                    onSubmitted: (_) => _submitManual(),
                  ),
                ),
                const SizedBox(width: 10),
                FilledButton.icon(
                  onPressed: widget.isBusy ? null : _submitManual,
                  icon: widget.isBusy
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                        )
                      : const Icon(Icons.search),
                  label: const Text('Cek UID'),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
