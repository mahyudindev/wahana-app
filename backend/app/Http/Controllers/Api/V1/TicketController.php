<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TicketType;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $onlyActive = $request->boolean('active_only', false);

        $items = TicketType::query()
            ->when($onlyActive, fn ($q) => $q->where('status', 'active'))
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn (TicketType $t) => [
                'id' => $t->id,
                'code' => $t->code,
                'name' => $t->name,
                'description' => $t->description,
                'price' => $t->price,
                'weekend_price' => $t->weekend_price,
                'effective_price' => $t->effectivePrice(),
                'duration_minutes' => $t->duration_minutes,
                'guests_per_unit' => $t->guests_per_unit,
                'status' => $t->status,
                'display_order' => $t->display_order,
            ]);

        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:ticket_types,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'weekend_price' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'guests_per_unit' => ['nullable', 'integer', 'min:1', 'max:20'],
            'status' => ['nullable', 'in:active,inactive'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $ticket = TicketType::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'guests_per_unit' => $validated['guests_per_unit'] ?? 1,
            'status' => $validated['status'] ?? 'active',
            'display_order' => $validated['display_order'] ?? 0,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->audit->log('ticket.created', 'ticket_type', $ticket->id, ['code' => $ticket->code, 'price' => $ticket->price], $request->user());

        return response()->json(['data' => $ticket], 201);
    }

    public function update(Request $request, TicketType $ticket): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'weekend_price' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'guests_per_unit' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'status' => ['sometimes', 'in:active,inactive'],
            'display_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $oldPrice = $ticket->price;
        $ticket->update([...$validated, 'updated_by' => $request->user()->id]);

        if (isset($validated['price']) && (int) $validated['price'] !== $oldPrice) {
            $this->audit->log('ticket.price_updated', 'ticket_type', $ticket->id, [
                'old_price' => $oldPrice,
                'new_price' => (int) $validated['price'],
            ], $request->user());
        }

        return response()->json(['data' => $ticket->fresh()]);
    }
}
