<?php

namespace App\Services;

use App\Exceptions\DomainException;
use Illuminate\Support\Str;

class CardNormalizer
{
    public static function normalizeUid(string $rawUid): string
    {
        $clean = strtoupper((string) preg_replace('/[^a-fA-F0-9]/', '', trim($rawUid)));

        if (strlen($clean) < 4 || strlen($clean) > 32 || strlen($clean) % 2 !== 0) {
            throw new DomainException(
                'INVALID_CARD_UID',
                'Format UID kartu NFC tidak valid (harus heksadesimal genap 4-32 karakter).',
                422
            );
        }

        return $clean;
    }

    public static function normalizePhone(string $rawPhone): string
    {
        $digits = (string) preg_replace('/\D+/', '', trim($rawPhone));

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        if (strlen($digits) < 9 || strlen($digits) > 15) {
            throw new DomainException(
                'INVALID_PHONE_NUMBER',
                'Nomor HP harus terdiri dari 9 hingga 15 digit.',
                422
            );
        }

        return $digits;
    }

    public static function maskPhone(?string $phone): string
    {
        if (! $phone) {
            return '-';
        }

        $len = strlen($phone);
        if ($len <= 6) {
            return substr($phone, 0, 2).str_repeat('*', max(1, $len - 2));
        }

        return substr($phone, 0, 4).str_repeat('*', $len - 7).substr($phone, -3);
    }

    public static function generateCode(string $prefix): string
    {
        $wibDate = now()->setTimezone('Asia/Jakarta')->format('Ymd');
        $suffix = strtoupper(substr(str_replace('-', '', (string) Str::uuid7()), -6));

        return "{$prefix}-{$wibDate}-{$suffix}";
    }
}
