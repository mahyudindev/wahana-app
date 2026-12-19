enum PrinterMode {
  bluetooth('bluetooth', 'Bluetooth Thermal (ESC/POS)'),
  mpos332('mpos332', 'Built-in Blueprint mPOS332'),
  none('none', 'Nonaktif (Preview Saja)');

  const PrinterMode(this.value, this.label);

  final String value;
  final String label;

  static PrinterMode fromValue(String? raw) {
    for (final m in PrinterMode.values) {
      if (m.value == raw) return m;
    }
    return PrinterMode.bluetooth;
  }
}

class BluetoothPrinterDevice {
  const BluetoothPrinterDevice({required this.name, required this.address});

  final String name;
  final String address;
}

class PrinterConfig {
  const PrinterConfig({
    this.mode = PrinterMode.bluetooth,
    this.bluetoothName,
    this.bluetoothAddress,
    this.paperWidthMm = 58,
    this.autoPrint = true,
    this.copies = 1,
    this.customHeader,
    this.customFooter,
  });

  final PrinterMode mode;
  final String? bluetoothName;
  final String? bluetoothAddress;
  final int paperWidthMm;
  final bool autoPrint;
  final int copies;
  final String? customHeader;
  final String? customFooter;

  int get charsPerLine => paperWidthMm >= 80 ? 48 : 32;

  PrinterConfig copyWith({
    PrinterMode? mode,
    String? bluetoothName,
    String? bluetoothAddress,
    bool clearBluetoothDevice = false,
    int? paperWidthMm,
    bool? autoPrint,
    int? copies,
    String? customHeader,
    String? customFooter,
  }) {
    return PrinterConfig(
      mode: mode ?? this.mode,
      bluetoothName: clearBluetoothDevice ? null : (bluetoothName ?? this.bluetoothName),
      bluetoothAddress: clearBluetoothDevice ? null : (bluetoothAddress ?? this.bluetoothAddress),
      paperWidthMm: paperWidthMm ?? this.paperWidthMm,
      autoPrint: autoPrint ?? this.autoPrint,
      copies: copies ?? this.copies,
      customHeader: customHeader ?? this.customHeader,
      customFooter: customFooter ?? this.customFooter,
    );
  }
}
