<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberCard;
use App\Models\Setting;
use App\Services\CardNormalizer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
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
}
