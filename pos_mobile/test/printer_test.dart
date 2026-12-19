import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:playground_pos/data/services/esc_pos_builder.dart';
import 'package:playground_pos/data/services/printer_service.dart';
import 'package:playground_pos/data/services/session_storage.dart';
import 'package:playground_pos/domain/models/printer_config.dart';
import 'package:playground_pos/domain/models/transaction_models.dart';

void main() {
  const sampleReceipt = ReceiptData(
    playgroundName: 'Playground Arena',
    transactionNumber: 'TRX-20261218-0001',
    type: 'PLAY CHARGE',
    transactedAtWib: '18/12/2026 10:15:00 WIB',
    memberName: 'Raka Pratama',
    maskedPhone: '0812***890',
    description: 'Istana Balon x1',
    amount: 25000,
    balanceBefore: 100000,
    balanceAfter: 75000,
    staffName: 'Kasir Shift',
    footer: 'Terima kasih telah berkunjung',
  );

  test('EscPosBuilder formats 58mm and 80mm widths plus multi-copy receipts', () {
    final bytes58 = EscPosBuilder.buildReceipt(
      sampleReceipt,
      const PrinterConfig(
        mode: PrinterMode.bluetooth,
        bluetoothAddress: 'AA:BB:CC:DD:EE:FF',
        paperWidthMm: 58,
        copies: 1,
        customHeader: 'Cabang Pusat',
      ),
    );
    final decoded58 = utf8.decode(bytes58, allowMalformed: true);
    expect(decoded58, contains('-' * 32));
    expect(decoded58, isNot(contains('-' * 48)));
    expect(decoded58, contains('PLAYGROUND ARENA'));
    expect(decoded58, contains('Cabang Pusat'));
    expect(decoded58, contains('TRX-20261218-0001'));

    final bytes80 = EscPosBuilder.buildReceipt(
      sampleReceipt,
      const PrinterConfig(
        mode: PrinterMode.bluetooth,
        bluetoothAddress: 'AA:BB:CC:DD:EE:FF',
        paperWidthMm: 80,
        copies: 2,
        customFooter: 'Struk Copy Lokal',
      ),
    );
    final decoded80 = utf8.decode(bytes80, allowMalformed: true);
    expect(decoded80, contains('-' * 48));
    expect(decoded80, contains('[ASLI]'));
    expect(decoded80, contains('[SALINAN 2]'));
    expect(decoded80, contains('Struk Copy Lokal'));
  });

  test('SessionStorage saves and restores PrinterConfig accurately', () async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();
    final storage = SessionStorage(prefs);

    expect(storage.isPrinterConfiguredLocally, isFalse);

    const saved = PrinterConfig(
      mode: PrinterMode.bluetooth,
      bluetoothName: 'Panda PRJ-58D',
      bluetoothAddress: '00:11:22:33:44:55',
      paperWidthMm: 80,
      autoPrint: false,
      copies: 2,
      customHeader: 'Loket 1',
      customFooter: 'Simpan struk ini',
    );
    await storage.savePrinterConfig(saved);

    expect(storage.isPrinterConfiguredLocally, isTrue);
    final loaded = storage.loadPrinterConfig();
    expect(loaded.mode, PrinterMode.bluetooth);
    expect(loaded.bluetoothName, 'Panda PRJ-58D');
    expect(loaded.bluetoothAddress, '00:11:22:33:44:55');
    expect(loaded.paperWidthMm, 80);
    expect(loaded.autoPrint, isFalse);
    expect(loaded.copies, 2);
    expect(loaded.customHeader, 'Loket 1');
    expect(loaded.customFooter, 'Simpan struk ini');
  });

  test('PrinterService guards mode none and missing Bluetooth address safely', () async {
    final service = PrinterService();

    final noneResult = await service.printReceipt(
      sampleReceipt,
      const PrinterConfig(mode: PrinterMode.none),
    );
    expect(noneResult.printed, isFalse);
    expect(noneResult.message, contains('Preview Saja'));

    final missingAddrResult = await service.printReceipt(
      sampleReceipt,
      const PrinterConfig(mode: PrinterMode.bluetooth),
    );
    expect(missingAddrResult.printed, isFalse);
    expect(missingAddrResult.message, contains('belum dipilih'));
  });
}
