import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/di/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/services/printer_service.dart';
import '../../../domain/models/printer_config.dart';
import '../../../domain/models/transaction_models.dart';
import '../auth/pos_session_notifier.dart';
import 'bluetooth_printer_section.dart';

class PrinterSettingsCard extends ConsumerStatefulWidget {
  const PrinterSettingsCard({
    super.key,
    required this.printerHardware,
    required this.onRefreshHardware,
  });

  final PrinterHardwareStatus? printerHardware;
  final Future<void> Function() onRefreshHardware;

  @override
  ConsumerState<PrinterSettingsCard> createState() => _PrinterSettingsCardState();
}

class _PrinterSettingsCardState extends ConsumerState<PrinterSettingsCard> {
  late PrinterConfig _draft;
  late final TextEditingController _btNameCtrl;
  late final TextEditingController _btAddrCtrl;
  late final TextEditingController _headerCtrl;
  late final TextEditingController _footerCtrl;

  List<BluetoothPrinterDevice> _bondedDevices = const [];
  bool _loadingDevices = false;
  bool _testingConnection = false;
  bool _saving = false;
  bool _printingTest = false;
  String? _statusFeedback;
  bool _feedbackIsError = false;

  @override
  void initState() {
    super.initState();
    _draft = ref.read(posSessionProvider).printerConfig;
    _btNameCtrl = TextEditingController(text: _draft.bluetoothName ?? '');
    _btAddrCtrl = TextEditingController(text: _draft.bluetoothAddress ?? '');
    _headerCtrl = TextEditingController(text: _draft.customHeader ?? '');
    _footerCtrl = TextEditingController(text: _draft.customFooter ?? '');
  }

  @override
  void dispose() {
    _btNameCtrl.dispose();
    _btAddrCtrl.dispose();
    _headerCtrl.dispose();
    _footerCtrl.dispose();
    super.dispose();
  }

  PrinterConfig _collectConfig() {
    final btName = _btNameCtrl.text.trim();
    final btAddr = _btAddrCtrl.text.trim().toUpperCase();
    final header = _headerCtrl.text.trim();
    final footer = _footerCtrl.text.trim();

    return PrinterConfig(
      mode: _draft.mode,
      bluetoothName: btName.isEmpty ? null : btName,
      bluetoothAddress: btAddr.isEmpty ? null : btAddr,
      paperWidthMm: _draft.paperWidthMm,
      autoPrint: _draft.autoPrint,
      copies: _draft.copies,
      customHeader: header.isEmpty ? null : header,
      customFooter: footer.isEmpty ? null : footer,
    );
  }

  Future<void> _requestPermission() async {
    final granted = await ref.read(printerServiceProvider).requestBluetoothPermission();
    await widget.onRefreshHardware();
    if (!mounted) return;
    setState(() {
      _feedbackIsError = !granted;
      _statusFeedback = granted
          ? 'Izin Bluetooth diberikan. Silakan muat daftar printer ter-pair.'
          : 'Permintaan izin Bluetooth hanya berlaku pada Android 12+ fisik atau belum disetujui.';
    });
    if (granted) {
      await _loadBondedDevices();
    }
  }

  Future<void> _loadBondedDevices() async {
    setState(() {
      _loadingDevices = true;
      _statusFeedback = null;
    });
    try {
      final devices = await ref.read(printerServiceProvider).getBondedBluetoothDevices();
      if (!mounted) return;
      setState(() {
        _loadingDevices = false;
        _bondedDevices = devices;
        _feedbackIsError = false;
        _statusFeedback = devices.isEmpty
            ? 'Tidak ada printer Bluetooth ter-pair ditemukan. Pair printer dulu di Pengaturan Bluetooth Android, atau isi MAC secara manual.'
            : 'Ditemukan ${devices.length} perangkat Bluetooth ter-pair.';
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loadingDevices = false;
        _feedbackIsError = true;
        _statusFeedback = 'Gagal membaca daftar Bluetooth: $e';
      });
    }
  }

  Future<void> _testConnection() async {
    final addr = _btAddrCtrl.text.trim().toUpperCase();
    if (addr.isEmpty) {
      setState(() {
        _feedbackIsError = true;
        _statusFeedback = 'Isi atau pilih Alamat MAC Bluetooth terlebih dahulu.';
      });
      return;
    }
    setState(() {
      _testingConnection = true;
      _statusFeedback = null;
    });
    final res = await ref.read(printerServiceProvider).testBluetoothConnection(addr);
    if (!mounted) return;
    setState(() {
      _testingConnection = false;
      _feedbackIsError = !res.printed;
      _statusFeedback = res.message;
    });
  }

  Future<void> _saveConfig() async {
    final cfg = _collectConfig();
    if (cfg.mode == PrinterMode.bluetooth && (cfg.bluetoothAddress == null || cfg.bluetoothAddress!.isEmpty)) {
      setState(() {
        _feedbackIsError = true;
        _statusFeedback = 'Pilih printer Bluetooth atau isi alamat MAC sebelum menyimpan mode Bluetooth.';
      });
      return;
    }
    setState(() => _saving = true);
    await ref.read(posSessionProvider.notifier).updatePrinterConfig(cfg);
    if (!mounted) return;
    setState(() {
      _saving = false;
      _draft = cfg;
      _feedbackIsError = false;
      _statusFeedback = 'Pengaturan printer (${cfg.mode.label}, ${cfg.paperWidthMm}mm) disimpan ke terminal ini.';
    });
  }

