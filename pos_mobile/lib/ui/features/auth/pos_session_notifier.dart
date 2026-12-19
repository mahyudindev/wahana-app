import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/di/providers.dart';
import '../../../core/network/api_exception.dart';
import '../../../domain/models/pos_models.dart';
import '../../../domain/models/printer_config.dart';

class PosSessionState {
  const PosSessionState({
    this.isInitialized = false,
    this.isLoading = false,
    this.isDarkTheme = false,
    this.baseUrl = 'http://127.0.0.1:8010',
    this.deviceId,
    this.deviceCode,
    this.isDevicePaired = false,
    this.user,
    this.settings,
    this.activeShift,
    this.printerConfig = const PrinterConfig(),
    this.errorMessage,
  });

  final bool isInitialized;
  final bool isLoading;
  final bool isDarkTheme;
  final String baseUrl;
  final String? deviceId;
  final String? deviceCode;
  final bool isDevicePaired;
  final StaffUser? user;
  final PlaygroundSettings? settings;
  final ShiftSummary? activeShift;
  final PrinterConfig printerConfig;
  final String? errorMessage;

  bool get isAuthenticated => user != null;

  PosSessionState copyWith({
    bool? isInitialized,
    bool? isLoading,
    bool? isDarkTheme,
    String? baseUrl,
    String? deviceId,
    String? deviceCode,
    bool? isDevicePaired,
    StaffUser? user,
    bool clearUser = false,
    PlaygroundSettings? settings,
    ShiftSummary? activeShift,
    bool clearShift = false,
    PrinterConfig? printerConfig,
    String? errorMessage,
    bool clearError = false,
  }) {
    return PosSessionState(
      isInitialized: isInitialized ?? this.isInitialized,
      isLoading: isLoading ?? this.isLoading,
      isDarkTheme: isDarkTheme ?? this.isDarkTheme,
      baseUrl: baseUrl ?? this.baseUrl,
      deviceId: deviceId ?? this.deviceId,
      deviceCode: deviceCode ?? this.deviceCode,
      isDevicePaired: isDevicePaired ?? this.isDevicePaired,
      user: clearUser ? null : (user ?? this.user),
      settings: settings ?? this.settings,
      activeShift: clearShift ? null : (activeShift ?? this.activeShift),
      printerConfig: printerConfig ?? this.printerConfig,
      errorMessage: clearError ? null : (errorMessage ?? this.errorMessage),
    );
  }
}

class PosSessionNotifier extends Notifier<PosSessionState> {
  @override
  PosSessionState build() {
    final storage = ref.read(sessionStorageProvider);
    final paired = storage.deviceId != null && storage.deviceToken != null;
    return PosSessionState(
      baseUrl: storage.baseUrl,
      deviceId: storage.deviceId,
      deviceCode: storage.deviceCode,
      isDevicePaired: paired,
      isDarkTheme: storage.isDarkTheme,
      printerConfig: storage.loadPrinterConfig(),
    );
  }

  Future<void> restoreSession() async {
    final storage = ref.read(sessionStorageProvider);
    final token = storage.bearerToken;
    if (token == null || token.isEmpty) {
      state = state.copyWith(isInitialized: true);
      return;
    }
    try {
      final me = await ref.read(authRepositoryProvider).me();
      final printerConfig = await _syncPrinterDefaultsIfUnset(me.settings, storage);
      state = state.copyWith(
        isInitialized: true,
        user: me.user,
        settings: me.settings,
        activeShift: me.activeShift,
        clearShift: me.activeShift == null,
        printerConfig: printerConfig,
      );
    } catch (_) {
      await storage.saveBearerToken(null);
      state = state.copyWith(isInitialized: true, clearUser: true, clearShift: true);
    }
  }

  Future<void> updateBaseUrl(String url) async {
    await ref.read(sessionStorageProvider).saveBaseUrl(url.trim());
    state = state.copyWith(baseUrl: url.trim());
  }

  Future<void> toggleTheme() async {
    final next = !state.isDarkTheme;
    await ref.read(sessionStorageProvider).saveDarkTheme(next);
    state = state.copyWith(isDarkTheme: next);
  }

  Future<bool> pairDevice({required String deviceCode, required String pairingCode}) async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final res = await ref.read(authRepositoryProvider).pairDevice(
            deviceCode: deviceCode,
            pairingCode: pairingCode,
          );
      await ref.read(sessionStorageProvider).saveDevicePairing(
            deviceId: res.deviceId,
            deviceCode: res.deviceCode,
            deviceToken: res.deviceToken,
          );
      state = state.copyWith(
        isLoading: false,
        deviceId: res.deviceId,
        deviceCode: res.deviceCode,
        isDevicePaired: true,
      );
      return true;
    } on ApiException catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.message);
      return false;
    }
  }

  Future<bool> login({required String email, required String password}) async {
    state = state.copyWith(isLoading: true, clearError: true);
    try {
      final res = await ref.read(authRepositoryProvider).login(
            email: email,
            password: password,
          );
      final storage = ref.read(sessionStorageProvider);
      await storage.saveBearerToken(res.token);
      final printerConfig = await _syncPrinterDefaultsIfUnset(res.settings, storage);
      state = state.copyWith(
        isLoading: false,
        isInitialized: true,
        user: res.user,
        settings: res.settings,
        activeShift: res.activeShift,
        clearShift: res.activeShift == null,
        printerConfig: printerConfig,
      );
      return true;
    } on ApiException catch (e) {
      state = state.copyWith(isLoading: false, errorMessage: e.message);
      return false;
    }
  }

  Future<PrinterConfig> _syncPrinterDefaultsIfUnset(
    PlaygroundSettings? settings,
    dynamic storage,
  ) async {
    final current = storage.loadPrinterConfig() as PrinterConfig;
    if (settings == null || (storage.isPrinterConfiguredLocally as bool)) {
      return current;
    }
    final synced = current.copyWith(
      mode: PrinterMode.fromValue(settings.defaultPrinterMode),
      paperWidthMm: settings.receiptPaperWidth,
      autoPrint: settings.autoPrintReceipt,
      copies: settings.receiptCopies,
    );
    await storage.savePrinterConfig(synced, markConfigured: false);
    return synced;
  }

  Future<void> updatePrinterConfig(PrinterConfig config) async {
    await ref.read(sessionStorageProvider).savePrinterConfig(config, markConfigured: true);
    state = state.copyWith(printerConfig: config);
  }

  Future<void> refreshShift() async {
    try {
      final shift = await ref.read(posRepositoryProvider).getCurrentShift();
      state = state.copyWith(activeShift: shift, clearShift: shift == null);
    } catch (_) {}
  }

  void setActiveShift(ShiftSummary? shift) {
    state = state.copyWith(activeShift: shift, clearShift: shift == null);
  }

  Future<void> logout() async {
    await ref.read(authRepositoryProvider).logout();
    await ref.read(sessionStorageProvider).saveBearerToken(null);
    state = state.copyWith(clearUser: true, clearShift: true, clearError: true);
  }
}

final posSessionProvider = NotifierProvider<PosSessionNotifier, PosSessionState>(
  PosSessionNotifier.new,
);
