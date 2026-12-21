<?php

namespace Tests\Concerns;

use App\Enums\DeviceStatus;
use App\Enums\UserRole;
use App\Models\PosDevice;
use App\Models\Setting;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesPlaygroundFixtures
{
    /**
     * @return array{device: PosDevice, token: string, headers: array<string, string>}
     */
    protected function createPairedDevice(User $creator, string $code = 'POS-T01'): array
    {
        $plainToken = Str::random(64);

        $device = PosDevice::query()->create([
            'device_code' => $code,
            'name' => "Terminal {$code}",
            'model' => 'Blueprint mPOS332',
            'device_token_hash' => hash('sha256', $plainToken),
            'status' => DeviceStatus::Active,
            'app_version' => '1.0.0',
            'paired_at' => now(),
            'last_seen_at' => now(),
            'created_by' => $creator->id,
        ]);

        return [
            'device' => $device,
            'token' => $plainToken,
            'headers' => [
                'X-Device-Id' => $device->id,
                'X-Device-Token' => $plainToken,
                'X-App-Version' => '1.0.0',
            ],
        ];
    }

    protected function createStaff(UserRole $role, ?string $pin = '123456'): User
    {
        return User::factory()->withRole($role, $pin)->create();
    }

    protected function createTicket(int $price = 35000, ?int $weekendPrice = null, int $guestsPerUnit = 1, string $status = 'active'): TicketType
    {
        return TicketType::query()->create([
            'code' => 'TKT-'.strtoupper(Str::random(5)),
            'name' => 'Tiket Masuk '.Str::random(4),
            'price' => $price,
            'weekend_price' => $weekendPrice,
            'guests_per_unit' => $guestsPerUnit,
            'status' => $status,
            'display_order' => 1,
        ]);
    }

    protected function ensureSettings(array $overrides = []): Setting
    {
        $settings = Setting::current();
        if ($overrides !== []) {
            $settings->update($overrides);
        }

        return $settings->fresh();
    }
}
