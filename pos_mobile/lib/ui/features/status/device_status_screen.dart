import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/di/providers.dart';
import '../../../data/services/nfc_service.dart';
import '../../../data/services/printer_service.dart';
import '../auth/pos_session_notifier.dart';
import 'printer_settings_card.dart';

class DeviceStatusScreen extends ConsumerStatefulWidget {
  const DeviceStatusScreen({super.key});

  @override
  ConsumerState<DeviceStatusScreen> createState() => _DeviceStatusScreenState();
}

class _DeviceStatusScreenState extends ConsumerState<DeviceStatusScreen> {
  String _healthStatus = 'Belum diperiksa';
  NfcHardwareStatus? _nfcStatus;
  PrinterHardwareStatus? _printerHardware;

  @override
  void initState() {
    super.initState();
    Future.microtask(_checkAll);
  }

  Future<void> _checkAll() async {
    final nfc = await ref.read(nfcServiceProvider).getStatus();
    final printerHw = await ref.read(printerServiceProvider).getStatus();
    String healthText = 'Terhubung';
    try {
      final res = await ref.read(authRepositoryProvider).health();
      healthText = 'OK (${res['database']} | Min APK ${res['min_app_version']})';
    } catch (e) {
      healthText = 'Gagal terhubung ($e)';
    }

    if (!mounted) return;
    setState(() {
      _nfcStatus = nfc;
      _printerHardware = printerHw;
      _healthStatus = healthText;
    });
  }

  @override
  Widget build(BuildContext context) {
    final session = ref.watch(posSessionProvider);
    final printerCfg = session.printerConfig;

    final diagnosticsCard = Card(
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
                    'Status Perangkat & Jaringan',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
                  ),
                ),
                const SizedBox(width: 8),
                OutlinedButton.icon(
                  onPressed: _checkAll,
                  icon: const Icon(Icons.refresh),
                  label: const Text('Cek Ulang'),
                ),
              ],
            ),
            const SizedBox(height: 14),
            _tile('Server API', session.baseUrl, _healthStatus),
            _tile(
              'Pairing Terminal POS',
              session.deviceCode ?? 'Belum terhubung',
              session.isDevicePaired ? 'Terotorisasi' : 'Belum Pairing',
            ),
            _tile(
              'Hardware NFC Reader',
              'Android NfcAdapter / mPOS332',
              _nfcStatus == null
                  ? 'Memeriksa...'
                  : (_nfcStatus!.available
                      ? (_nfcStatus!.enabled ? 'Siap Memindai' : 'NFC Mati di Pengaturan')
                      : 'Mode Simulator / Non-NFC'),
            ),
            _tile(
              'Konfigurasi Printer Aktif',
              '${printerCfg.mode.label} (${printerCfg.paperWidthMm}mm, ${printerCfg.copies}x)',
              printerCfg.bluetoothAddress ??
                  (printerCfg.mode.value == 'mpos332' ? 'Built-in mPOS332' : 'Mode Preview'),
            ),
            _tile(
              'Kebijakan Default Dashboard',
              'Mode: ${session.settings?.defaultPrinterMode ?? 'bluetooth'} | Kertas: ${session.settings?.receiptPaperWidth ?? 58}mm',
              (session.settings?.autoPrintReceipt ?? true) ? 'Auto-Print Aktif' : 'Manual Cetak',
            ),
          ],
        ),
      ),
    );

    final printerCard = PrinterSettingsCard(
      printerHardware: _printerHardware,
      onRefreshHardware: _checkAll,
    );

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1120),
          child: LayoutBuilder(
            builder: (context, constraints) {
              if (constraints.maxWidth >= 900) {
                return Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(flex: 5, child: diagnosticsCard),
                    const SizedBox(width: 16),
                    Expanded(flex: 7, child: printerCard),
                  ],
                );
              }
              return Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  printerCard,
                  const SizedBox(height: 16),
                  diagnosticsCard,
                ],
              );
            },
          ),
        ),
      ),
    );
  }

  Widget _tile(String title, String subtitle, String status) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
              ),
              const SizedBox(width: 8),
              Flexible(
                child: Text(
                  status,
                  textAlign: TextAlign.right,
                  style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 12),
                ),
              ),
            ],
          ),
          const SizedBox(height: 2),
          Text(subtitle, style: Theme.of(context).textTheme.bodySmall),
          const Divider(height: 16),
        ],
      ),
    );
  }
}
