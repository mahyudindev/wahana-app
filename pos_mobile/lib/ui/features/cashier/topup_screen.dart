import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../../core/di/providers.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../domain/models/printer_config.dart';
import '../../../domain/models/transaction_models.dart';
import '../../core/nfc_scanner_card.dart';
import '../../core/receipt_dialog.dart';
import '../auth/pos_session_notifier.dart';

class TopupScreen extends ConsumerStatefulWidget {
  const TopupScreen({super.key});

  @override
  ConsumerState<TopupScreen> createState() => _TopupScreenState();
}

class _TopupScreenState extends ConsumerState<TopupScreen> {
  final _amountCtrl = TextEditingController(text: '50000');
  final _notesCtrl = TextEditingController();
  StreamSubscription<String>? _nfcSub;

  CardLookupResult? _lookup;
  String _paymentMethod = 'cash';
  bool _busy = false;
  String? _error;
  String? _success;
  String? _printMessage;
  ReceiptData? _receipt;
  String _idempotencyKey = PosFormatters.newIdempotencyKey();

  @override
  void initState() {
    super.initState();
    Future.microtask(() {
      final nfc = ref.read(nfcServiceProvider);
      nfc.startReader();
      _nfcSub = nfc.uidStream.listen((uid) {
        if (mounted) _lookupUid(uid);
      });
    });
  }

