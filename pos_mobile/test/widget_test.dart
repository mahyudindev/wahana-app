import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:playground_pos/app.dart';
import 'package:playground_pos/core/di/providers.dart';
import 'package:playground_pos/core/utils/formatters.dart';
import 'package:playground_pos/data/services/nfc_service.dart';
import 'package:playground_pos/data/services/session_storage.dart';

void main() {
  test('PosFormatters normalizes UID, formats IDR, and converts UTC to WIB', () {
    expect(PosFormatters.normalizeUid('04:a1:b2:c3'), '04A1B2C3');
    expect(PosFormatters.idr(100000), contains('100.000'));
    expect(PosFormatters.formatUtcToWib('2026-12-18T00:00:00Z'), '18/12/2026 07:00:00');
    expect(PosFormatters.newIdempotencyKey().length, 36);
  });

  test('NfcService ignores immediate RF bounce within 800ms', () async {
    final nfc = NfcService();
    final captured = <String>[];
    final sub = nfc.uidStream.listen(captured.add);

    nfc.emitTag('04:a1:b2:c3');
    nfc.emitTag('04a1b2c3');
    await Future<void>.delayed(const Duration(milliseconds: 50));
    expect(captured, ['04A1B2C3']);

    nfc.emitTag('04D4E5F6');
    await Future<void>.delayed(const Duration(milliseconds: 50));
    expect(captured, ['04A1B2C3', '04D4E5F6']);

    await sub.cancel();
    nfc.dispose();
  });

  testWidgets('Login screen renders without overflow on mobile and desktop viewports', (tester) async {
    SharedPreferences.setMockInitialValues({});
    final prefs = await SharedPreferences.getInstance();

    for (final size in [const Size(390, 844), const Size(1280, 800)]) {
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1.0;

      await tester.pumpWidget(
        ProviderScope(
          overrides: [
            sessionStorageProvider.overrideWithValue(SessionStorage(prefs)),
          ],
          child: const PlaygroundPosApp(),
        ),
      );
      await tester.pumpAndSettle();

      expect(find.text('Playground POS Terminal'), findsOneWidget);
      expect(find.text('Masuk POS'), findsOneWidget);
      expect(tester.takeException(), isNull);
    }

    tester.view.resetPhysicalSize();
    tester.view.resetDevicePixelRatio();
  });
}
