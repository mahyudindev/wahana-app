<?php

namespace Database\Seeders;

use App\Enums\DeviceStatus;
use App\Enums\UserRole;
use App\Models\PosDevice;
use App\Models\Setting;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Setting::current();

        $owner = User::query()->firstOrCreate(
            ['email' => 'owner@playground.id'],
            [
                'name' => 'Owner Playground',
                'phone' => '081100000001',
                'role' => UserRole::Owner,
                'pin_hash' => Hash::make('123456'),
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'admin@playground.id'],
            [
                'name' => 'Admin Operasional',
                'phone' => '081100000002',
                'role' => UserRole::Admin,
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'supervisor@playground.id'],
            [
                'name' => 'Supervisor Shift',
                'phone' => '081100000003',
                'role' => UserRole::Supervisor,
                'pin_hash' => Hash::make('123456'),
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'kasir@playground.id'],
            [
                'name' => 'Kasir Utama',
                'phone' => '081100000004',
                'role' => UserRole::Cashier,
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );

        User::query()->firstOrCreate(
            ['email' => 'operator@playground.id'],
            [
                'name' => 'Operator Gate',
                'phone' => '081100000005',
                'role' => UserRole::Operator,
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );

        $ticketSeed = [
            [
                'code' => 'TKT-ANAK',
                'name' => 'Tiket Anak All-In',
                'description' => 'Akses seluruh wahana playground untuk 1 anak.',
                'price' => 35000,
                'weekend_price' => 45000,
                'duration_minutes' => 120,
                'guests_per_unit' => 1,
                'display_order' => 1,
            ],
            [
                'code' => 'TKT-DEWASA',
                'name' => 'Tiket Pendamping / Dewasa',
                'description' => 'Akses masuk area playground untuk 1 orang dewasa pendamping.',
                'price' => 15000,
                'weekend_price' => 20000,
                'duration_minutes' => 120,
                'guests_per_unit' => 1,
                'display_order' => 2,
            ],
            [
                'code' => 'TKT-PAKET',
                'name' => 'Paket Keluarga (1 Anak + 1 Dewasa)',
                'description' => 'Akses seluruh wahana untuk 1 anak dan 1 pendamping.',
                'price' => 45000,
                'weekend_price' => 60000,
                'duration_minutes' => 120,
                'guests_per_unit' => 2,
                'display_order' => 3,
            ],
        ];

        foreach ($ticketSeed as $item) {
            TicketType::query()->firstOrCreate(
                ['code' => $item['code']],
                [...$item, 'status' => 'active', 'created_by' => $owner->id, 'updated_by' => $owner->id]
            );
        }

        PosDevice::query()->firstOrCreate(
            ['device_code' => 'POS-01'],
            [
                'name' => 'Terminal Kasir & Gate 01',
                'model' => 'Blueprint mPOS332',
                'branch_location' => 'Lantai 1 - Pintu Utama',
                'device_token_hash' => hash('sha256', 'dev-pos-01-token-change-in-production'),
                'status' => DeviceStatus::Active,
                'app_version' => '1.0.0',
                'paired_at' => now(),
                'last_seen_at' => now(),
                'created_by' => $owner->id,
            ]
        );
    }
}
