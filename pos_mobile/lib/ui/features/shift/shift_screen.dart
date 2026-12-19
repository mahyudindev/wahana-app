import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/di/providers.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../auth/pos_session_notifier.dart';

class ShiftScreen extends ConsumerStatefulWidget {
  const ShiftScreen({super.key});

  @override
  ConsumerState<ShiftScreen> createState() => _ShiftScreenState();
}

class _ShiftScreenState extends ConsumerState<ShiftScreen> {
  final _cashCtrl = TextEditingController(text: '100000');
  final _notesCtrl = TextEditingController();
  bool _busy = false;
  String? _message;
  bool _isError = false;

  @override
  void dispose() {
    _cashCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _openShift() async {
    final opening = int.tryParse(_cashCtrl.text.trim()) ?? -1;
    if (opening < 0) {
      setState(() {
        _isError = true;
        _message = 'Modal awal kasir harus angka >= 0.';
      });
      return;
    }

    setState(() {
      _busy = true;
      _message = null;
      _isError = false;
    });

    try {
      final shift = await ref.read(posRepositoryProvider).openShift(
            openingCash: opening,
            notes: _notesCtrl.text.trim(),
          );
      ref.read(posSessionProvider.notifier).setActiveShift(shift);
      if (!mounted) return;
      setState(() {
        _busy = false;
        _message = 'Shift ${shift.shiftNumber} berhasil dibuka.';
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _isError = true;
        _message = e.message;
      });
    }
  }

  Future<void> _closeShift(String shiftId, int expectedCash) async {
    final actualCtrl = TextEditingController(text: '$expectedCash');
    final notesCtrl = TextEditingController();

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Tutup Shift & Hitung Kas'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Estimasi kas sistem: ${PosFormatters.idr(expectedCash)}', style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 12),
            TextField(
              controller: actualCtrl,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(labelText: 'Total Kas Fisik di Laci (IDR)'),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: notesCtrl,
              decoration: const InputDecoration(labelText: 'Catatan Penutupan (Opsional)'),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Konfirmasi Tutup')),
        ],
      ),
    );

    if (ok != true) return;

    setState(() {
      _busy = true;
      _message = null;
      _isError = false;
    });

    try {
      final closed = await ref.read(posRepositoryProvider).closeShift(
            shiftId: shiftId,
            actualCash: int.tryParse(actualCtrl.text.trim()) ?? 0,
            notes: notesCtrl.text.trim(),
          );
      ref.read(posSessionProvider.notifier).setActiveShift(null);
      if (!mounted) return;
      setState(() {
        _busy = false;
        _message = 'Shift ${closed.shiftNumber} ditutup. Selisih kas: ${PosFormatters.idr(closed.cashVariance ?? 0)}';
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _isError = true;
        _message = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final shift = ref.watch(posSessionProvider).activeShift;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 640),
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Expanded(
                        child: Text(
                          'Manajemen Shift Kasir',
                          style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                        ),
                      ),
                      IconButton(
                        onPressed: () => ref.read(posSessionProvider.notifier).refreshShift(),
                        icon: const Icon(Icons.refresh),
                        tooltip: 'Refresh shift',
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  if (shift != null) ...[
                    Text('No. Shift: ${shift.shiftNumber}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
                    const SizedBox(height: 12),
                    _kv('Modal Awal', PosFormatters.idr(shift.openingCash)),
                    _kv('Top-Up Tunai', PosFormatters.idr(shift.cashTopupTotal)),
                    _kv('Top-Up Non-Tunai', PosFormatters.idr(shift.noncashTopupTotal)),
                    _kv('Biaya Kartu Tunai', PosFormatters.idr(shift.cardFeeCashTotal)),
                    const Divider(height: 20),
                    _kv('Estimasi Kas Laci', PosFormatters.idr(shift.computedExpectedCash), highlight: true),
                    const SizedBox(height: 16),
                    FilledButton(
                      style: FilledButton.styleFrom(backgroundColor: Theme.of(context).colorScheme.error),
                      onPressed: _busy ? null : () => _closeShift(shift.id, shift.computedExpectedCash),
                      child: const Text('Tutup Shift & Rekonsiliasi Kas'),
                    ),
                  ] else ...[
                    const Text('Buka shift kasir baru untuk menerima pembayaran tunai dan top-up.'),
                    const SizedBox(height: 14),
                    TextField(
                      controller: _cashCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(labelText: 'Modal Awal Kasir (IDR)'),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _notesCtrl,
                      decoration: const InputDecoration(labelText: 'Catatan Pembukaan (Opsional)'),
                    ),
                    const SizedBox(height: 16),
                    FilledButton(
                      onPressed: _busy ? null : _openShift,
                      child: Text(_busy ? 'Membuka Shift...' : 'Buka Shift Sekarang'),
                    ),
                  ],
                  if (_message != null) ...[
                    const SizedBox(height: 12),
                    Text(
                      _message!,
                      style: TextStyle(
                        color: _isError ? Theme.of(context).colorScheme.error : AppTheme.brandTeal,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _kv(String label, String value, {bool highlight = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Expanded(child: Text(label)),
          const SizedBox(width: 8),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(
                fontWeight: highlight ? FontWeight.w800 : FontWeight.w600,
                fontSize: highlight ? 16 : 14,
                color: highlight ? AppTheme.brandTeal : null,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
