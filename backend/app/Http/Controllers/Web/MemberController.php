<?php

namespace App\Http\Controllers\Web;

use App\Enums\CardStatus;
use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberCard;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\CardNormalizer;
use App\Services\MemberCardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function __construct(
        private readonly MemberCardService $memberCards,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $members = Member::query()
            ->with([
                'wallet:id,member_id,balance,status',
                'activeCard:id,member_id,uid,status,issued_at',
            ])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $cleanUid = preg_replace('/[^a-fA-F0-9]/', '', $search);
                $q->where(function ($sub) use ($search, $cleanUid) {
                    $sub->where('full_name', 'ilike', "%{$search}%")
                        ->orWhere('phone_number', 'ilike', "%{$search}%")
                        ->orWhere('member_code', 'ilike', "%{$search}%");
                    if ($cleanUid !== '') {
                        $sub->orWhereHas('cards', fn ($c) => $c->where('uid', 'ilike', "%{$cleanUid}%"));
                    }
                });
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Member $m) => [
                'id' => $m->id,
                'member_code' => $m->member_code,
                'full_name' => $m->full_name,
                'phone_number' => $m->phone_number,
                'masked_phone' => CardNormalizer::maskPhone($m->phone_number),
                'status' => $m->status->value,
                'balance' => $m->wallet?->balance ?? 0,
                'active_card_id' => $m->activeCard?->id,
                'active_card_uid' => $m->activeCard?->uid,
                'created_at_wib' => $m->created_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Members/Index', [
            'members' => $members,
            'filters' => ['search' => $search, 'status' => $status],
            'cardIssuanceFee' => Setting::current()->card_issuance_fee,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone_number' => ['required', 'string', 'min:9', 'max:25'],
            'card_uid' => ['required', 'string', 'min:4', 'max:32'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:L,P'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:cash,noncash'],
            'idempotency_key' => ['nullable', 'uuid'],
        ]);

        $res = $this->memberCards->registerMemberWithCard(
            $validated,
            $request->user(),
            null,
            $validated['idempotency_key'] ?? null
        );

        /** @var Member $member */
        $member = $res['body']['data']['member'];

        return redirect()->route('members.show', $member->id)
            ->with('success', "Member {$member->full_name} ({$member->member_code}) berhasil didaftarkan.");
    }

    public function show(Member $member): Response
    {
        $member->load([
            'wallet:id,member_id,currency,balance,last_sequence_no,status',
            'cards:id,member_id,uid,status,issued_at,blocked_at,blocked_reason,replaced_by_card_id',
        ]);

        $ledger = $member->wallet
            ? $member->wallet->ledgerEntries()
                ->with(['actor:id,name', 'transaction:id,transaction_number,type,payment_method'])
                ->limit(30)
                ->get()
                ->map(fn ($e) => [
                    'id' => $e->id,
                    'sequence_no' => $e->sequence_no,
                    'entry_type' => $e->entry_type->value,
                    'signed_amount' => $e->signed_amount,
                    'balance_before' => $e->balance_before,
                    'balance_after' => $e->balance_after,
                    'transaction_number' => $e->transaction->transaction_number,
                    'actor_name' => $e->actor->name,
                    'notes' => $e->notes,
                    'created_at_wib' => $e->created_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s'),
                ])
            : collect();

        return Inertia::render('Members/Show', [
            'member' => [
                'id' => $member->id,
                'member_code' => $member->member_code,
                'full_name' => $member->full_name,
                'phone_number' => $member->phone_number,
                'date_of_birth' => $member->date_of_birth?->format('Y-m-d'),
                'gender' => $member->gender,
                'status' => $member->status->value,
                'notes' => $member->notes,
                'created_at_wib' => $member->created_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
            ],
            'wallet' => $member->wallet,
            'cards' => $member->cards->map(fn (MemberCard $c) => [
                'id' => $c->id,
                'uid' => $c->uid,
                'status' => $c->status->value,
                'issued_at_wib' => $c->issued_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'blocked_at_wib' => $c->blocked_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'blocked_reason' => $c->blocked_reason,
            ]),
            'ledger' => $ledger,
            'cardReplacementFee' => Setting::current()->card_replacement_fee,
        ]);
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone_number' => ['required', 'string', 'min:9', 'max:25'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $member->update([
            'full_name' => trim($validated['full_name']),
            'phone_number' => CardNormalizer::normalizePhone($validated['phone_number']),
            'notes' => $validated['notes'] ?? null,
            'updated_by' => $request->user()->id,
        ]);

        $this->audit->log('member.updated', 'member', $member->id, [], $request->user());

        return back()->with('success', 'Profil member diperbarui.');
    }

    public function updateStatus(Request $request, Member $member): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,blocked'],
        ]);

        $member->update([
            'status' => MemberStatus::from($validated['status']),
            'updated_by' => $request->user()->id,
        ]);

        $this->audit->log('member.status_changed', 'member', $member->id, ['status' => $validated['status']], $request->user());

        return back()->with('success', "Status member diubah menjadi {$validated['status']}.");
    }

    public function blockCard(Request $request, MemberCard $card): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'status' => ['nullable', 'in:blocked,lost'],
        ]);

        $targetStatus = ($validated['status'] ?? 'blocked') === 'lost' ? CardStatus::Lost : CardStatus::Blocked;
        $this->memberCards->blockCard($card, $validated['reason'], $request->user(), $targetStatus);

        return back()->with('success', "Kartu {$card->uid} berhasil diblokir.");
    }

    public function replaceCard(Request $request, MemberCard $card): RedirectResponse
    {
        $validated = $request->validate([
            'new_uid' => ['required', 'string', 'min:4', 'max:32'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'payment_method' => ['nullable', 'in:cash,noncash'],
            'idempotency_key' => ['nullable', 'uuid'],
        ]);

        $res = $this->memberCards->replaceCard(
            $card,
            $validated['new_uid'],
            $validated['reason'],
            $request->user(),
            PaymentMethod::from($validated['payment_method'] ?? 'cash'),
            null,
            $validated['idempotency_key'] ?? null
        );

        $newUid = $res['body']['data']['new_card']->uid;
        $balance = number_format($res['body']['data']['wallet']->balance, 0, ',', '.');

        return back()->with('success', "Kartu lama diganti ke {$newUid}. Saldo member tetap utuh: Rp {$balance}.");
    }
}
