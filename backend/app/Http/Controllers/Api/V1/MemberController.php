<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\PosDevice;
use App\Services\AuditLogger;
use App\Services\CardNormalizer;
use App\Services\MemberCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function __construct(
        private readonly MemberCardService $memberCards,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $members = Member::query()
            ->with(['wallet:id,member_id,balance,status', 'activeCard:id,member_id,uid,status,issued_at'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'ilike', "%{$search}%")
                        ->orWhere('phone_number', 'ilike', "%{$search}%")
                        ->orWhere('member_code', 'ilike', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($members);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone_number' => ['required', 'string', 'min:9', 'max:25'],
            'card_uid' => ['required', 'string', 'min:4', 'max:32'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:L,P,male,female'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:cash,noncash'],
        ]);

        /** @var PosDevice|null $device */
        $device = $request->attributes->get('pos_device');
        $result = $this->memberCards->registerMemberWithCard(
            [
                ...$validated,
                'payment_method' => $validated['payment_method'] ?? PaymentMethod::Cash->value,
            ],
            $request->user(),
            $device,
            $request->header('Idempotency-Key')
        );

        return response()->json($result['body'], $result['status']);
    }

    public function show(Member $member): JsonResponse
    {
        $member->load([
            'wallet:id,member_id,currency,balance,status',
            'cards:id,member_id,uid,status,issued_at,blocked_at,blocked_reason,replaced_by_card_id',
        ]);

        return response()->json(['data' => $member]);
    }

    public function update(Request $request, Member $member): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'phone_number' => ['sometimes', 'required', 'string', 'min:9', 'max:25'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:L,P,male,female'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($validated['phone_number'])) {
            $validated['phone_number'] = CardNormalizer::normalizePhone($validated['phone_number']);
        }

        $member->update([
            ...$validated,
            'updated_by' => $request->user()->id,
        ]);

        $this->audit->log('member.updated', 'member', $member->id, ['fields' => array_keys($validated)], $request->user());

        return response()->json(['data' => $member->fresh(['wallet', 'activeCard'])]);
    }

    public function suspend(Request $request, Member $member): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:suspended,blocked,active'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $nextStatus = MemberStatus::from($validated['status'] ?? 'suspended');
        $member->update([
            'status' => $nextStatus,
            'updated_by' => $request->user()->id,
        ]);

        $this->audit->log('member.status_changed', 'member', $member->id, [
            'status' => $nextStatus->value,
            'reason' => $validated['reason'] ?? null,
        ], $request->user());

        return response()->json(['data' => $member->fresh()]);
    }
}
