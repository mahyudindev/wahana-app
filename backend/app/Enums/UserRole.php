<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Supervisor = 'supervisor';
    case Cashier = 'cashier';
    case Operator = 'operator';
    case Auditor = 'auditor';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Supervisor => 'Supervisor',
            self::Cashier => 'Kasir',
            self::Operator => 'Operator Gate',
            self::Auditor => 'Auditor',
        };
    }

    public function canManageStaff(): bool
    {
        return $this === self::Owner;
    }

    public function canManageSettings(): bool
    {
        return $this === self::Owner;
    }

    public function canManageOperations(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }

    public function canApproveRefund(): bool
    {
        return in_array($this, [self::Owner, self::Supervisor], true);
    }

    public function canOperateCashier(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Supervisor, self::Cashier], true);
    }

    public function canChargePlay(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Supervisor, self::Cashier, self::Operator], true);
    }

    public function canManageExpenses(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Supervisor], true);
    }

    public function canViewReports(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Supervisor, self::Auditor], true);
    }
}
