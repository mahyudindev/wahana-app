import 'package:flutter/material.dart';
import '../../core/utils/formatters.dart';
import '../../data/services/printer_service.dart';
import '../../domain/models/printer_config.dart';
import '../../domain/models/transaction_models.dart';

class ReceiptDialog extends StatefulWidget {
  const ReceiptDialog({
    super.key,
    required this.receipt,
    required this.printerService,
    required this.printerConfig,
  });

  final ReceiptData receipt;
  final PrinterService printerService;
  final PrinterConfig printerConfig;

  @override
  State<ReceiptDialog> createState() => _ReceiptDialogState();
}

class _ReceiptDialogState extends State<ReceiptDialog> {
  String? _printFeedback;
  bool _printing = false;

  Future<void> _print() async {
    setState(() {
      _printing = true;
      _printFeedback = null;
    });
    final res = await widget.printerService.printReceipt(widget.receipt, widget.printerConfig);
    if (!mounted) return;
    setState(() {
      _printing = false;
      _printFeedback = res.message;
    });
  }

  @override
  Widget build(BuildContext context) {
    final r = widget.receipt;
    return AlertDialog(
      title: Text('Struk ${r.transactionNumber}'),
      content: SingleChildScrollView(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 360),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Theme.of(context).colorScheme.surfaceContainerLowest,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Theme.of(context).colorScheme.outline),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Center(
                      child: Text(
                        r.playgroundName.toUpperCase(),
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                      ),
                    ),
                    const Divider(height: 16),
                    _row('No. Transaksi', r.transactionNumber),
                    _row('Waktu', r.transactedAtWib),
                    _row('Tipe', r.type),
                    _row('Member', '${r.memberName} (${r.maskedPhone})'),
                    _row('Item', r.description),
                    const Divider(height: 14),
                    _row('Nominal', PosFormatters.idr(r.amount), bold: true),
                    _row('Saldo Awal', PosFormatters.idr(r.balanceBefore)),
                    _row('Saldo Akhir', PosFormatters.idr(r.balanceAfter), bold: true),
                    _row('Staf', r.staffName),
                  ],
                ),
              ),
              if (_printFeedback != null) ...[
                const SizedBox(height: 10),
                Text(
                  _printFeedback!,
                  style: TextStyle(fontSize: 12, color: Theme.of(context).colorScheme.secondary),
                ),
              ],
            ],
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Tutup'),
        ),
        FilledButton.icon(
          onPressed: _printing ? null : _print,
          icon: const Icon(Icons.print),
          label: Text(_printing ? 'Mencetak...' : 'Cetak / Cetak Ulang'),
        ),
      ],
    );
  }

  Widget _row(String label, String val, {bool bold = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 92,
            child: Text(label, style: const TextStyle(fontSize: 12, color: Colors.grey)),
          ),
          Expanded(
            child: Text(
              val,
              textAlign: TextAlign.right,
              style: TextStyle(
                fontSize: 12,
                fontWeight: bold ? FontWeight.w700 : FontWeight.w500,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
