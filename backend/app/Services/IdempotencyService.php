<?php

namespace App\Services;

use App\Exceptions\DomainException;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IdempotencyService
{
    /**
     * Execute a financial mutation atomically using PostgreSQL unique-index locking.
     *
     * @param  array<string, mixed>  $canonicalPayload
     * @param  Closure(): array{status?: int, body: array<string, mixed>, resource_id?: string|null}  $callback
     * @return array{status: int, body: array<string, mixed>, replayed: bool}
     */
    public function run(
        string $scopeKey,
        ?string $idempotencyKey,
        array $canonicalPayload,
        Closure $callback,
    ): array {
        if (! $idempotencyKey || ! Str::isUuid($idempotencyKey)) {
            throw new DomainException(
                'IDEMPOTENCY_KEY_REQUIRED',
                'Header Idempotency-Key (UUID) wajib disertakan.',
                422
            );
        }

        $normalizedKey = strtolower($idempotencyKey);
        $requestHash = hash('sha256', json_encode($this->sortRecursive($canonicalPayload), JSON_THROW_ON_ERROR));

        try {
            return DB::transaction(function () use ($scopeKey, $normalizedKey, $requestHash, $callback) {
                if (DB::getDriverName() === 'pgsql') {
                    DB::statement("SET LOCAL lock_timeout = '5s'");
                }

                $now = now();
                $inserted = DB::table('idempotency_keys')->insertOrIgnore([
                    'id' => (string) Str::uuid7(),
                    'scope_key' => $scopeKey,
                    'idempotency_key' => $normalizedKey,
                    'request_hash' => $requestHash,
                    'status' => 'completed',
                    'response_status' => 200,
                    'response_body' => '{}',
                    'resource_id' => null,
                    'created_at' => $now,
                    'expires_at' => $now->copy()->addHours(24),
                ]);

                if ($inserted === 0) {
                    $existing = DB::table('idempotency_keys')
                        ->where('scope_key', $scopeKey)
                        ->where('idempotency_key', $normalizedKey)
                        ->first();

                    if (! $existing) {
                        throw new DomainException(
                            'REQUEST_IN_PROGRESS',
                            'Permintaan dengan Idempotency-Key ini sedang diproses.',
                            409
                        );
                    }

                    if ($existing->request_hash !== $requestHash) {
                        throw new DomainException(
                            'IDEMPOTENCY_CONFLICT',
                            'Idempotency-Key sudah digunakan untuk payload transaksi berbeda.',
                            409
                        );
                    }

                    /** @var array<string, mixed> $decoded */
                    $decoded = json_decode((string) $existing->response_body, true, 512, JSON_THROW_ON_ERROR);

                    return [
                        'status' => (int) $existing->response_status,
                        'body' => $decoded,
                        'replayed' => true,
                    ];
                }

                $result = $callback();
                $status = $result['status'] ?? 200;
                $body = $result['body'];
                $resourceId = $result['resource_id'] ?? null;

                DB::table('idempotency_keys')
                    ->where('scope_key', $scopeKey)
                    ->where('idempotency_key', $normalizedKey)
                    ->update([
                        'response_status' => $status,
                        'response_body' => json_encode($body, JSON_THROW_ON_ERROR),
                        'resource_id' => $resourceId,
                    ]);

                return [
                    'status' => $status,
                    'body' => $body,
                    'replayed' => false,
                ];
            }, 1);
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), '55P03') || str_contains(strtolower($e->getMessage()), 'lock timeout')) {
                throw new DomainException(
                    'REQUEST_IN_PROGRESS',
                    'Transaksi identik sedang diproses, silakan cek status atau coba sesaat lagi.',
                    409
                );
            }

            throw $e;
        }
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sortRecursive(array $data): array
    {
        if (array_is_list($data)) {
            return array_map(fn ($v) => is_array($v) ? $this->sortRecursive($v) : $v, $data);
        }

        ksort($data);
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = $this->sortRecursive($v);
            }
        }

        return $data;
    }
}
