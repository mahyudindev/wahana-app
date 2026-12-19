<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CardStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberCard;
use App\Models\PosDevice;
use App\Services\AuditLogger;
use App\Services\CardNormalizer;
use App\Services\MemberCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CardController extends Controller
{
    public function __construct(
        private readonly MemberCardService $memberCards,
        private readonly AuditLogger $audit,
    ) {}

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uid' => ['required', 'string', 'min:4', 'max:32'],
        ]);

        return response()->json([
            'data' => $this->memberCards->lookupByUid($validated['uid']),
        ]);
    }

    public function indexForMember(Member $member): JsonResponse
    {
        return response()->json([
            'data' => $member->cards()->get(),
        ]);
    }

    public function storeForMember(Request $request, Member $member): JsonResponse
    {
        $validated = $request->validate([
            'uid' => ['required', 'string', 'min:4', 'max:32'],
        ]);

        $uid = CardNormalizer::normalizeUid($validated['uid']);
        if (MemberCard::query()->where('uid', $uid)->exists()) {
            throw new DomainException('CARD_UID_ALREADY_REGISTERED', 'UID kartu sudah terdaftar.', 409);
        }

        $card = MemberCard::query()->create([
            'uid' => $uid,
            'member_id' => $member->id,
            'status' => CardStatus::Active,
            'issued_at' => now(),
            'created_by' => $request->user()->id,
        ]);

        $this->audit->log('card.issued', 'member_card', $card->id, ['member_id' => $member->id, 'uid' => $uid], $request->user());

        return response()->json(['data' => $card], 201);
    }

    public function block(Request $request, MemberCard $card): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'status' => ['nullable', 'in:blocked,lost'],
        ]);

        $status = ($validated['status'] ?? 'blocked') === 'lost' ? CardStatus::Lost : CardStatus::Blocked;
        $updated = $this->memberCards->blockCard($card, $validated['reason'], $request->user(), $status);

        return response()->json(['data' => $updated]);
    }

    public function replace(Request $request, MemberCard $card): JsonResponse
    {
        $validated = $request->validate([
            'new_uid' => ['required', 'string', 'min:4', 'max:32'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'payment_method' => ['nullable', 'in:cash,noncash'],
        ]);

        /** @var PosDevice|null $device */
        $device = $request->attributes->get('pos_device');
        $result = $this->memberCards->replaceCard(
            $card,
            $validated['new_uid'],
            $validated['reason'],
            $request->user(),
            PaymentMethod::from($validated['payment_method'] ?? 'cash'),
            $device,
            $request->header('Idempotency-Key')
        );

        return response()->json($result['body'], $result['status']);
    }
}
