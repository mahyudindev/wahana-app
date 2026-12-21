<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\TicketType;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $usage = DB::table('transaction_items as ti')
            ->join('transactions as t', 't.id', '=', 'ti.transaction_id')
            ->where('t.type', 'ENTRY_CHARGE')
            ->where('t.status', 'completed')
            ->selectRaw('ti.ticket_type_id, COUNT(DISTINCT t.id) AS tx_count, COALESCE(SUM(ti.quantity), 0) AS qty_sold, COALESCE(SUM(ti.guest_count), 0) AS guest_count, COALESCE(SUM(ti.subtotal), 0) AS revenue')
            ->groupBy('ti.ticket_type_id')
            ->get()
            ->keyBy('ticket_type_id');

        $tickets = TicketType::query()
            ->orderBy('display_order')
            ->orderBy('name')
            ->get()
            ->map(function (TicketType $t) use ($usage) {
                $stat = $usage->get($t->id);

                return [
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
                    'tx_count' => (int) ($stat->tx_count ?? 0),
                    'qty_sold' => (int) ($stat->qty_sold ?? 0),
                    'guest_count' => (int) ($stat->guest_count ?? 0),
                    'revenue' => (int) ($stat->revenue ?? 0),
                ];
            });

        return Inertia::render('Tickets/Index', [
            'tickets' => $tickets,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:ticket_types,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'weekend_price' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'guests_per_unit' => ['required', 'integer', 'min:1', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $item = TicketType::query()->create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'display_order' => $validated['display_order'] ?? 0,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $this->audit->log('ticket.created', 'ticket_type', $item->id, ['code' => $item->code, 'price' => $item->price], $request->user());

        return back()->with('success', "Paket / tiket {$item->name} berhasil ditambahkan.");
    }

    public function update(Request $request, TicketType $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'integer', 'min:0'],
            'weekend_price' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'guests_per_unit' => ['required', 'integer', 'min:1', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $oldPrice = $ticket->price;
        $ticket->update([
            ...$validated,
            'display_order' => $validated['display_order'] ?? $ticket->display_order,
            'updated_by' => $request->user()->id,
        ]);

        if ((int) $validated['price'] !== $oldPrice) {
            $this->audit->log('ticket.price_updated', 'ticket_type', $ticket->id, [
                'old_price' => $oldPrice,
                'new_price' => (int) $validated['price'],
            ], $request->user());
        }

        return back()->with('success', "Paket / tiket {$ticket->name} diperbarui.");
    }
}
