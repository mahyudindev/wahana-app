<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Wahana;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WahanaController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $onlyActive = $request->boolean('active_only', false);

        $items = Wahana::query()
            ->with('category:id,name,slug')
            ->when($onlyActive, fn ($q) => $q->where('status', 'active'))
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Wahana $w) => [
                'id' => $w->id,
                'code' => $w->code,
                'name' => $w->name,
                'description' => $w->description,
                'category_id' => $w->category_id,
                'category_name' => $w->category?->name,
                'price' => $w->price,
                'weekend_price' => $w->weekend_price,
                'effective_price' => $w->effectivePrice(),
                'duration_minutes' => $w->duration_minutes,
                'status' => $w->status,
                'display_order' => $w->display_order,
            ]);

        return response()->json(['data' => $items]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'uuid', 'exists:wahana_categories,id'],
            'code' => ['required', 'string', 'max:40', 'unique:wahana,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'weekend_price' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:active,inactive'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $wahana = Wahana::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'status' => $validated['status'] ?? 'active',
            'display_order' => $validated['display_order'] ?? 0,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->audit->log('wahana.created', 'wahana', $wahana->id, ['code' => $wahana->code, 'price' => $wahana->price], $request->user());

        return response()->json(['data' => $wahana], 201);
    }

    public function update(Request $request, Wahana $wahana): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'uuid', 'exists:wahana_categories,id'],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'weekend_price' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:active,inactive'],
            'display_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $oldPrice = $wahana->price;
        $wahana->update([...$validated, 'updated_by' => $request->user()->id]);

        if (isset($validated['price']) && (int) $validated['price'] !== $oldPrice) {
            $this->audit->log('wahana.price_updated', 'wahana', $wahana->id, [
                'old_price' => $oldPrice,
                'new_price' => (int) $validated['price'],
            ], $request->user());
        }

        return response()->json(['data' => $wahana->fresh('category:id,name,slug')]);
    }
}
