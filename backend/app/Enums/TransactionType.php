<?php

namespace App\Enums;

enum TransactionType: string
{
    case Topup = 'TOPUP';
    case EntryCharge = 'ENTRY_CHARGE';
    case CardIssuance = 'CARD_ISSUANCE';
    case CardReplacement = 'CARD_REPLACEMENT';
    case Refund = 'REFUND';
    case Reversal = 'REVERSAL';
    case ManualAdjustment = 'MANUAL_ADJUSTMENT';
}
