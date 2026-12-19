import 'package:flutter/material.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/services/printer_service.dart';
import '../../../domain/models/printer_config.dart';

class BluetoothPrinterSection extends StatelessWidget {
  const BluetoothPrinterSection({
    super.key,
    required this.printerHardware,
    required this.bondedDevices,
    required this.loadingDevices,
    required this.testingConnection,
    required this.btNameController,
    required this.btAddressController,
    required this.onRequestPermission,
    required this.onLoadBondedDevices,
    required this.onTestConnection,
    required this.onSelectDevice,
  });

  final PrinterHardwareStatus? printerHardware;
  final List<BluetoothPrinterDevice> bondedDevices;
  final bool loadingDevices;
  final bool testingConnection;
  final TextEditingController btNameController;
  final TextEditingController btAddressController;
  final VoidCallback onRequestPermission;
  final VoidCallback onLoadBondedDevices;
  final VoidCallback onTestConnection;
  final void Function(BluetoothPrinterDevice device) onSelectDevice;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final hw = printerHardware;
    final currentAddr = btAddressController.text.trim().toUpperCase();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const SizedBox(height: 14),
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: theme.colorScheme.surfaceContainerLowest,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: theme.colorScheme.outlineVariant),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                hw == null
                    ? 'Memeriksa modul Bluetooth...'
                    : 'Bluetooth: ${hw.bluetoothAvailable ? (hw.bluetoothEnabled ? "Aktif" : "Nonaktif di Android") : "Mode Preview / Tidak Tersedia"} | Izin: ${hw.permissionGranted ? "Diizinkan" : "Perlu Izin"}',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  OutlinedButton.icon(
                    onPressed: onRequestPermission,
                    icon: const Icon(Icons.bluetooth_searching, size: 18),
                    label: const Text('Izin Bluetooth'),
                  ),
                  OutlinedButton.icon(
                    onPressed: loadingDevices ? null : onLoadBondedDevices,
                    icon: const Icon(Icons.refresh, size: 18),
                    label: Text(loadingDevices ? 'Memuat...' : 'Muat Printer Ter-pair'),
                  ),
                  OutlinedButton.icon(
                    onPressed: testingConnection ? null : onTestConnection,
                    icon: const Icon(Icons.link, size: 18),
                    label: Text(testingConnection ? 'Menguji...' : 'Tes Koneksi'),
                  ),
                ],
              ),
              if (bondedDevices.isNotEmpty) ...[
                const SizedBox(height: 10),
                const Text(
                  'Pilih Printer Ter-pair',
                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 6),
                for (final device in bondedDevices)
                  ListTile(
                    dense: true,
                    contentPadding: const EdgeInsets.symmetric(horizontal: 8),
                    leading: const Icon(Icons.print),
                    title: Text(device.name, overflow: TextOverflow.ellipsis),
                    subtitle: Text(device.address),
                    trailing: currentAddr == device.address.toUpperCase()
                        ? const Icon(Icons.check_circle, color: AppTheme.brandTeal)
                        : null,
                    onTap: () => onSelectDevice(device),
                  ),
              ],
            ],
          ),
        ),
        const SizedBox(height: 12),
        LayoutBuilder(
          builder: (context, constraints) {
            final wide = constraints.maxWidth >= 520;
            final nameField = TextField(
              controller: btNameController,
              decoration: const InputDecoration(
                labelText: 'Nama Printer Bluetooth',
                hintText: 'Contoh: Panda PRJ-58D',
              ),
            );
            final addrField = TextField(
              controller: btAddressController,
              decoration: const InputDecoration(
                labelText: 'Alamat MAC Bluetooth',
                hintText: '00:11:22:33:44:55',
              ),
            );
            if (wide) {
              return Row(
                children: [
                  Expanded(child: nameField),
                  const SizedBox(width: 12),
                  Expanded(child: addrField),
                ],
              );
            }
            return Column(
              children: [nameField, const SizedBox(height: 12), addrField],
            );
          },
        ),
      ],
    );
  }
}
