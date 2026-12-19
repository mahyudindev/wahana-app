<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasUuids;

    protected $fillable = [
        'playground_name',
        'playground_address',
        'playground_phone',
        'receipt_footer',
        'card_issuance_fee',
        'card_replacement_fee',
        'max_wallet_balance',
        'daily_tx_limit_per_card',
        'daily_spend_limit_per_card',
        'min_app_version',
        'allow_manual_noncash_topup',
        'default_printer_mode',
        'receipt_paper_width',
        'auto_print_receipt',
        'receipt_copies',
    ];

    protected function casts(): array
    {
        return [
            'card_issuance_fee' => 'integer',
            'card_replacement_fee' => 'integer',
            'max_wallet_balance' => 'integer',
            'daily_tx_limit_per_card' => 'integer',
            'daily_spend_limit_per_card' => 'integer',
            'allow_manual_noncash_topup' => 'boolean',
            'receipt_paper_width' => 'integer',
            'auto_print_receipt' => 'boolean',
            'receipt_copies' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'playground_name' => 'Playground Arena',
            'playground_address' => 'Jakarta',
            'playground_phone' => '021-5550100',
            'receipt_footer' => 'Terima kasih telah bermain bersama kami!',
            'card_issuance_fee' => 0,
            'card_replacement_fee' => 15000,
            'max_wallet_balance' => 1000000,
            'daily_tx_limit_per_card' => 50,
            'daily_spend_limit_per_card' => 2000000,
            'min_app_version' => '1.0.0',
            'allow_manual_noncash_topup' => true,
            'default_printer_mode' => 'bluetooth',
            'receipt_paper_width' => 58,
            'auto_print_receipt' => true,
            'receipt_copies' => 1,
        ]);
    }
}
