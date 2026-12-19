import 'package:shared_preferences/shared_preferences.dart';
import '../../domain/models/printer_config.dart';

class SessionStorage {
  SessionStorage(this._prefs);

  final SharedPreferences _prefs;

  static const _keyBaseUrl = 'pos_base_url';
  static const _keyDeviceId = 'pos_device_id';
  static const _keyDeviceCode = 'pos_device_code';
  static const _keyDeviceToken = 'pos_device_token';
  static const _keyBearerToken = 'pos_bearer_token';
  static const _keyDarkTheme = 'pos_dark_theme';

  static const _keyPrinterConfigured = 'pos_printer_configured';
  static const _keyPrinterMode = 'pos_printer_mode';
  static const _keyPrinterBtName = 'pos_printer_bt_name';
  static const _keyPrinterBtAddr = 'pos_printer_bt_addr';
  static const _keyPrinterPaperMm = 'pos_printer_paper_mm';
  static const _keyPrinterAuto = 'pos_printer_auto';
  static const _keyPrinterCopies = 'pos_printer_copies';
  static const _keyPrinterHeader = 'pos_printer_header';
  static const _keyPrinterFooter = 'pos_printer_footer';

  String get baseUrl => _prefs.getString(_keyBaseUrl) ?? 'http://127.0.0.1:8010';
  String? get deviceId => _prefs.getString(_keyDeviceId);
  String? get deviceCode => _prefs.getString(_keyDeviceCode);
  String? get deviceToken => _prefs.getString(_keyDeviceToken);
  String? get bearerToken => _prefs.getString(_keyBearerToken);
  bool get isDarkTheme => _prefs.getBool(_keyDarkTheme) ?? false;
  bool get isPrinterConfiguredLocally => _prefs.getBool(_keyPrinterConfigured) ?? false;

  PrinterConfig loadPrinterConfig() {
    return PrinterConfig(
      mode: PrinterMode.fromValue(_prefs.getString(_keyPrinterMode)),
      bluetoothName: _prefs.getString(_keyPrinterBtName),
      bluetoothAddress: _prefs.getString(_keyPrinterBtAddr),
      paperWidthMm: _prefs.getInt(_keyPrinterPaperMm) ?? 58,
      autoPrint: _prefs.getBool(_keyPrinterAuto) ?? true,
      copies: _prefs.getInt(_keyPrinterCopies) ?? 1,
      customHeader: _prefs.getString(_keyPrinterHeader),
      customFooter: _prefs.getString(_keyPrinterFooter),
    );
  }

  Future<void> savePrinterConfig(PrinterConfig config, {bool markConfigured = true}) async {
    if (markConfigured) {
      await _prefs.setBool(_keyPrinterConfigured, true);
    }
    await _prefs.setString(_keyPrinterMode, config.mode.value);
    if (config.bluetoothName != null) {
      await _prefs.setString(_keyPrinterBtName, config.bluetoothName!);
    } else {
      await _prefs.remove(_keyPrinterBtName);
    }
    if (config.bluetoothAddress != null) {
      await _prefs.setString(_keyPrinterBtAddr, config.bluetoothAddress!);
    } else {
      await _prefs.remove(_keyPrinterBtAddr);
    }
    await _prefs.setInt(_keyPrinterPaperMm, config.paperWidthMm);
    await _prefs.setBool(_keyPrinterAuto, config.autoPrint);
    await _prefs.setInt(_keyPrinterCopies, config.copies);
    if (config.customHeader != null) {
      await _prefs.setString(_keyPrinterHeader, config.customHeader!);
    } else {
      await _prefs.remove(_keyPrinterHeader);
    }
    if (config.customFooter != null) {
      await _prefs.setString(_keyPrinterFooter, config.customFooter!);
    } else {
      await _prefs.remove(_keyPrinterFooter);
    }
  }

  Future<void> saveBaseUrl(String url) => _prefs.setString(_keyBaseUrl, url);
  Future<void> saveDarkTheme(bool dark) => _prefs.setBool(_keyDarkTheme, dark);

  Future<void> saveDevicePairing({
    required String deviceId,
    required String deviceCode,
    required String deviceToken,
  }) async {
    await _prefs.setString(_keyDeviceId, deviceId);
    await _prefs.setString(_keyDeviceCode, deviceCode);
    await _prefs.setString(_keyDeviceToken, deviceToken);
  }

  Future<void> saveBearerToken(String? token) async {
    if (token == null) {
      await _prefs.remove(_keyBearerToken);
    } else {
      await _prefs.setString(_keyBearerToken, token);
    }
  }

  Future<void> clearDevicePairing() async {
    await _prefs.remove(_keyDeviceId);
    await _prefs.remove(_keyDeviceCode);
    await _prefs.remove(_keyDeviceToken);
  }
}
