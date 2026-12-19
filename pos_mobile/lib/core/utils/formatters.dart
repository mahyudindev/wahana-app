import 'package:intl/intl.dart';
import 'package:uuid/uuid.dart';

class PosFormatters {
  static final _idrFormat = NumberFormat.currency(
    locale: 'id_ID',
    symbol: 'Rp ',
    decimalDigits: 0,
  );

  static const _uuid = Uuid();

  static String idr(num? amount) => _idrFormat.format(amount ?? 0);

  static String normalizeUid(String raw) {
    return raw.replaceAll(RegExp(r'[^a-fA-F0-9]'), '').toUpperCase();
  }

  static String newIdempotencyKey() => _uuid.v7();

  static String formatUtcToWib(String? isoUtc) {
    if (isoUtc == null || isoUtc.isEmpty) return '-';
    final dt = DateTime.tryParse(isoUtc);
    if (dt == null) return isoUtc;
    final wib = dt.toUtc().add(const Duration(hours: 7));
    return DateFormat('dd/MM/yyyy HH:mm:ss').format(wib);
  }
}
