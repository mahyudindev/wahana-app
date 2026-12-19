<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ShiftService $shifts,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'token_name' => ['nullable', 'string', 'max:100'],
        ]);

        /** @var User|null $user */
        $user = User::query()->where('email', strtolower($validated['email']))->first();
        /** @var PosDevice|null $device */
        $device = $request->attributes->get('pos_device');

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            $this->audit->log('auth.login_failed', 'user', $user?->id, ['email' => $validated['email']], $user, $device, $request);

            throw new DomainException('INVALID_CREDENTIALS', 'Email atau password salah.', 401);
        }

        if (! $user->isActive()) {
            throw new DomainException('ACCOUNT_INACTIVE', 'Akun staf sedang dinonaktifkan.', 403);
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $tokenName = $validated['token_name'] ?? ($device ? "pos:{$device->device_code}" : 'api-client');
        $token = $user->createToken($tokenName)->plainTextToken;

        $this->audit->log('auth.login', 'user', $user->id, ['token_name' => $tokenName], $user, $device, $request);

        $settings = Setting::current();
        $openShift = $this->shifts->currentOpenForUser($user);

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => $this->formatUser($user),
                'active_shift' => $openShift,
                'settings' => [
                    'playground_name' => $settings->playground_name,
                    'playground_phone' => $settings->playground_phone,
                    'receipt_footer' => $settings->receipt_footer,
                    'card_issuance_fee' => $settings->card_issuance_fee,
                    'card_replacement_fee' => $settings->card_replacement_fee,
                    'max_wallet_balance' => $settings->max_wallet_balance,
                    'allow_manual_noncash_topup' => $settings->allow_manual_noncash_topup,
                    'default_printer_mode' => $settings->default_printer_mode,
                    'receipt_paper_width' => $settings->receipt_paper_width,
                    'auto_print_receipt' => $settings->auto_print_receipt,
                    'receipt_copies' => $settings->receipt_copies,
                ],
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var PosDevice|null $device */
        $device = $request->attributes->get('pos_device');

        $user->currentAccessToken()?->delete();
        $this->audit->log('auth.logout', 'user', $user->id, [], $user, $device, $request);

        return response()->json(['data' => ['logged_out' => true]]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $settings = Setting::current();

        return response()->json([
            'data' => [
                'user' => $this->formatUser($user),
                'active_shift' => $this->shifts->currentOpenForUser($user),
                'device' => $request->attributes->get('pos_device'),
                'settings' => [
                    'playground_name' => $settings->playground_name,
                    'playground_phone' => $settings->playground_phone,
                    'receipt_footer' => $settings->receipt_footer,
                    'card_issuance_fee' => $settings->card_issuance_fee,
                    'card_replacement_fee' => $settings->card_replacement_fee,
                    'max_wallet_balance' => $settings->max_wallet_balance,
                    'allow_manual_noncash_topup' => $settings->allow_manual_noncash_topup,
                    'default_printer_mode' => $settings->default_printer_mode,
                    'receipt_paper_width' => $settings->receipt_paper_width,
                    'auto_print_receipt' => $settings->auto_print_receipt,
                    'receipt_copies' => $settings->receipt_copies,
                ],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
            'status' => $user->status,
            'permissions' => [
                'manage_staff' => $user->role->canManageStaff(),
                'manage_settings' => $user->role->canManageSettings(),
                'manage_operations' => $user->role->canManageOperations(),
                'approve_refund' => $user->role->canApproveRefund(),
                'operate_cashier' => $user->role->canOperateCashier(),
                'charge_play' => $user->role->canChargePlay(),
                'view_reports' => $user->role->canViewReports(),
            ],
        ];
    }
}
