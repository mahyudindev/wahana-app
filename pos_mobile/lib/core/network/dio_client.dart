import 'package:dio/dio.dart';

class PosCredentialsSnapshot {
  const PosCredentialsSnapshot({
    required this.baseUrl,
    this.deviceId,
    this.deviceToken,
    this.bearerToken,
    this.appVersion = '1.0.0',
  });

  final String baseUrl;
  final String? deviceId;
  final String? deviceToken;
  final String? bearerToken;
  final String appVersion;
}

class DioClientFactory {
  static Dio create(PosCredentialsSnapshot Function() getCreds) {
    final dio = Dio(
      BaseOptions(
        connectTimeout: const Duration(seconds: 10),
        receiveTimeout: const Duration(seconds: 15),
        sendTimeout: const Duration(seconds: 10),
        headers: const {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
      ),
    );

    dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          final creds = getCreds();
          final cleanBase = creds.baseUrl.endsWith('/')
              ? creds.baseUrl.substring(0, creds.baseUrl.length - 1)
              : creds.baseUrl;
          options.baseUrl = '$cleanBase/api/v1';
          options.headers['X-App-Version'] = creds.appVersion;

          if (creds.deviceId != null && creds.deviceId!.isNotEmpty) {
            options.headers['X-Device-Id'] = creds.deviceId;
          }
          if (creds.deviceToken != null && creds.deviceToken!.isNotEmpty) {
            options.headers['X-Device-Token'] = creds.deviceToken;
          }
          if (creds.bearerToken != null && creds.bearerToken!.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer ${creds.bearerToken}';
          }

          handler.next(options);
        },
      ),
    );

    return dio;
  }
}
