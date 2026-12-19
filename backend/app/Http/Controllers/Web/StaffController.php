<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $staff = User::query()
            ->select(['id', 'name', 'email', 'phone', 'role', 'status', 'last_login_at', 'created_at'])
            ->withCount('shifts')
            ->orderBy('role')
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone ?? '-',
                'role' => $u->role->value,
                'role_label' => $u->role->label(),
                'status' => $u->status,
                'shifts_count' => $u->shifts_count,
                'last_login_wib' => $u->last_login_at?->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Belum pernah',
            ]);

        return Inertia::render('Staff/Index', [
            'staff' => $staff,
            'roles' => collect(UserRole::cases())->map(fn (UserRole $r) => ['value' => $r->value, 'label' => $r->label()])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', 'min:8'],
            'pin' => ['nullable', 'digits:6'],
        ]);

        $user = User::query()->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'pin_hash' => ! empty($validated['pin']) ? Hash::make($validated['pin']) : null,
            'status' => 'active',
        ]);

        $this->audit->log('staff.created', 'user', $user->id, ['role' => $user->role->value], $request->user());

        return back()->with('success', "Staf {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'status' => ['required', 'in:active,inactive'],
            'pin' => ['nullable', 'digits:6'],
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => $validated['status'],
        ];

        if (! empty($validated['pin'])) {
            $payload['pin_hash'] = Hash::make($validated['pin']);
        }

        $staff->update($payload);
        $this->audit->log('staff.updated', 'user', $staff->id, ['role' => $validated['role'], 'status' => $validated['status']], $request->user());

        return back()->with('success', "Data staf {$staff->name} diperbarui.");
    }
}
