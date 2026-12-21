class StaffPermissions {
  const StaffPermissions({
    required this.manageOperations,
    required this.approveRefund,
    required this.operateCashier,
    required this.chargePlay,
    required this.viewReports,
  });

  final bool manageOperations;
  final bool approveRefund;
  final bool operateCashier;
  final bool chargePlay;
  final bool viewReports;

  factory StaffPermissions.fromJson(Map<String, dynamic> json) {
    return StaffPermissions(
      manageOperations: json['manage_operations'] == true,
      approveRefund: json['approve_refund'] == true,
      operateCashier: json['operate_cashier'] == true,
      chargePlay: json['charge_play'] == true,
      viewReports: json['view_reports'] == true,
    );
  }
}

class StaffUser {
  const StaffUser({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    required this.roleLabel,
    required this.permissions,
  });

  final String id;
  final String name;
  final String email;
  final String role;
  final String roleLabel;
  final StaffPermissions permissions;

  factory StaffUser.fromJson(Map<String, dynamic> json) {
    return StaffUser(
      id: json['id'] as String,
      name: json['name'] as String,
      email: json['email'] as String,
      role: json['role'] as String,
      roleLabel: (json['role_label'] ?? json['role']) as String,
      permissions: StaffPermissions.fromJson(
        (json['permissions'] as Map<String, dynamic>?) ?? const {},
      ),
    );
  }
}

class PlaygroundSettings {
  const PlaygroundSettings({
    required this.playgroundName,
    required this.playgroundPhone,
    required this.receiptFooter,
    required this.cardIssuanceFee,
    required this.cardReplacementFee,
    required this.maxWalletBalance,
    required this.allowManualNoncashTopup,
    this.defaultPrinterMode = 'bluetooth',
    this.receiptPaperWidth = 58,
    this.autoPrintReceipt = true,
    this.receiptCopies = 1,
  });

  final String playgroundName;
  final String? playgroundPhone;
  final String receiptFooter;
  final int cardIssuanceFee;
  final int cardReplacementFee;
  final int maxWalletBalance;
  final bool allowManualNoncashTopup;
  final String defaultPrinterMode;
  final int receiptPaperWidth;
  final bool autoPrintReceipt;
  final int receiptCopies;

  factory PlaygroundSettings.fromJson(Map<String, dynamic> json) {
    return PlaygroundSettings(
      playgroundName: (json['playground_name'] ?? 'Playground Arena') as String,
      playgroundPhone: json['playground_phone'] as String?,
      receiptFooter: (json['receipt_footer'] ?? '') as String,
      cardIssuanceFee: (json['card_issuance_fee'] as num?)?.toInt() ?? 0,
      cardReplacementFee: (json['card_replacement_fee'] as num?)?.toInt() ?? 0,
      maxWalletBalance: (json['max_wallet_balance'] as num?)?.toInt() ?? 1000000,
      allowManualNoncashTopup: json['allow_manual_noncash_topup'] != false,
      defaultPrinterMode: (json['default_printer_mode'] ?? 'bluetooth') as String,
      receiptPaperWidth: (json['receipt_paper_width'] as num?)?.toInt() ?? 58,
      autoPrintReceipt: json['auto_print_receipt'] != false,
      receiptCopies: (json['receipt_copies'] as num?)?.toInt() ?? 1,
    );
  }
}

class ShiftSummary {
  const ShiftSummary({
    required this.id,
    required this.shiftNumber,
    required this.status,
    required this.openingCash,
    required this.cashTopupTotal,
    required this.noncashTopupTotal,
    required this.cardFeeCashTotal,
    required this.cardFeeNoncashTotal,
    this.expectedCash,
    this.actualCash,
    this.cashVariance,
    this.openedAt,
  });

  final String id;
  final String shiftNumber;
  final String status;
  final int openingCash;
  final int cashTopupTotal;
  final int noncashTopupTotal;
  final int cardFeeCashTotal;
  final int cardFeeNoncashTotal;
  final int? expectedCash;
  final int? actualCash;
  final int? cashVariance;
  final String? openedAt;

  int get computedExpectedCash =>
      expectedCash ?? (openingCash + cashTopupTotal + cardFeeCashTotal);

  factory ShiftSummary.fromJson(Map<String, dynamic> json) {
    return ShiftSummary(
      id: json['id'] as String,
      shiftNumber: json['shift_number'] as String,
      status: json['status'] as String,
      openingCash: (json['opening_cash'] as num?)?.toInt() ?? 0,
      cashTopupTotal: (json['cash_topup_total'] as num?)?.toInt() ?? 0,
      noncashTopupTotal: (json['noncash_topup_total'] as num?)?.toInt() ?? 0,
      cardFeeCashTotal: (json['card_fee_cash_total'] as num?)?.toInt() ?? 0,
      cardFeeNoncashTotal: (json['card_fee_noncash_total'] as num?)?.toInt() ?? 0,
      expectedCash: (json['expected_cash'] as num?)?.toInt(),
      actualCash: (json['actual_cash'] as num?)?.toInt(),
      cashVariance: (json['cash_variance'] as num?)?.toInt(),
      openedAt: json['opened_at'] as String?,
    );
  }
}

class TicketTypeItem {
  const TicketTypeItem({
    required this.id,
    required this.code,
    required this.name,
    required this.price,
    required this.effectivePrice,
    required this.status,
    this.guestsPerUnit = 1,
    this.durationMinutes,
  });

  final String id;
  final String code;
  final String name;
  final int price;
  final int effectivePrice;
  final String status;
  final int guestsPerUnit;
  final int? durationMinutes;

  factory TicketTypeItem.fromJson(Map<String, dynamic> json) {
    return TicketTypeItem(
      id: json['id'] as String,
      code: json['code'] as String,
      name: json['name'] as String,
      price: (json['price'] as num).toInt(),
      effectivePrice: (json['effective_price'] ?? json['price'] as num).toInt(),
      status: json['status'] as String,
      guestsPerUnit: (json['guests_per_unit'] as num?)?.toInt() ?? 1,
      durationMinutes: (json['duration_minutes'] as num?)?.toInt(),
    );
  }
}
