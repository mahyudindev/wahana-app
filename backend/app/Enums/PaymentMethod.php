<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Wallet = 'wallet';
    case Cash = 'cash';
    case NonCash = 'noncash';
    case Loyalty = 'loyalty';
    case System = 'system';
}
