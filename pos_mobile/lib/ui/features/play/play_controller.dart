import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../../../core/di/providers.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/utils/formatters.dart';
import '../../../domain/models/pos_models.dart';
import '../../../domain/models/printer_config.dart';
import '../../../domain/models/transaction_models.dart';
import '../auth/pos_session_notifier.dart';

class PlayState {
  const PlayState({
    this.isLoadingTickets = false,
    this.isLookingUp = false,
    this.isCharging = false,
    this.ticketList = const [],
    this.selectedTicket,
    this.quantity = 1,
    this.lookup,
    this.pendingIdempotencyKey,
    this.isTimeoutPending = false,
    this.lastReceipt,
    this.errorMessage,
    this.successMessage,
    this.printMessage,
  });

  final bool isLoadingTickets;
  final bool isLookingUp;
  final bool isCharging;
  final List<TicketTypeItem> ticketList;
  final TicketTypeItem? selectedTicket;
  final int quantity;
  final CardLookupResult? lookup;
  final String? pendingIdempotencyKey;
  final bool isTimeoutPending;
  final ReceiptData? lastReceipt;
  final String? errorMessage;
  final String? successMessage;
  final String? printMessage;

  PlayState copyWith({
    bool? isLoadingTickets,
    bool? isLookingUp,
    bool? isCharging,
    List<TicketTypeItem>? ticketList,
    TicketTypeItem? selectedTicket,
    int? quantity,
    CardLookupResult? lookup,
    bool clearLookup = false,
    String? pendingIdempotencyKey,
    bool clearPendingKey = false,
    bool? isTimeoutPending,
    ReceiptData? lastReceipt,
    bool clearReceipt = false,
    String? errorMessage,
    bool clearError = false,
    String? successMessage,
    bool clearSuccess = false,
    String? printMessage,
    bool clearPrintMessage = false,
  }) {
    return PlayState(
      isLoadingTickets: isLoadingTickets ?? this.isLoadingTickets,
      isLookingUp: isLookingUp ?? this.isLookingUp,
      isCharging: isCharging ?? this.isCharging,
      ticketList: ticketList ?? this.ticketList,
      selectedTicket: selectedTicket ?? this.selectedTicket,
      quantity: quantity ?? this.quantity,
      lookup: clearLookup ? null : (lookup ?? this.lookup),
      pendingIdempotencyKey:
          clearPendingKey ? null : (pendingIdempotencyKey ?? this.pendingIdempotencyKey),
      isTimeoutPending: isTimeoutPending ?? this.isTimeoutPending,
      lastReceipt: clearReceipt ? null : (lastReceipt ?? this.lastReceipt),
      errorMessage: clearError ? null : (errorMessage ?? this.errorMessage),
      successMessage: clearSuccess ? null : (successMessage ?? this.successMessage),
      printMessage: clearPrintMessage ? null : (printMessage ?? this.printMessage),
    );
  }
}

class PlayController extends Notifier<PlayState> {
  @override
  PlayState build() => const PlayState();

  Future<void> loadTickets() async {
    state = state.copyWith(isLoadingTickets: true, clearError: true);
    try {
      final items = await ref.read(posRepositoryProvider).fetchTickets();
      state = state.copyWith(
        isLoadingTickets: false,
        ticketList: items,
        selectedTicket: state.selectedTicket ?? (items.isNotEmpty ? items.first : null),
      );
    } on ApiException catch (e) {
      state = state.copyWith(isLoadingTickets: false, errorMessage: e.message);
    }
  }

  void selectTicket(TicketTypeItem item) {
    state = state.copyWith(
      selectedTicket: item,
      quantity: 1,
      clearError: true,
      clearSuccess: true,
      clearPrintMessage: true,
    );
  }

  void setQuantity(int qty) {
    if (qty < 1 || qty > 20) return;
    state = state.copyWith(quantity: qty, clearError: true);
  }

