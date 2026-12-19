<?php

namespace App\Http\Controllers\Web;

use App\Enums\DeviceStatus;
use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $devices = PosDevice::query()
            ->with('creator:id,name')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PosDevice $d) => [
                'id' => $d->id,
                'device_code' => $d->device_code,
                'name' => $d->name,
                'model' => $d->model,
                'branch_location' => $d->branch_location ?? '-',
                'status' => $d->status->value,
                'app_version' => $d->app_version ?? '-',
                'last_seen_wib' => $d->last_seen_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Belum terhubung',
                'paired_at_wib' => $d->paired_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'creator_name' => $d->creator?->name ?? '-',
            ]);

        return Inertia::render('Devices/Index', [
            'devices' => $devices,
        ]);
    }

    public function store(Request $request): RedirectResponse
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

        $this->audit->log('device.registered', 'pos_device', $device->id, ['device_code' => $device->device_code], $request->user());

        return back()
            ->with('success', "Terminal {$device->device_code} didaftarkan.")
            ->with('pairing_secret', ['device_code' => $device->device_code, 'pairing_code' => $pairingCode]);
    }

    public function revoke(Request $request, PosDevice $device): RedirectResponse
    {
        $device->update([
            'status' => DeviceStatus::Revoked,
            'device_token_hash' => null,
            'pairing_code_hash' => null,
            'revoked_at' => now(),
        ]);

        $this->audit->log('device.revoked', 'pos_device', $device->id, ['device_code' => $device->device_code], $request->user());

        return back()->with('success', "Akses terminal {$device->device_code} dicabut.");
    }
}