  @override
  void dispose() {
    _nfcSub?.cancel();
    _amountCtrl.dispose();
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _lookupUid(String uid) async {
    setState(() {
      _busy = true;
      _error = null;
      _success = null;
      _printMessage = null;
    });
    try {
      final res = await ref.read(posRepositoryProvider).lookupCard(uid);
      if (!mounted) return;
      setState(() {
        _busy = false;
        _lookup = res;
        _idempotencyKey = PosFormatters.newIdempotencyKey();
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = e.message;
      });
    }
  }

  Future<void> _submitTopup() async {
    if (_lookup == null || _busy) return;
    final amount = int.tryParse(_amountCtrl.text.trim()) ?? 0;
    if (amount < 1000) {
      setState(() => _error = 'Minimal top-up adalah Rp 1.000.');
      return;
    }

    setState(() {
      _busy = true;
      _error = null;
      _success = null;
      _printMessage = null;
    });

    try {
      final data = await ref.read(posRepositoryProvider).topup(
            cardUid: _lookup!.cardUid,
            memberId: _lookup!.memberId,
            amount: amount,
            paymentMethod: _paymentMethod,
            idempotencyKey: _idempotencyKey,
            notes: _notesCtrl.text.trim(),
          );
      final session = ref.read(posSessionProvider);
      final receipt = ReceiptData.fromTopupJson(
        data,
        session.settings?.playgroundName ?? 'Playground Arena',
        session.settings?.receiptFooter ?? '',
      );
      await ref.read(posSessionProvider.notifier).refreshShift();

      if (!mounted) return;
      setState(() {
        _busy = false;
        _receipt = receipt;
        _lookup = CardLookupResult(
          cardId: _lookup!.cardId,
          cardUid: _lookup!.cardUid,
          cardStatus: _lookup!.cardStatus,
          memberId: _lookup!.memberId,
          memberCode: _lookup!.memberCode,
          memberName: _lookup!.memberName,
          maskedPhone: _lookup!.maskedPhone,
          memberStatus: _lookup!.memberStatus,
          walletBalance: receipt.balanceAfter,
        );
        _idempotencyKey = PosFormatters.newIdempotencyKey();
        _success = 'Top-up berhasil! Saldo baru: ${PosFormatters.idr(receipt.balanceAfter)}';
      });

      if (session.printerConfig.autoPrint && session.printerConfig.mode != PrinterMode.none) {
        final printRes = await ref.read(printerServiceProvider).printReceipt(
              receipt,
              session.printerConfig,
            );
        if (!mounted) return;
        setState(() => _printMessage = printRes.message);
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final session = ref.watch(posSessionProvider);
    final hasShift = session.activeShift != null;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 960),
          child: LayoutBuilder(
            builder: (context, constraints) {
              final isWide = constraints.maxWidth >= 700;
              final leftPane = Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  if (!hasShift)
                    Card(
                      color: Colors.amber.shade100,
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            const Text(
                              'Shift Kasir Belum Dibuka',
                              style: TextStyle(fontWeight: FontWeight.w800, color: Colors.black87),
                            ),
                            const SizedBox(height: 4),
                            const Text(
                              'Buka shift terlebih dahulu sebelum memproses top-up tunai.',
                              style: TextStyle(fontSize: 13, color: Colors.black87),
                            ),
                            const SizedBox(height: 8),
                            FilledButton(
                              onPressed: () => context.go('/shift'),
                              child: const Text('Buka Shift Sekarang'),
                            ),
                          ],
                        ),
                      ),
                    ),
                  if (!hasShift) const SizedBox(height: 12),
                  NfcScannerCard(
                    title: 'Tap Kartu untuk Top-Up',
                    subtitle: 'Baca UID kartu member sebelum mengisi saldo.',
                    isBusy: _busy,
                    onUidCaptured: _lookupUid,
                  ),
                  if (_lookup != null) ...[
                    const SizedBox(height: 12),
                    Card(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(_lookup!.memberName, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800)),
                            Text('${_lookup!.memberCode} | ${_lookup!.maskedPhone}', style: const TextStyle(fontSize: 13, color: Colors.grey)),
                            const SizedBox(height: 10),
                            Text(
                              'Saldo Saat Ini: ${PosFormatters.idr(_lookup!.walletBalance)}',
                              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: AppTheme.brandTeal),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ],
              );

              final rightPane = Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text('Detail Top-Up', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 12),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [20000, 50000, 100000, 200000].map((val) {
                          return OutlinedButton(
                            onPressed: () => setState(() => _amountCtrl.text = '$val'),
                            child: Text(PosFormatters.idr(val)),
                          );
                        }).toList(),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: _amountCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Nominal Top-Up (IDR)'),
                      ),
                      const SizedBox(height: 12),
                      DropdownButtonFormField<String>(
                        initialValue: _paymentMethod,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Metode Pembayaran'),
                        items: const [
                          DropdownMenuItem(value: 'cash', child: Text('Tunai di Kasir')),
                          DropdownMenuItem(value: 'noncash', child: Text('Non-Tunai (QRIS / EDC)')),
                        ],
                        onChanged: (v) => setState(() => _paymentMethod = v ?? 'cash'),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: _notesCtrl,
                        decoration: const InputDecoration(labelText: 'Catatan (Opsional)'),
                      ),
                      if (_error != null) ...[
                        const SizedBox(height: 10),
                        Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error, fontWeight: FontWeight.w600)),
                      ],
                      if (_success != null) ...[
                        const SizedBox(height: 10),
                        Text(_success!, style: const TextStyle(color: AppTheme.brandTeal, fontWeight: FontWeight.w700)),
                      ],
                      if (_printMessage != null) ...[
                        const SizedBox(height: 4),
                        Text(_printMessage!, style: Theme.of(context).textTheme.bodySmall),
                      ],
                      const SizedBox(height: 16),
                      FilledButton(
                        onPressed: (!hasShift || _lookup == null || _busy) ? null : _submitTopup,
                        child: Text(_busy ? 'Memproses...' : 'Proses Top-Up Saldo'),
                      ),
                      if (_receipt != null) ...[
                        const SizedBox(height: 10),
                        OutlinedButton.icon(
                          onPressed: () {
                            showDialog<void>(
                              context: context,
                              builder: (_) => ReceiptDialog(
                                receipt: _receipt!,
                                printerService: ref.read(printerServiceProvider),
                                printerConfig: session.printerConfig,
                              ),
                            );
                          },
                          icon: const Icon(Icons.print),
                          label: const Text('Cetak Struk Top-Up'),
                        ),
                      ],
                    ],
                  ),
                ),
              );

              if (isWide) {
                return Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(child: leftPane),
                    const SizedBox(width: 16),
                    Expanded(child: rightPane),
                  ],
                );
              }

              return Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  leftPane,
                  const SizedBox(height: 16),
                  rightPane,
                ],
              );
            },
          ),
        ),
      ),
    );
  }
}
