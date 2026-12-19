<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesPlaygroundFixtures;
use Tests\TestCase;

class AuthAndDeviceTest extends TestCase
{
    use CreatesPlaygroundFixtures;
    use RefreshDatabase;

    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database', 'connected');
    }

    public function test_device_registration_pairing_login_and_revocation(): void
    {
        $admin = $this->createStaff(UserRole::Admin);
        $cashier = $this->createStaff(UserRole::Cashier);
        $this->ensureSettings(['min_app_version' => '1.2.0']);

        Sanctum::actingAs($admin);

        $registerRes = $this->postJson('/api/v1/devices/register', [
            'device_code' => 'POS-99',
            'name' => 'Terminal Depan',
        ])->assertCreated();

        $pairingCode = $registerRes->json('data.pairing_code');
        $deviceId = $registerRes->json('data.device.id');

        $pairRes = $this->postJson('/api/v1/devices/pair', [
            'device_code' => 'POS-99',
            'pairing_code' => $pairingCode,
            'app_version' => '1.2.0',
        ])->assertOk();

        $deviceToken = $pairRes->json('data.device_token');
        $this->assertNotEmpty($deviceToken);

        // Login with valid device credentials and app version
        $headers = [
            'X-Device-Id' => $deviceId,
            'X-Device-Token' => $deviceToken,
            'X-App-Version' => '1.2.0',
        ];

        $loginRes = $this->withHeaders($headers)->postJson('/api/v1/auth/login', [
            'email' => $cashier->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.settings.default_printer_mode', 'bluetooth')
            ->assertJsonPath('data.settings.receipt_paper_width', 58)
            ->assertJsonPath('data.settings.auto_print_receipt', true)
            ->assertJsonPath('data.settings.receipt_copies', 1);

        $bearer = $loginRes->json('data.token');
        $this->assertNotEmpty($bearer);

        // Outdated APK version gets 426 APP_UPDATE_REQUIRED
        $this->withHeaders([
            ...$headers,
            'Authorization' => "Bearer {$bearer}",
            'X-App-Version' => '1.0.0',
        ])->getJson('/api/v1/auth/me')
            ->assertStatus(426)
            ->assertJsonPath('error.code', 'APP_UPDATE_REQUIRED');

        // Revoke device
        $this->flushHeaders();
        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/devices/{$deviceId}/revoke")->assertOk();

        // Subsequent request with old device token immediately rejected
        $this->flushHeaders();
        $this->withHeaders([
            ...$headers,
            'Authorization' => "Bearer {$bearer}",
        ])->postJson('/api/v1/devices/heartbeat')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'DEVICE_UNAUTHORIZED');
    }
}
