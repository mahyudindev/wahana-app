<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Models\Shift;
use App\Services\ShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function __construct(private readonly ShiftService $shifts) {}

    public function current(Request $request): JsonResponse
    {
        $shift = $this->shifts->currentOpenForUser($request->user());

        return response()->json(['data' => $shift]);
    }

    public function open(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'opening_cash' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var PosDevice|null $device */
        $device = $request->attributes->get('pos_device');
        $shift = $this->shifts->openShift($request->user(), (int) $validated['opening_cash'], $device, $validated['notes'] ?? null);

        return response()->json(['data' => $shift], 201);
    }

    public function close(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shift_id' => ['nullable', 'uuid'],
            'actual_cash' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $shiftId = $validated['shift_id'] ?? $this->shifts->requireOpenShift($request->user())->id;
        $shift = $this->shifts->closeShift($shiftId, $request->user(), (int) $validated['actual_cash'], $validated['notes'] ?? null);

        return response()->json(['data' => $shift]);
    }

    public function summary(Shift $shift): JsonResponse
    {
        $shift->load(['cashier:id,name,role', 'closedBy:id,name,role', 'posDevice:id,device_code,name']);

        return response()->json([
            'data' => [
                'shift' => $shift,
                'computed_expected_cash' => $shift->computedExpectedCash(),
            ],
        ]);
    }
}
