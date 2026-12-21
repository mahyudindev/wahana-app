import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:playground_pos/app.dart';
import 'package:playground_pos/core/di/providers.dart';
import 'package:playground_pos/data/repositories/auth_repository.dart';
import 'package:playground_pos/data/repositories/pos_repository.dart';
import 'package:playground_pos/data/services/session_storage.dart';
import 'package:playground_pos/domain/models/pos_models.dart';
import 'package:playground_pos/domain/models/transaction_models.dart';

class _FakeAuthRepository extends AuthRepository {
  _FakeAuthRepository() : super(Dio());

  @override
  Future<LoginResponse> me() async {
    return LoginResponse(
      token: 'fake-token',
      user: const StaffUser(
        id: 'u1',
        name: 'Operator Uji',
        email: 'operator@playground.id',
        role: 'operator',
        roleLabel: 'Operator Wahana',
        permissions: StaffPermissions(
          manageOperations: false,
          approveRefund: false,
          operateCashier: false,
          chargePlay: true,
          viewReports: false,
        ),
      ),
      settings: const PlaygroundSettings(
        playgroundName: 'Playground Arena',
        playgroundPhone: '021555',
        receiptFooter: 'Terima kasih',
        cardIssuanceFee: 0,
        cardReplacementFee: 15000,
        maxWalletBalance: 1000000,
        allowManualNoncashTopup: true,
      ),
    );
  }
}

class _FakePosRepository extends PosRepository {
  _FakePosRepository() : super(Dio());

  int balance = 100000;
  final List<String> seenKeys = [];

  @override
  Future<List<TicketTypeItem>> fetchTickets() async => const [
        TicketTypeItem(
          id: 't1',
          code: 'TKT-ANAK',
          name: 'Tiket Anak All-In',
          price: 35000,
          effectivePrice: 35000,
          status: 'active',
          guestsPerUnit: 1,
        ),
      ];

  @override
  Future<CardLookupResult> lookupCard(String uid) async => CardLookupResult(
        cardId: 'c1',
        cardUid: uid,
        cardStatus: 'active',
        memberId: 'm1',
        memberCode: 'MBR-001',
        memberName: 'Raka Pratama',
        maskedPhone: '0812***890',
        memberStatus: 'active',
        walletBalance: balance,
      );

  @override
  Future<Map<String, dynamic>> chargeEntry({
    required String cardUid,
    required String ticketTypeId,
    required int quantity,
    required String idempotencyKey,
  }) async {
    seenKeys.add(idempotencyKey);
    final before = balance;
    final cost = 35000 * quantity;
    balance -= cost;
    return {
      'transaction': {
        'id': 'tx-${seenKeys.length}',
        'transaction_number': 'TRX-20261218-000${seenKeys.length}',
        'total_amount': cost,
        'transacted_at': '2026-12-18T00:00:00Z',
        'transacted_at_wib': '18/12/2026 07:00:00 WIB',
      },
      'item': {'name': 'Tiket Anak All-In', 'quantity': quantity, 'guest_count': quantity},
      'member': {'full_name': 'Raka Pratama', 'masked_phone': '0812***890'},
      'balance_before': before,
      'balance_after': balance,
      'operator_name': 'Operator Uji',
    };
  }
}

void main() {
  testWidgets('Adaptive layout switches NavigationBar (mobile) vs NavigationRail (desktop) and handles 2-tap play', (tester) async {
    SharedPreferences.setMockInitialValues({
      'pos_bearer_token': 'fake-token',
      'pos_device_id': 'd1',
      'pos_device_code': 'POS-01',
      'pos_device_token': 'dt1',
    });
    final prefs = await SharedPreferences.getInstance();
    final fakePos = _FakePosRepository();

    Widget buildApp() => ProviderScope(
          overrides: [
            sessionStorageProvider.overrideWithValue(SessionStorage(prefs)),
            authRepositoryProvider.overrideWithValue(_FakeAuthRepository()),
            posRepositoryProvider.overrideWithValue(fakePos),
          ],
          child: const PlaygroundPosApp(),
        );

    // 1. Mobile layout (390x844) shows NavigationBar
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1.0;
    await tester.pumpWidget(buildApp());
    await tester.pumpAndSettle();

    expect(find.byType(NavigationBar), findsOneWidget);
    expect(find.byType(NavigationRail), findsNothing);
    expect(find.text('Tiket Anak All-In'), findsOneWidget);

    // 2. Desktop layout (1280x800) shows NavigationRail and executes consecutive 2-guest taps
    tester.view.physicalSize = const Size(1280, 800);
    await tester.pumpWidget(buildApp());
    await tester.pumpAndSettle();

    expect(find.byType(NavigationRail), findsOneWidget);
    expect(find.byType(NavigationBar), findsNothing);

    await tester.enterText(find.byType(TextField).first, '04A1B2C3');
    await tester.tap(find.text('Cek UID'));
    await tester.pumpAndSettle();

    expect(find.text('Raka Pratama'), findsOneWidget);

    // Tap 1 (guest 1) -> balance drops to 65.000
    await tester.tap(find.textContaining('Potong Saldo'));
    await tester.pumpAndSettle();
    expect(fakePos.balance, 65000);

    // Tap 2 (guest 2) -> uses a distinct idempotency key and drops balance to 30.000
    await tester.tap(find.textContaining('Potong Saldo'));
    await tester.pumpAndSettle();
    expect(fakePos.balance, 30000);
    expect(fakePos.seenKeys.toSet().length, 2);

    // 3. Navigate across Top-Up, Member, Shift, Pengaturan tabs on both desktop & mobile without overflow
    for (final size in [const Size(1280, 800), const Size(390, 844)]) {
      tester.view.physicalSize = size;
      await tester.pumpAndSettle();
      for (final tab in ['Top-Up', 'Member', 'Shift', 'Pengaturan', 'Tiket Masuk']) {
        await tester.tap(find.text(tab).last);
        await tester.pumpAndSettle();
      }
    }

    // 4. Verify Bluetooth & Printer Thermal Settings UI on desktop (1280x800)
    tester.view.physicalSize = const Size(1280, 800);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Pengaturan').last);
    await tester.pumpAndSettle();
    expect(find.text('Pengaturan Printer Thermal & Struk'), findsOneWidget);
    expect(find.text('Muat Printer Ter-pair'), findsOneWidget);
    expect(find.text('Simpan Pengaturan Printer'), findsOneWidget);

    expect(tester.takeException(), isNull);

    tester.view.resetPhysicalSize();
    tester.view.resetDevicePixelRatio();
  });
}
