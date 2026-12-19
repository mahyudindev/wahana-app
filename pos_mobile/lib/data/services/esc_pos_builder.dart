import 'dart:convert';
import 'dart:typed_data';
import '../../core/utils/formatters.dart';
import '../../domain/models/printer_config.dart';
import '../../domain/models/transaction_models.dart';

class EscPosBuilder {
  static Uint8List buildReceipt(ReceiptData r, PrinterConfig config) {
    final width = config.charsPerLine;
    final sep = '-' * width;
    final buf = BytesBuilder();

    final copies = config.copies.clamp(1, 3);
    for (var copy = 0; copy < copies; copy++) {
      // ESC @ - Initialize printer
      buf.add([0x1B, 0x40]);

      // Header (Center + Bold + Double height)
      buf.add([0x1B, 0x61, 0x01]);
      buf.add([0x1B, 0x45, 0x01]);
      buf.add([0x1D, 0x21, 0x01]);
      _writeln(buf, _ascii(r.playgroundName.toUpperCase()));
      buf.add([0x1D, 0x21, 0x00]);
      buf.add([0x1B, 0x45, 0x00]);

      final headerNote = config.customHeader?.trim();
      if (headerNote != null && headerNote.isNotEmpty) {
        _writeln(buf, _ascii(headerNote));
      }

      if (copies > 1) {
        _writeln(buf, copy == 0 ? '[ASLI]' : '[SALINAN ${copy + 1}]');
      }

      // Left align body
      buf.add([0x1B, 0x61, 0x00]);
      _writeln(buf, sep);
      _writeln(buf, _twoCol('No. Trx', r.transactionNumber, width));
      _writeln(buf, _twoCol('Waktu', r.transactedAtWib, width));
      _writeln(buf, _twoCol('Tipe', r.type, width));
      _writeln(buf, _twoCol('Member', r.memberName, width));
      _writeln(buf, _twoCol('No. HP', r.maskedPhone, width));
      _writeln(buf, sep);
      _writeln(buf, _ascii(r.description));

      buf.add([0x1B, 0x45, 0x01]);
      _writeln(buf, _twoCol('Total', PosFormatters.idr(r.amount), width));
      buf.add([0x1B, 0x45, 0x00]);
      _writeln(buf, _twoCol('Saldo Awal', PosFormatters.idr(r.balanceBefore), width));

      buf.add([0x1B, 0x45, 0x01]);
      _writeln(buf, _twoCol('Sisa Saldo', PosFormatters.idr(r.balanceAfter), width));
      buf.add([0x1B, 0x45, 0x00]);
      _writeln(buf, _twoCol('Staf', r.staffName, width));
      _writeln(buf, sep);

      final footer = (config.customFooter?.trim().isNotEmpty == true)
          ? config.customFooter!.trim()
          : (r.footer ?? '');
      if (footer.isNotEmpty) {
        buf.add([0x1B, 0x61, 0x01]);
        _writeln(buf, _ascii(footer));
        buf.add([0x1B, 0x61, 0x00]);
      }

      // Feed 4 lines and partial cut (ignored cleanly by printers without cutter)
      buf.add([0x1B, 0x64, 0x04]);
      buf.add([0x1D, 0x56, 0x42, 0x00]);
    }

    return buf.toBytes();
  }

  static void _writeln(BytesBuilder buf, String text) {
    buf.add(utf8.encode('$text\n'));
  }

  static String _twoCol(String left, String right, int width) {
    final l = _ascii(left);
    final r = _ascii(right);
    final space = width - l.length - r.length;
    if (space >= 1) {
      return '$l${' ' * space}$r';
    }
    final maxLeft = (width - r.length - 1).clamp(4, width);
    final truncatedLeft = l.length > maxLeft ? l.substring(0, maxLeft) : l;
    final rem = (width - truncatedLeft.length - r.length).clamp(1, width);
    return '$truncatedLeft${' ' * rem}$r';
  }

  static String _ascii(String input) {
    return input.replaceAll(RegExp(r'[^\x20-\x7E]'), ' ');
  }
}
