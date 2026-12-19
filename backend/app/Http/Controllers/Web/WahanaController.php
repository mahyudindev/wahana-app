<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Wahana;
use App\Models\WahanaCategory;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WahanaController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $usage = DB::table('transaction_items as ti')
            ->join('transactions as t', 't.id', '=', 'ti.transaction_id')
            ->where('t.type', 'PLAY_CHARGE')
            ->where('t.status', 'completed')
            ->selectRaw('ti.wahana_id, COUNT(DISTINCT t.id) AS tx_count, COALESCE(SUM(ti.quantity), 0) AS guest_count, COALESCE(SUM(ti.subtotal), 0) AS revenue')
            ->groupBy('ti.wahana_id')
            ->get()
            ->keyBy('wahana_id');

        $wahana = Wahana::query()
            ->with('category:id,name,slug')
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(function (Wahana $w) use ($usage) {
                $stat = $usage->get($w->id);

                return [
                    'id' => $w->id,
                    'code' => $w->code,
                    'name' => $w->name,
                    'description' => $w->description,
                    'category_id' => $w->category_id,
                    'category_name' => $w->category?->name ?? '-',
                    'price' => $w->price,
                    'weekend_price' => $w->weekend_price,
                    'effective_price' => $w->effectivePrice(),
                    'duration_minutes' => $w->duration_minutes,
                    'status' => $w->status,
                    'display_order' => $w->display_order,
                    'tx_count' => (int) ($stat->tx_count ?? 0),
                    'guest_count' => (int) ($stat->guest_count ?? 0),
                    'revenue' => (int) ($stat->revenue ?? 0),
                ];
            });

        $categories = WahanaCategory::query()->orderBy('display_order')->get();

        return Inertia::render('Wahana/Index', [
            'wahana' => $wahana,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'uuid', 'exists:wahana_categories,id'],
            'code' => ['required', 'string', 'max:40', 'unique:wahana,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'weekend_price' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:active,inactive'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $item = Wahana::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'display_order' => $validated['display_order'] ?? 0,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->audit->log('wahana.created', 'wahana', $item->id, ['code' => $item->code, 'price' => $item->price], $request->user());

        return back()->with('success', "Wahana {$item->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Wahana $wahana): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'uuid', 'exists:wahana_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'weekend_price' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:active,inactive'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $oldPrice = $wahana->price;
        $wahana->update([
            ...$validated,
            'display_order' => $validated['display_order'] ?? $wahana->display_order,
            'updated_by' => $request->user()->id,
        ]);

        if ((int) $validated['price'] !== $oldPrice) {
            $this->audit->log('wahana.price_updated', 'wahana', $wahana->id, [
                'old_price' => $oldPrice,
                'new_price' => (int) $validated['price'],
            ], $request->user());
        }

        return back()->with('success', "Wahana {$wahana->name} diperbarui.");
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        WahanaCategory::query()->create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(4)),
            'display_order' => WahanaCategory::query()->count() + 1,
            'is_active' => true,
        ]);

        return back()->with('success', 'Kategori wahana ditambahkan.');
    }
}
