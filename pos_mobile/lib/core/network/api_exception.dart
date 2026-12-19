import 'package:dio/dio.dart';

class ApiException implements Exception {
  ApiException({
    required this.code,
    required this.message,
    this.statusCode,
    this.details = const {},
    this.isNetworkTimeout = false,
  });

  final String code;
  final String message;
  final int? statusCode;
  final Map<String, dynamic> details;
  final bool isNetworkTimeout;

  factory ApiException.fromDio(DioException err) {
    final isTimeout = err.type == DioExceptionType.connectionTimeout ||
        err.type == DioExceptionType.receiveTimeout ||
        err.type == DioExceptionType.sendTimeout ||
        err.type == DioExceptionType.connectionError;

    final data = err.response?.data;
    if (data is Map<String, dynamic> && data['error'] is Map<String, dynamic>) {
      final e = data['error'] as Map<String, dynamic>;
      return ApiException(
        code: (e['code'] ?? 'API_ERROR').toString(),
        message: (e['message'] ?? 'Permintaan gagal diproses.').toString(),
        statusCode: err.response?.statusCode,
        details: (e['details'] is Map<String, dynamic>)
            ? e['details'] as Map<String, dynamic>
            : const {},
      );
    }

    if (isTimeout) {
      return ApiException(
        code: 'NETWORK_TIMEOUT',
        message: 'Koneksi ke server terganggu atau timeout. Periksa jaringan sebelum mengulang.',
        statusCode: err.response?.statusCode,
        isNetworkTimeout: true,
      );
    }

    return ApiException(
      code: 'HTTP_${err.response?.statusCode ?? 0}',
      message: err.message ?? 'Terjadi kesalahan komunikasi server.',
      statusCode: err.response?.statusCode,
    );
  }

  @override
  String toString() => '[$code] $message';
}
