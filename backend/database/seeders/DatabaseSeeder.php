<?php

namespace Database\Seeders;

use App\Enums\DeviceStatus;
use App\Enums\UserRole;
use App\Models\PosDevice;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wahana;
use App\Models\WahanaCategory;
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
                'name' => 'Operator Wahana',
                'phone' => '081100000005',
                'role' => UserRole::Operator,
                'status' => 'active',
                'password' => Hash::make('password123'),
            ]
        );

        $catSoftplay = WahanaCategory::query()->firstOrCreate(
            ['slug' => 'softplay'],
            ['name' => 'Softplay & Mandi Bola', 'display_order' => 1, 'is_active' => true]
        );

        $catArcade = WahanaCategory::query()->firstOrCreate(
            ['slug' => 'wahana-ketangkasan'],
            ['name' => 'Wahana Ketangkasan & Trampolin', 'display_order' => 2, 'is_active' => true]
        );

        $wahanaSeed = [
            ['code' => 'WHN-001', 'name' => 'Istana Balon & Mandi Bola', 'category_id' => $catSoftplay->id, 'price' => 25000, 'weekend_price' => 35000, 'duration_minutes' => 60, 'display_order' => 1],
            ['code' => 'WHN-002', 'name' => 'Trampolin Arena', 'category_id' => $catArcade->id, 'price' => 30000, 'weekend_price' => 40000, 'duration_minutes' => 45, 'display_order' => 2],
            ['code' => 'WHN-003', 'name' => 'Perosotan Pelangi', 'category_id' => $catSoftplay->id, 'price' => 15000, 'weekend_price' => 20000, 'duration_minutes' => 30, 'display_order' => 3],
            ['code' => 'WHN-004', 'name' => 'Kereta Mini Anak', 'category_id' => $catArcade->id, 'price' => 10000, 'weekend_price' => 15000, 'duration_minutes' => 10, 'display_order' => 4],
        ];

        foreach ($wahanaSeed as $item) {
            Wahana::query()->firstOrCreate(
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
