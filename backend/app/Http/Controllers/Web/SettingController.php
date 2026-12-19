<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $settings = Setting::current();

        $auditLogs = AuditLog::query()
            ->with(['actor:id,name,role', 'posDevice:id,device_code'])
            ->orderByDesc('created_at')
            ->limit(40)
            ->get()
            ->map(fn (AuditLog $a) => [
                'id' => $a->id,
                'action' => $a->action,
                'entity_type' => $a->entity_type,
                'entity_id' => $a->entity_id,
                'actor_name' => $a->actor?->name ?? 'System',
                'device_code' => $a->posDevice?->device_code,
                'metadata' => $a->metadata,
                'created_at_wib' => $a->created_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
            ]);

        return Inertia::render('Settings/Index', [
            'settings' => $settings,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'playground_name' => ['required', 'string', 'min:2', 'max:120'],
            'playground_address' => ['nullable', 'string', 'max:300'],
            'playground_phone' => ['nullable', 'string', 'max:32'],
            'receipt_footer' => ['required', 'string', 'max:255'],
            'card_issuance_fee' => ['required', 'integer', 'min:0'],
            'card_replacement_fee' => ['required', 'integer', 'min:0'],
            'max_wallet_balance' => ['required', 'integer', 'min:10000'],
            'daily_tx_limit_per_card' => ['required', 'integer', 'min:1'],
            'daily_spend_limit_per_card' => ['required', 'integer', 'min:1000'],
            'min_app_version' => ['required', 'string', 'max:32'],
            'allow_manual_noncash_topup' => ['required', 'boolean'],
            'default_printer_mode' => ['nullable', 'in:bluetooth,mpos332,none'],
            'receipt_paper_width' => ['nullable', 'in:58,80'],
            'auto_print_receipt' => ['nullable', 'boolean'],
            'receipt_copies' => ['nullable', 'integer', 'min:1', 'max:3'],
        ]);

        $settings = Setting::current();
        $settings->update($validated);

        $this->audit->log('settings.updated', 'setting', $settings->id, [
            'card_issuance_fee' => $validated['card_issuance_fee'],
            'card_replacement_fee' => $validated['card_replacement_fee'],
            'max_wallet_balance' => $validated['max_wallet_balance'],
        ], $request->user());

        return back()->with('success', 'Pengaturan Playground dan tarif kartu berhasil disimpan.');
    }
}
