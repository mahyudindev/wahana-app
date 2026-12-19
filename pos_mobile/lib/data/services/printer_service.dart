import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import '../../core/utils/formatters.dart';
import '../../domain/models/printer_config.dart';
import '../../domain/models/transaction_models.dart';
import 'esc_pos_builder.dart';

class PrintResult {
  const PrintResult({required this.printed, required this.message});

  final bool printed;
  final String message;
}

class PrinterHardwareStatus {
  const PrinterHardwareStatus({
    required this.bluetoothAvailable,
    required this.bluetoothEnabled,
    required this.permissionGranted,
  });

  final bool bluetoothAvailable;
  final bool bluetoothEnabled;
  final bool permissionGranted;
}

class PrinterService {
  static const _channel = MethodChannel('id.playground.pos/printer');

  Future<PrinterHardwareStatus> getStatus() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return const PrinterHardwareStatus(
        bluetoothAvailable: false,
        bluetoothEnabled: false,
        permissionGranted: false,
      );
    }
    try {
      final res = await _channel.invokeMapMethod<String, dynamic>('getStatus');
      return PrinterHardwareStatus(
        bluetoothAvailable: res?['bluetoothAvailable'] == true,
        bluetoothEnabled: res?['bluetoothEnabled'] == true,
        permissionGranted: res?['permissionGranted'] == true,
      );
    } catch (_) {
      return const PrinterHardwareStatus(
        bluetoothAvailable: false,
        bluetoothEnabled: false,
        permissionGranted: false,
      );
    }
  }

  Future<bool> requestBluetoothPermission() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return false;
    try {
      return await _channel.invokeMethod<bool>('requestBluetoothPermission') ?? false;
    } catch (_) {
      return false;
    }
  }

  Future<List<BluetoothPrinterDevice>> getBondedBluetoothDevices() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return const [];
    final raw = await _channel.invokeListMethod<dynamic>('getBondedDevices');
    if (raw == null) return const [];
    return raw
        .whereType<Map>()
        .map(
          (m) => BluetoothPrinterDevice(
            name: (m['name'] ?? 'Bluetooth Printer').toString(),
            address: (m['address'] ?? '').toString(),
          ),
        )
        .where((d) => d.address.isNotEmpty)
        .toList();
  }

  Future<PrintResult> testBluetoothConnection(String address) async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return const PrintResult(
        printed: false,
        message: 'Tes koneksi Bluetooth hanya tersedia pada perangkat Android.',
      );
    }
    try {
      final res = await _channel.invokeMapMethod<String, dynamic>(
        'testBluetoothConnection',
        {'address': address},
      );
      return PrintResult(
        printed: res?['ok'] == true,
        message: (res?['message'] ?? 'Tidak ada respons dari printer.').toString(),
      );
    } catch (e) {
      return PrintResult(printed: false, message: 'Gagal uji koneksi: $e');
    }
  }

  Future<PrintResult> printReceipt(ReceiptData receipt, PrinterConfig config) async {
    if (config.mode == PrinterMode.none) {
      return const PrintResult(
        printed: false,
        message: 'Mode cetak disetel Preview Saja di Pengaturan Printer.',
      );
    }

    if (config.mode == PrinterMode.bluetooth && (config.bluetoothAddress == null || config.bluetoothAddress!.isEmpty)) {
      return const PrintResult(
        printed: false,
        message: 'Printer Bluetooth belum dipilih. Pilih printer di menu Pengaturan.',
      );
    }

    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return PrintResult(
        printed: false,
        message:
            'Mode preview desktop (${config.paperWidthMm}mm, ${config.mode.label}): ESC/POS siap kirim saat berjalan di Android.',
      );
    }

    final bytes = EscPosBuilder.buildReceipt(receipt, config);

    try {
      final res = await _channel.invokeMapMethod<String, dynamic>(
        'printEscPosBytes',
        {
          'mode': config.mode.value,
          'address': config.bluetoothAddress,
          'bytes': bytes,
          'text': formatReceiptText(receipt, config),
        },
      );
      if (res?['printed'] == true) {
        return PrintResult(
          printed: true,
          message: 'Struk berhasil dicetak (${config.paperWidthMm}mm, ${config.copies}x).',
        );
      }
      return PrintResult(
        printed: false,
        message: 'Printer gagal mencetak (${res?['reason'] ?? 'UNKNOWN'}). Transaksi tetap sah di server.',
      );
    } catch (e) {
      return PrintResult(
        printed: false,
        message: 'Error printer ($e). Transaksi tetap sah di server.',
      );
    }
  }

  String formatReceiptText(ReceiptData r, [PrinterConfig config = const PrinterConfig()]) {
    final sep = '-' * config.charsPerLine;
    return [
      r.playgroundName.toUpperCase(),
      if (config.customHeader?.trim().isNotEmpty == true) config.customHeader!.trim(),
      sep,
      'No   : ${r.transactionNumber}',
      'Wkt  : ${r.transactedAtWib}',
      'Tipe : ${r.type}',
      'Nama : ${r.memberName}',
      'HP   : ${r.maskedPhone}',
      'Item : ${r.description}',
      'Nilai: ${PosFormatters.idr(r.amount)}',
      'Sblm : ${PosFormatters.idr(r.balanceBefore)}',
      'Sisa : ${PosFormatters.idr(r.balanceAfter)}',
      'Staf : ${r.staffName}',
      sep,
      if (config.customFooter?.trim().isNotEmpty == true)
        config.customFooter!.trim()
      else if (r.footer != null && r.footer!.isNotEmpty)
        r.footer!,
    ].join('\n');
  }
}
