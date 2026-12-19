import 'package:dio/dio.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../data/repositories/auth_repository.dart';
import '../../data/repositories/pos_repository.dart';
import '../../data/services/nfc_service.dart';
import '../../data/services/printer_service.dart';
import '../../data/services/session_storage.dart';
import '../network/dio_client.dart';

final sessionStorageProvider = Provider<SessionStorage>((ref) {
  throw UnimplementedError('Must be overridden in main() with SharedPreferences');
});

final nfcServiceProvider = Provider<NfcService>((ref) {
  final service = NfcService();
  ref.onDispose(service.dispose);
  return service;
});

final printerServiceProvider = Provider<PrinterService>((ref) => PrinterService());

final dioProvider = Provider<Dio>((ref) {
  final storage = ref.watch(sessionStorageProvider);
  return DioClientFactory.create(
    () => PosCredentialsSnapshot(
      baseUrl: storage.baseUrl,
      deviceId: storage.deviceId,
      deviceToken: storage.deviceToken,
      bearerToken: storage.bearerToken,
    ),
  );
});

final authRepositoryProvider = Provider<AuthRepository>(
  (ref) => AuthRepository(ref.watch(dioProvider)),
);

final posRepositoryProvider = Provider<PosRepository>(
  (ref) => PosRepository(ref.watch(dioProvider)),
);