  Future<void> lookupUid(String rawUid) async {
    final normalized = PosFormatters.normalizeUid(rawUid);
    if (normalized.length < 4) return;
    state = state.copyWith(
      isLookingUp: true,
      clearError: true,
      clearSuccess: true,
      clearPrintMessage: true,
      clearPendingKey: true,
      isTimeoutPending: false,
    );
    try {
      final result = await ref.read(posRepositoryProvider).lookupCard(normalized);
      state = state.copyWith(
        isLookingUp: false,
        lookup: result,
        pendingIdempotencyKey: PosFormatters.newIdempotencyKey(),
      );
    } on ApiException catch (e) {
      state = state.copyWith(
        isLookingUp: false,
        clearLookup: true,
        errorMessage: e.message,
      );
    }
  }

  /// Confirm charge using existing pending key (safe for retries) or generate fresh key for next guest tap.
  Future<void> confirmCharge({bool keepCardForNextTap = true}) async {
    final ticket = state.selectedTicket;
    final lookup = state.lookup;
    if (ticket == null || lookup == null || state.isCharging) return;

    final idempotencyKey = state.pendingIdempotencyKey ?? PosFormatters.newIdempotencyKey();
    state = state.copyWith(
      isCharging: true,
      pendingIdempotencyKey: idempotencyKey,
      isTimeoutPending: false,
      clearError: true,
      clearSuccess: true,
      clearPrintMessage: true,
    );

    try {
      final data = await ref.read(posRepositoryProvider).chargeEntry(
            cardUid: lookup.cardUid,
            ticketTypeId: ticket.id,
            quantity: state.quantity,
            idempotencyKey: idempotencyKey,
          );
      await _applyChargeSuccess(data, lookup, keepCardForNextTap);
    } on ApiException catch (e) {
      if (e.isNetworkTimeout) {
        state = state.copyWith(
          isCharging: false,
          isTimeoutPending: true,
          errorMessage: '${e.message} Gunakan "Cek & Ulangi" agar tidak terjadi double-charge.',
        );
      } else {
        state = state.copyWith(isCharging: false, errorMessage: e.message);
      }
    }
  }

  Future<void> retryOrRecoverPending() async {
    final key = state.pendingIdempotencyKey;
    final lookup = state.lookup;
    if (key == null || lookup == null) return;
    await confirmCharge();
  }

  Future<void> _applyChargeSuccess(
    Map<String, dynamic> data,
    CardLookupResult oldLookup,
    bool keepCardForNextTap,
  ) async {
    final session = ref.read(posSessionProvider);
    final receipt = ReceiptData.fromEntryJson(
      data,
      session.settings?.playgroundName ?? 'Playground Arena',
      session.settings?.receiptFooter ?? '',
    );
    final newBalance = (data['balance_after'] as num).toInt();

    final updatedLookup = CardLookupResult(
      cardId: oldLookup.cardId,
      cardUid: oldLookup.cardUid,
      cardStatus: oldLookup.cardStatus,
      memberId: oldLookup.memberId,
      memberCode: oldLookup.memberCode,
      memberName: oldLookup.memberName,
      maskedPhone: oldLookup.maskedPhone,
      memberStatus: oldLookup.memberStatus,
      walletBalance: newBalance,
    );

    state = state.copyWith(
      isCharging: false,
      isTimeoutPending: false,
      lastReceipt: receipt,
      lookup: keepCardForNextTap ? updatedLookup : null,
      clearLookup: !keepCardForNextTap,
      // Generate a brand-new key immediately so tapping again for guest #2 is a fresh transaction!
      pendingIdempotencyKey: keepCardForNextTap ? PosFormatters.newIdempotencyKey() : null,
      clearPendingKey: !keepCardForNextTap,
      successMessage:
          'Berhasil! Saldo terpotong ${PosFormatters.idr(receipt.amount)}. Sisa saldo: ${PosFormatters.idr(newBalance)}.',
    );

    if (session.printerConfig.autoPrint && session.printerConfig.mode != PrinterMode.none) {
      try {
        final printRes = await ref.read(printerServiceProvider).printReceipt(
              receipt,
              session.printerConfig,
            );
        if (!ref.mounted) return;
        state = state.copyWith(printMessage: printRes.message);
      } catch (_) {}
    }
  }

  void clearSelection() {
    state = state.copyWith(
      clearLookup: true,
      clearPendingKey: true,
      isTimeoutPending: false,
      clearError: true,
      clearSuccess: true,
      clearPrintMessage: true,
    );
  }
}

final playControllerProvider = NotifierProvider<PlayController, PlayState>(
  PlayController.new,
);
