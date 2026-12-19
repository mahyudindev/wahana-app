<?php

namespace App\Http\Middleware;

use App\Enums\DeviceStatus;
use App\Exceptions\DomainException;
use App\Models\PosDevice;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePosDeviceIsAuthorized
{
    public function handle(Request $request, Closure $next, string $mode = 'optional'): Response
    {
        $deviceId = $request->header('X-Device-Id');
        $deviceToken = $request->header('X-Device-Token');

        if (! $deviceId && ! $deviceToken) {
            if ($mode === 'required') {
                throw new DomainException(
                    'DEVICE_UNAUTHORIZED',
                    'Header kredensial perangkat POS (X-Device-Id dan X-Device-Token) wajib disertakan.',
                    401
                );
            }

            return $next($request);
        }

        if (! $deviceId || ! $deviceToken) {
            throw new DomainException('DEVICE_UNAUTHORIZED', 'Kredensial perangkat POS tidak lengkap.', 401);
        }

        /** @var PosDevice|null $device */
        $device = PosDevice::query()->find($deviceId);

        if (! $device || ! $device->device_token_hash || ! hash_equals($device->device_token_hash, hash('sha256', $deviceToken))) {
            throw new DomainException('DEVICE_UNAUTHORIZED', 'Perangkat POS tidak dikenali atau token tidak valid.', 401);
        }

        if ($device->status !== DeviceStatus::Active) {
            throw new DomainException(
                'DEVICE_REVOKED',
                "Perangkat POS dalam status {$device->status->value} dan diblokir.",
                403,
                ['device_status' => $device->status->value]
            );
        }

        $appVersion = $request->header('X-App-Version');
        if ($appVersion) {
            $minVersion = Setting::current()->min_app_version;
            if (version_compare($appVersion, $minVersion, '<')) {
                throw new DomainException(
                    'APP_UPDATE_REQUIRED',
                    "Versi aplikasi POS ({$appVersion}) sudah usang. Minimal versi {$minVersion} diperlukan.",
                    426,
                    ['min_app_version' => $minVersion, 'current_app_version' => $appVersion]
                );
            }
        }

        $request->attributes->set('pos_device', $device);

        if (! $device->last_seen_at || $device->last_seen_at->lt(now()->subMinute())) {
            $device->forceFill([
                'last_seen_at' => now(),
                'app_version' => $appVersion ?: $device->app_version,
            ])->saveQuietly();
        }

        return $next($request);
    }
}
