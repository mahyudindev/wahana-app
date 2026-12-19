<?php

namespace App\Services;

use App\Enums\ShiftStatus;
use App\Exceptions\DomainException;
use App\Models\PosDevice;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function currentOpenForUser(User $user): ?Shift
    {
        return Shift::query()
            ->with(['cashier:id,name,role', 'posDevice:id,device_code,name'])
            ->where('cashier_user_id', $user->id)
            ->where('status', ShiftStatus::Open)
            ->first();
    }

    public function requireOpenShift(User $user, ?PosDevice $device = null): Shift
    {
        $query = Shift::query()->where('cashier_user_id', $user->id)->where('status', ShiftStatus::Open);

        if ($device) {
            $query->where(function ($q) use ($device) {
                $q->where('pos_device_id', $device->id)->orWhereNull('pos_device_id');
            });
        }

        $shift = $query->first();

        if (! $shift) {
            throw new DomainException(
                'SHIFT_REQUIRED',
                'Kasir wajib membuka shift terlebih dahulu sebelum melakukan transaksi tunai/top-up.',
                422
            );
        }

        return $shift;
    }

    public function openShift(User $cashier, int $openingCash, ?PosDevice $device = null, ?string $notes = null): Shift
    {
        if ($openingCash < 0) {
            throw new DomainException('INVALID_AMOUNT', 'Modal awal kasir tidak boleh negatif.', 422);
        }

        try {
            return DB::transaction(function () use ($cashier, $openingCash, $device, $notes) {
                $shift = Shift::query()->create([
                    'shift_number' => CardNormalizer::generateCode('SHF'),
                    'cashier_user_id' => $cashier->id,
                    'pos_device_id' => $device?->id,
                    'status' => ShiftStatus::Open,
                    'opening_cash' => $openingCash,
                    'opened_at' => now(),
                    'notes' => $notes,
                ]);

                $this->audit->log('shift.opened', 'shift', $shift->id, [
                    'shift_number' => $shift->shift_number,
                    'opening_cash' => $openingCash,
                ], $cashier, $device);

                return $shift->load(['cashier:id,name,role', 'posDevice:id,device_code,name']);
            });
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), '23505') || str_contains($e->getMessage(), 'uq_shifts_open')) {
                throw new DomainException(
                    'SHIFT_ALREADY_OPEN',
                    'Anda atau terminal POS ini sudah memiliki shift yang masih terbuka.',
                    409
                );
            }
            throw $e;
        }
    }

    public function closeShift(string $shiftId, User $actor, int $actualCash, ?string $notes = null): Shift
    {
        if ($actualCash < 0) {
            throw new DomainException('INVALID_AMOUNT', 'Jumlah uang fisik tidak boleh negatif.', 422);
        }

        return DB::transaction(function () use ($shiftId, $actor, $actualCash, $notes) {
            /** @var Shift|null $shift */
            $shift = Shift::query()->whereKey($shiftId)->lockForUpdate()->first();

            if (! $shift) {
                throw new DomainException('SHIFT_NOT_FOUND', 'Shift tidak ditemukan.', 404);
            }

            if ($shift->status !== ShiftStatus::Open) {
                throw new DomainException('SHIFT_ALREADY_CLOSED', 'Shift ini sudah ditutup sebelumnya.', 422);
            }

            if ($shift->cashier_user_id !== $actor->id && ! $actor->role->canApproveRefund()) {
                throw new DomainException('FORBIDDEN', 'Anda tidak berwenang menutup shift kasir lain.', 403);
            }

            $expectedCash = $shift->computedExpectedCash();
            $variance = $actualCash - $expectedCash;

            $shift->update([
                'status' => ShiftStatus::Closed,
                'expected_cash' => $expectedCash,
                'actual_cash' => $actualCash,
                'cash_variance' => $variance,
                'closed_at' => now(),
                'closed_by_user_id' => $actor->id,
                'notes' => $notes ?? $shift->notes,
            ]);

            $this->audit->log('shift.closed', 'shift', $shift->id, [
                'shift_number' => $shift->shift_number,
                'expected_cash' => $expectedCash,
                'actual_cash' => $actualCash,
                'cash_variance' => $variance,
            ], $actor);

            return $shift->fresh(['cashier:id,name,role', 'closedBy:id,name,role', 'posDevice:id,device_code,name']);
        });
    }
}
