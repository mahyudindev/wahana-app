<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $settings = Setting::current();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'permissions' => [
                        'manage_staff' => $user->role->canManageStaff(),
                        'manage_settings' => $user->role->canManageSettings(),
                        'manage_operations' => $user->role->canManageOperations(),
                        'manage_expenses' => $user->role->canManageExpenses(),
                        'approve_refund' => $user->role->canApproveRefund(),
                        'operate_cashier' => $user->role->canOperateCashier(),
                        'charge_play' => $user->role->canChargePlay(),
                        'view_reports' => $user->role->canViewReports(),
                    ],
                ] : null,
            ],
            'playground' => [
                'name' => $settings->playground_name,
                'card_issuance_fee' => $settings->card_issuance_fee,
                'card_replacement_fee' => $settings->card_replacement_fee,
                'max_wallet_balance' => $settings->max_wallet_balance,
                'logo_url' => '/images/playground-logo.jpg',
            ],
            'flash' => [
                'id' => fn () => (
                    $request->session()->has('success')
                    || $request->session()->has('error')
                    || $request->session()->has('pairing_secret')
                ) ? Str::uuid()->toString() : null,
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'pairing_secret' => fn () => $request->session()->get('pairing_secret'),
            ],
        ];
    }
}
