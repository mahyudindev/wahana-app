import 'package:dio/dio.dart';
import '../../core/network/api_exception.dart';
import '../../domain/models/pos_models.dart';

class PairDeviceResponse {
  const PairDeviceResponse({
    required this.deviceId,
    required this.deviceCode,
    required this.deviceName,
    required this.deviceToken,
  });

  final String deviceId;
  final String deviceCode;
  final String deviceName;
  final String deviceToken;
}

class LoginResponse {
  const LoginResponse({
    required this.token,
    required this.user,
    required this.settings,
    this.activeShift,
  });

  final String token;
  final StaffUser user;
  final PlaygroundSettings settings;
  final ShiftSummary? activeShift;
}

class AuthRepository {
  AuthRepository(this._dio);

  final Dio _dio;

  Future<Map<String, dynamic>> health() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/health');
      return res.data ?? const {};
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<PairDeviceResponse> pairDevice({
    required String deviceCode,
    required String pairingCode,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/devices/pair',
        data: {
          'device_code': deviceCode.trim().toUpperCase(),
          'pairing_code': pairingCode.trim().toUpperCase(),
          'app_version': '1.0.0',
        },
      );
      final data = res.data!['data'] as Map<String, dynamic>;
      return PairDeviceResponse(
        deviceId: data['device_id'] as String,
        deviceCode: data['device_code'] as String,
        deviceName: data['device_name'] as String,
        deviceToken: data['device_token'] as String,
      );
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<LoginResponse> login({
    required String email,
    required String password,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/auth/login',
        data: {'email': email.trim(), 'password': password},
      );
      final data = res.data!['data'] as Map<String, dynamic>;
      return LoginResponse(
        token: data['token'] as String,
        user: StaffUser.fromJson(data['user'] as Map<String, dynamic>),
        settings: PlaygroundSettings.fromJson(
          (data['settings'] as Map<String, dynamic>?) ?? const {},
        ),
        activeShift: data['active_shift'] != null
            ? ShiftSummary.fromJson(data['active_shift'] as Map<String, dynamic>)
            : null,
      );
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<LoginResponse> me() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/auth/me');
      final data = res.data!['data'] as Map<String, dynamic>;
      return LoginResponse(
        token: '',
        user: StaffUser.fromJson(data['user'] as Map<String, dynamic>),
        settings: PlaygroundSettings.fromJson(
          (data['settings'] as Map<String, dynamic>?) ?? const {},
        ),
        activeShift: data['active_shift'] != null
            ? ShiftSummary.fromJson(data['active_shift'] as Map<String, dynamic>)
            : null,
      );
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<void> logout() async {
    try {
      await _dio.post('/auth/logout');
    } on DioException {
      // Clear local session regardless of network failure
    }
  }
}
