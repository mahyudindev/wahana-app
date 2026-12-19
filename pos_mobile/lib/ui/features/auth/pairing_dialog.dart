import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'pos_session_notifier.dart';

class PairingDialog extends ConsumerStatefulWidget {
  const PairingDialog({super.key});

  @override
  ConsumerState<PairingDialog> createState() => _PairingDialogState();
}

class _PairingDialogState extends ConsumerState<PairingDialog> {
  final _deviceCode = TextEditingController();
  final _pairingCode = TextEditingController();

  @override
  void dispose() {
    _deviceCode.dispose();
    _pairingCode.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final ok = await ref.read(posSessionProvider.notifier).pairDevice(
          deviceCode: _deviceCode.text,
          pairingCode: _pairingCode.text,
        );
    if (ok && mounted) {
      Navigator.of(context).pop(true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final session = ref.watch(posSessionProvider);
    return AlertDialog(
      title: const Text('Pairing Terminal POS'),
      content: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 380),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Masukkan Kode Terminal dan Kode Pairing yang dibuat dari Web Dashboard Owner/Admin.',
              style: TextStyle(fontSize: 13),
            ),
            const SizedBox(height: 14),
            TextField(
              controller: _deviceCode,
              textCapitalization: TextCapitalization.characters,
              decoration: const InputDecoration(
                labelText: 'Kode Terminal',
                hintText: 'Contoh: POS-01',
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _pairingCode,
              textCapitalization: TextCapitalization.characters,
              decoration: const InputDecoration(
                labelText: 'Kode Pairing (1 Kali Pakai)',
                hintText: 'Contoh: PAIR-AB12CD',
              ),
            ),
            if (session.errorMessage != null) ...[
              const SizedBox(height: 10),
              Text(
                session.errorMessage!,
                style: TextStyle(color: Theme.of(context).colorScheme.error, fontSize: 13),
              ),
            ],
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: session.isLoading ? null : () => Navigator.of(context).pop(false),
          child: const Text('Batal'),
        ),
        FilledButton(
          onPressed: session.isLoading ? null : _submit,
          child: Text(session.isLoading ? 'Menghubungkan...' : 'Aktifkan Perangkat'),
        ),
      ],
    );
  }
}
