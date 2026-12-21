class CardLookupResult {
  const CardLookupResult({
    required this.cardId,
    required this.cardUid,
    required this.cardStatus,
    required this.memberId,
    required this.memberCode,
    required this.memberName,
    required this.maskedPhone,
    required this.memberStatus,
    required this.walletBalance,
  });

  final String cardId;
  final String cardUid;
  final String cardStatus;
  final String memberId;
  final String memberCode;
  final String memberName;
  final String maskedPhone;
  final String memberStatus;
  final int walletBalance;

  factory CardLookupResult.fromJson(Map<String, dynamic> json) {
    final card = json['card'] as Map<String, dynamic>;
    final member = json['member'] as Map<String, dynamic>;
    final wallet = json['wallet'] as Map<String, dynamic>;
    return CardLookupResult(
      cardId: card['id'] as String,
      cardUid: card['uid'] as String,
      cardStatus: card['status'] as String,
      memberId: member['id'] as String,
      memberCode: member['member_code'] as String,
      memberName: member['full_name'] as String,
      maskedPhone: (member['masked_phone'] ?? '-') as String,
      memberStatus: member['status'] as String,
      walletBalance: (wallet['balance'] as num).toInt(),
    );
  }
}

class ReceiptData {
  const ReceiptData({
    required this.playgroundName,
    required this.transactionNumber,
    required this.type,
    required this.transactedAtWib,
    required this.memberName,
    required this.maskedPhone,
    required this.description,
    required this.amount,
    required this.balanceBefore,
    required this.balanceAfter,
    required this.staffName,
    this.footer,
  });

  final String playgroundName;
  final String transactionNumber;
  final String type;
  final String transactedAtWib;
  final String memberName;
  final String maskedPhone;
  final String description;
  final int amount;
  final int balanceBefore;
  final int balanceAfter;
  final String staffName;
  final String? footer;

  factory ReceiptData.fromEntryJson(
    Map<String, dynamic> json,
    String playgroundName,
    String footer,
  ) {
    final tx = json['transaction'] as Map<String, dynamic>;
    final item = json['item'] as Map<String, dynamic>;
    final member = json['member'] as Map<String, dynamic>;
    final guests = item['guest_count'] ?? item['quantity'];
    return ReceiptData(
      playgroundName: playgroundName,
      transactionNumber: tx['transaction_number'] as String,
      type: 'TIKET MASUK',
      transactedAtWib: (tx['transacted_at_wib'] ?? tx['transacted_at']) as String,
      memberName: member['full_name'] as String,
      maskedPhone: (member['masked_phone'] ?? '-') as String,
      description: '${item['name']} x${item['quantity']} ($guests org)',
      amount: (tx['total_amount'] as num).toInt(),
      balanceBefore: (json['balance_before'] as num).toInt(),
      balanceAfter: (json['balance_after'] as num).toInt(),
      staffName: (json['operator_name'] ?? '-') as String,
      footer: footer,
    );
  }

  factory ReceiptData.fromTopupJson(
    Map<String, dynamic> json,
    String playgroundName,
    String footer,
  ) {
    final tx = json['transaction'] as Map<String, dynamic>;
    final member = json['member'] as Map<String, dynamic>;
    return ReceiptData(
      playgroundName: playgroundName,
      transactionNumber: tx['transaction_number'] as String,
      type: 'TOP-UP SALDO (${(tx['payment_method'] as String).toUpperCase()})',
      transactedAtWib: (tx['transacted_at_wib'] ?? tx['transacted_at']) as String,
      memberName: member['full_name'] as String,
      maskedPhone: (member['masked_phone'] ?? '-') as String,
      description: 'Pengisian Saldo Wallet',
      amount: (tx['total_amount'] as num).toInt(),
      balanceBefore: (json['balance_before'] as num).toInt(),
      balanceAfter: (json['balance_after'] as num).toInt(),
      staffName: (json['cashier_name'] ?? '-') as String,
      footer: footer,
    );
  }
}
