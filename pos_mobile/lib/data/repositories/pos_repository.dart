import 'package:dio/dio.dart';
import '../../core/network/api_exception.dart';
import '../../domain/models/pos_models.dart';
import '../../domain/models/transaction_models.dart';

class PosRepository {
  PosRepository(this._dio);

  final Dio _dio;

  Future<List<WahanaItem>> fetchWahana() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/wahana?active_only=1');
      final list = (res.data?['data'] as List<dynamic>?) ?? const [];
      return list
          .map((e) => WahanaItem.fromJson(e as Map<String, dynamic>))
          .toList();
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<CardLookupResult> lookupCard(String uid) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/cards/lookup',
        data: {'uid': uid},
      );
      return CardLookupResult.fromJson(res.data!['data'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<Map<String, dynamic>> chargePlay({
    required String cardUid,
    required String wahanaId,
    required int quantity,
    required String idempotencyKey,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/transactions/play',
        data: {
          'card_uid': cardUid,
          'wahana_id': wahanaId,
          'quantity': quantity,
        },
        options: Options(headers: {'Idempotency-Key': idempotencyKey}),
      );
      return res.data!['data'] as Map<String, dynamic>;
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<Map<String, dynamic>?> findTransactionByIdempotency(String key) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/transactions/by-idempotency/$key');
      return res.data?['data'] as Map<String, dynamic>?;
    } on DioException catch (e) {
      if (e.response?.statusCode == 404) return null;
      throw ApiException.fromDio(e);
    }
  }

  Future<Map<String, dynamic>> topup({
    required String? cardUid,
    required String? memberId,
    required int amount,
    required String paymentMethod,
    required String idempotencyKey,
    String? notes,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/wallet/topups',
        data: {
          if (cardUid != null && cardUid.isNotEmpty) 'card_uid': cardUid,
          if (memberId != null && memberId.isNotEmpty) 'member_id': memberId,
          'amount': amount,
          'payment_method': paymentMethod,
          if (notes != null && notes.isNotEmpty) 'notes': notes,
        },
        options: Options(headers: {'Idempotency-Key': idempotencyKey}),
      );
      return res.data!['data'] as Map<String, dynamic>;
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<Map<String, dynamic>> registerMember({
    required String fullName,
    required String phoneNumber,
    required String cardUid,
    required String paymentMethod,
    required String idempotencyKey,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/members',
        data: {
          'full_name': fullName.trim(),
          'phone_number': phoneNumber.trim(),
          'card_uid': cardUid.trim(),
          'payment_method': paymentMethod,
        },
        options: Options(headers: {'Idempotency-Key': idempotencyKey}),
      );
      return res.data!['data'] as Map<String, dynamic>;
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<List<Map<String, dynamic>>> searchMembers(String query) async {
    try {
      final res = await _dio.get<Map<String, dynamic>>(
        '/members',
        queryParameters: {if (query.isNotEmpty) 'search': query},
      );
      final list = (res.data?['data'] as List<dynamic>?) ?? const [];
      return list.cast<Map<String, dynamic>>();
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<Map<String, dynamic>> replaceLostCard({
    required String oldCardId,
    required String newUid,
    required String reason,
    required String paymentMethod,
    required String idempotencyKey,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/cards/$oldCardId/replace',
        data: {
          'new_uid': newUid,
          'reason': reason,
          'payment_method': paymentMethod,
        },
        options: Options(headers: {'Idempotency-Key': idempotencyKey}),
      );
      return res.data!['data'] as Map<String, dynamic>;
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<ShiftSummary?> getCurrentShift() async {
    try {
      final res = await _dio.get<Map<String, dynamic>>('/shifts/current');
      final raw = res.data?['data'];
      if (raw == null) return null;
      return ShiftSummary.fromJson(raw as Map<String, dynamic>);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<ShiftSummary> openShift({required int openingCash, String? notes}) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/shifts/open',
        data: {
          'opening_cash': openingCash,
          if (notes != null && notes.isNotEmpty) 'notes': notes,
        },
      );
      return ShiftSummary.fromJson(res.data!['data'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<ShiftSummary> closeShift({
    required String shiftId,
    required int actualCash,
    String? notes,
  }) async {
    try {
      final res = await _dio.post<Map<String, dynamic>>(
        '/shifts/close',
        data: {
          'shift_id': shiftId,
          'actual_cash': actualCash,
          if (notes != null && notes.isNotEmpty) 'notes': notes,
        },
      );
      return ShiftSummary.fromJson(res.data!['data'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }
}
