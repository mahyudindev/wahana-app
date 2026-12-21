<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Operasional = 'operasional';
    case Perawatan = 'perawatan';
    case Perlengkapan = 'perlengkapan';
    case Utilitas = 'utilitas';
    case Gaji = 'gaji';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Operasional => 'Operasional',
            self::Perawatan => 'Perawatan Area',
            self::Perlengkapan => 'Perlengkapan & Kebersihan',
            self::Utilitas => 'Listrik, Air & Internet',
            self::Gaji => 'Gaji & Insentif',
            self::Lainnya => 'Lain-lain',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $c) => ['value' => $c->value, 'label' => $c->label()],
            self::cases()
        );
    }
}
