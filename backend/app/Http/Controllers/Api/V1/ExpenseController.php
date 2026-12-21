<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ExpenseCategory;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\AuditLogger;
use App\Services\CardNormalizer;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): JsonResponse
    {
        $expenses = Expense::query()
            ->with('actor:id,name')
            ->when($request->query('category'), fn ($q, $cat) => $q->where('category', $cat))
            ->when($request->query('search'), fn ($q, $s) => $q->where('title', 'ilike', "%{$s}%")->orWhere('expense_number', 'ilike', "%{$s}%"))
            ->orderByDesc('spent_at')
            ->paginate(25);

        return response()->json($expenses);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'title' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,noncash'],
            'spent_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $spentAt = isset($validated['spent_at'])
            ? Carbon::parse($validated['spent_at'], 'Asia/Jakarta')->setTimezone('UTC')
            : now();

        $expense = Expense::query()->create([
            'expense_number' => CardNormalizer::generateCode('EXP'),
            'category' => $validated['category'],
            'title' => trim($validated['title']),
            'amount' => (int) $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'spent_at' => $spentAt,
            'notes' => $validated['notes'] ?? null,
            'actor_user_id' => $request->user()->id,
        ]);

        $this->audit->log('expense.created', 'expense', $expense->id, [
            'expense_number' => $expense->expense_number,
            'amount' => $expense->amount,
        ], $request->user());

        return response()->json(['data' => $expense], 201);
    }

    public function update(Request $request, Expense $expense): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['sometimes', Rule::enum(ExpenseCategory::class)],
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'amount' => ['sometimes', 'integer', 'min:1'],
            'payment_method' => ['sometimes', 'in:cash,noncash'],
            'spent_at' => ['sometimes', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (isset($validated['spent_at'])) {
            $validated['spent_at'] = Carbon::parse($validated['spent_at'], 'Asia/Jakarta')->setTimezone('UTC');
        }

        $expense->update($validated);
        $this->audit->log('expense.updated', 'expense', $expense->id, ['amount' => $expense->amount], $request->user());

        return response()->json(['data' => $expense->fresh()]);
    }

    public function destroy(Request $request, Expense $expense): JsonResponse
    {
        $this->audit->log('expense.deleted', 'expense', $expense->id, [
            'expense_number' => $expense->expense_number,
            'amount' => $expense->amount,
        ], $request->user());
        $expense->delete();

        return response()->json(['message' => 'Pengeluaran dihapus.']);
    }
}
