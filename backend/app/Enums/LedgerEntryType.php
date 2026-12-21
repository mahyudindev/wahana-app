<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    case Topup = 'TOPUP';
    case EntryCharge = 'ENTRY_CHARGE';
    case Refund = 'REFUND';
    case Reversal = 'REVERSAL';
    case ManualAdjustment = 'MANUAL_ADJUSTMENT';
}