  Future<void> _testPrint() async {
    final cfg = _collectConfig();
    final session = ref.read(posSessionProvider);
    setState(() {
      _printingTest = true;
      _statusFeedback = null;
    });
    final res = await ref.read(printerServiceProvider).printReceipt(
          ReceiptData(
            playgroundName: session.settings?.playgroundName ?? 'Playground Arena',
            transactionNumber: 'TEST-PRINT-001',
            type: 'UJI CETAK STRUK',
            transactedAtWib: 'WIB',
            memberName: 'Uji Perangkat Thermal',
            maskedPhone: '0812****000',
            description: 'Tes Koneksi (${cfg.mode.value} / ${cfg.paperWidthMm}mm)',
            amount: 25000,
            balanceBefore: 100000,
            balanceAfter: 75000,
            staffName: session.user?.name ?? 'Kasir POS',
            footer: session.settings?.receiptFooter,
          ),
          cfg,
        );
    if (!mounted) return;
    setState(() {
      _printingTest = false;
      _feedbackIsError = !res.printed && cfg.mode != PrinterMode.none;
      _statusFeedback = res.message;
    });
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Pengaturan Printer Thermal & Struk',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 4),
            Text(
              'Konfigurasikan printer Bluetooth ESC/POS eksternal atau printer bawaan mPOS332 pada terminal ini.',
              style: theme.textTheme.bodySmall,
            ),
            const SizedBox(height: 16),
            DropdownButtonFormField<PrinterMode>(
              initialValue: _draft.mode,
              isExpanded: true,
              decoration: const InputDecoration(labelText: 'Mode Printer Terminal'),
              items: PrinterMode.values
                  .map((m) => DropdownMenuItem(value: m, child: Text(m.label)))
                  .toList(),
              onChanged: (val) {
                if (val != null) setState(() => _draft = _draft.copyWith(mode: val));
              },
            ),
            if (_draft.mode == PrinterMode.bluetooth)
              BluetoothPrinterSection(
                printerHardware: widget.printerHardware,
                bondedDevices: _bondedDevices,
                loadingDevices: _loadingDevices,
                testingConnection: _testingConnection,
                btNameController: _btNameCtrl,
                btAddressController: _btAddrCtrl,
                onRequestPermission: _requestPermission,
                onLoadBondedDevices: _loadBondedDevices,
                onTestConnection: _testConnection,
                onSelectDevice: (device) {
                  setState(() {
                    _btNameCtrl.text = device.name;
                    _btAddrCtrl.text = device.address;
                    _draft = _draft.copyWith(
                      bluetoothName: device.name,
                      bluetoothAddress: device.address,
                    );
                  });
                },
              ),
            const SizedBox(height: 14),
            LayoutBuilder(
              builder: (context, constraints) {
                final wide = constraints.maxWidth >= 520;
                final paperField = DropdownButtonFormField<int>(
                  initialValue: _draft.paperWidthMm,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Lebar Kertas Thermal'),
                  items: const [
                    DropdownMenuItem(value: 58, child: Text('58 mm (32 kolom)')),
                    DropdownMenuItem(value: 80, child: Text('80 mm (48 kolom)')),
                  ],
                  onChanged: (v) {
                    if (v != null) setState(() => _draft = _draft.copyWith(paperWidthMm: v));
                  },
                );
                final copiesField = DropdownButtonFormField<int>(
                  initialValue: _draft.copies.clamp(1, 3),
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Jumlah Salinan Cetak'),
                  items: const [
                    DropdownMenuItem(value: 1, child: Text('1 Salinan')),
                    DropdownMenuItem(value: 2, child: Text('2 Salinan')),
                    DropdownMenuItem(value: 3, child: Text('3 Salinan')),
                  ],
                  onChanged: (v) {
                    if (v != null) setState(() => _draft = _draft.copyWith(copies: v));
                  },
                );
                if (wide) {
                  return Row(
                    children: [
                      Expanded(child: paperField),
                      const SizedBox(width: 12),
                      Expanded(child: copiesField),
                    ],
                  );
                }
                return Column(children: [paperField, const SizedBox(height: 12), copiesField]);
              },
            ),
            const SizedBox(height: 6),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Cetak Struk Otomatis', style: TextStyle(fontWeight: FontWeight.w600)),
              subtitle: const Text('Otomatis cetak struk setelah transaksi tiket masuk atau top-up berhasil'),
              value: _draft.autoPrint,
              onChanged: (val) => setState(() => _draft = _draft.copyWith(autoPrint: val)),
            ),
            const SizedBox(height: 8),
            TextField(
              controller: _headerCtrl,
              decoration: const InputDecoration(
                labelText: 'Header Tambahan Struk (Opsional)',
                hintText: 'Contoh: Cabang Utama Lt. 2',
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _footerCtrl,
              decoration: const InputDecoration(
                labelText: 'Footer Struk Lokal (Opsional)',
                hintText: 'Kosongkan untuk mengikuti pengaturan dashboard owner',
              ),
            ),
            const SizedBox(height: 16),
            Wrap(
              spacing: 10,
              runSpacing: 10,
              children: [
                FilledButton.icon(
                  onPressed: _saving ? null : _saveConfig,
                  icon: const Icon(Icons.save),
                  label: Text(_saving ? 'Menyimpan...' : 'Simpan Pengaturan Printer'),
                ),
                OutlinedButton.icon(
                  onPressed: _printingTest ? null : _testPrint,
                  icon: const Icon(Icons.print),
                  label: Text(_printingTest ? 'Mencetak...' : 'Cetak Struk Uji Coba'),
                ),
              ],
            ),
            if (_statusFeedback != null) ...[
              const SizedBox(height: 12),
              Text(
                _statusFeedback!,
                style: TextStyle(
                  fontWeight: FontWeight.w600,
                  color: _feedbackIsError ? theme.colorScheme.error : AppTheme.brandTeal,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
