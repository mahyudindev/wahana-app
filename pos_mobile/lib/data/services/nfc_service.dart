import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import '../../core/utils/formatters.dart';

class NfcHardwareStatus {
  const NfcHardwareStatus({required this.available, required this.enabled});

  final bool available;
  final bool enabled;
}

class NfcService {
  NfcService() {
    _channel.setMethodCallHandler(_handlePlatformCall);
  }

  static const _channel = MethodChannel('id.playground.pos/nfc');
  final _uidController = StreamController<String>.broadcast();
  DateTime? _lastScanAt;
  String? _lastScanUid;

  Stream<String> get uidStream => _uidController.stream;

  Future<NfcHardwareStatus> getStatus() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) {
      return const NfcHardwareStatus(available: false, enabled: false);
    }
    try {
      final res = await _channel.invokeMapMethod<String, dynamic>('getStatus');
      return NfcHardwareStatus(
        available: res?['available'] == true,
        enabled: res?['enabled'] == true,
      );
    } catch (_) {
      return const NfcHardwareStatus(available: false, enabled: false);
    }
  }

  Future<void> startReader() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return;
    try {
      await _channel.invokeMethod('startReader');
    } catch (_) {}
  }

  Future<void> stopReader() async {
    if (kIsWeb || defaultTargetPlatform != TargetPlatform.android) return;
    try {
      await _channel.invokeMethod('stopReader');
    } catch (_) {}
  }

  /// Simulate or manually inject a tag UID (for Desktop POS / test verification).
  void emitTag(String rawUid) {
    final normalized = PosFormatters.normalizeUid(rawUid);
    if (normalized.length < 4) return;

    final now = DateTime.now();
    // 800ms RF bounce guard prevents duplicate hardware reads on a single touch,
    // while allowing rapid consecutive intentional taps for 2+ guests.
    if (_lastScanUid == normalized &&
        _lastScanAt != null &&
        now.difference(_lastScanAt!).inMilliseconds < 800) {
      return;
    }

    _lastScanUid = normalized;
    _lastScanAt = now;
    _uidController.add(normalized);
  }

  Future<dynamic> _handlePlatformCall(MethodCall call) async {
    if (call.method == 'onTagDiscovered') {
      final args = call.arguments;
      if (args is Map && args['uid'] is String) {
        emitTag(args['uid'] as String);
      }
    }
    return null;
  }

  void dispose() {
    _uidController.close();
  }
}
