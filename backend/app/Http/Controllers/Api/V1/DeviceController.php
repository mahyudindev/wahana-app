<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DeviceStatus;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): JsonResponse
    {
        $devices = PosDevice::query()
            ->with('creator:id,name')
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $devices]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_code' => ['required', 'string', 'max:40', 'unique:pos_devices,device_code'],
            'name' => ['required', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:80'],
            'branch_location' => ['nullable', 'string', 'max:120'],
        ]);

        $pairingCode = 'PAIR-'.strtoupper(Str::random(6));

        $device = PosDevice::query()->create([
            'device_code' => strtoupper(trim($validated['device_code'])),
            'name' => trim($validated['name']),
            'model' => $validated['model'] ?? 'Blueprint mPOS332',
            'branch_location' => $validated['branch_location'] ?? null,
            'pairing_code_hash' => Hash::make($pairingCode),
            'status' => DeviceStatus::Pending,
            'created_by' => $request->user()->id,
        ]);

        $this->audit->log('device.registered', 'pos_device', $device->id, [
            'device_code' => $device->device_code,
        ], $request->user(), null, $request);

        return response()->json([
            'data' => [
                'device' => $device,
                'pairing_code' => $pairingCode,
            ],
        ], 201);
    }

    public function pair(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_code' => ['required', 'string', 'max:40'],
            'pairing_code' => ['required', 'string', 'max:40'],
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        /** @var PosDevice|null $device */
        $device = PosDevice::query()
            ->where('device_code', strtoupper(trim($validated['device_code'])))
            ->first();

        if (! $device || ! $device->pairing_code_hash || ! Hash::check(strtoupper(trim($validated['pairing_code'])), $device->pairing_code_hash)) {
            throw new DomainException('INVALID_PAIRING_CODE', 'Kode perangkat atau kode pairing tidak valid.', 401);
        }

        if ($device->status === DeviceStatus::Revoked) {
            throw new DomainException('DEVICE_REVOKED', 'Perangkat telah dicabut izinnya.', 403);
        }

        $plainToken = Str::random(64);
        $device->update([
            'device_token_hash' => hash('sha256', $plainToken),
            'pairing_code_hash' => null,
            'status' => DeviceStatus::Active,
            'app_version' => $validated['app_version'] ?? '1.0.0',
            'paired_at' => now(),
            'last_seen_at' => now(),
        ]);

        $this->audit->log('device.paired', 'pos_device', $device->id, [
            'device_code' => $device->device_code,
        ], null, $device, $request);

        return response()->json([
            'data' => [
                'device_id' => $device->id,
                'device_code' => $device->device_code,
                'device_name' => $device->name,
                'device_token' => $plainToken,
            ],
        ]);
    }

    public function revoke(Request $request, PosDevice $device): JsonResponse
    {
        $device->update([
            'status' => DeviceStatus::Revoked,
            'device_token_hash' => null,
            'pairing_code_hash' => null,
            'revoked_at' => now(),
        ]);

        $this->audit->log('device.revoked', 'pos_device', $device->id, [
            'device_code' => $device->device_code,
        ], $request->user(), $device, $request);

        return response()->json(['data' => $device->fresh()]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        /** @var PosDevice $device */
        $device = $request->attributes->get('pos_device');
        $validated = $request->validate([
            'app_version' => ['nullable', 'string', 'max:32'],
        ]);

        $device->update([
            'last_seen_at' => now(),
            'app_version' => $validated['app_version'] ?? $device->app_version,
        ]);

        return response()->json([
            'data' => [
                'device_id' => $device->id,
                'status' => $device->status->value,
                'server_time_utc' => now()->toIso8601String(),
            ],
        ]);
    }
}
