<?php

namespace App\Http\Controllers\Web;

use App\Enums\ExpenseCategory;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\AuditLogger;
use App\Services\CardNormalizer;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $category = (string) $request->query('category', '');
        $search = trim((string) $request->query('search', ''));

        $expenses = Expense::query()
            ->with('actor:id,name')
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('title', 'ilike', "%{$search}%")
                ->orWhere('expense_number', 'ilike', "%{$search}%")))
            ->orderByDesc('spent_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Expense $e) => [
                'id' => $e->id,
                'expense_number' => $e->expense_number,
                'category' => $e->category->value,
                'category_label' => $e->category->label(),
                'title' => $e->title,
                'amount' => $e->amount,
                'payment_method' => $e->payment_method,
                'spent_at_date' => $e->spent_at->copy()->setTimezone('Asia/Jakarta')->format('Y-m-d'),
                'spent_at_wib' => $e->spent_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'notes' => $e->notes ?? '',
                'staff_name' => $e->actor->name,
            ]);

        $totalFiltered = (int) Expense::query()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($sub) => $sub
                ->where('title', 'ilike', "%{$search}%")
                ->orWhere('expense_number', 'ilike', "%{$search}%")))
            ->sum('amount');

        $monthStartUtc = now()->setTimezone('Asia/Jakarta')->startOfMonth()->setTimezone('UTC');
        $monthTotal = (int) Expense::query()->where('spent_at', '>=', $monthStartUtc)->sum('amount');

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'totalFiltered' => $totalFiltered,
            'monthTotal' => $monthTotal,
            'categories' => ExpenseCategory::options(),
            'filters' => ['category' => $category, 'search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'title' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,noncash'],
            'spent_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $spentAtUtc = Carbon::parse($validated['spent_at'], 'Asia/Jakarta')->setTimeFrom(now()->setTimezone('Asia/Jakarta'))->setTimezone('UTC');

        $expense = Expense::query()->create([
            'expense_number' => CardNormalizer::generateCode('EXP'),
            'category' => $validated['category'],
            'title' => trim($validated['title']),
            'amount' => (int) $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'spent_at' => $spentAtUtc,
            'notes' => $validated['notes'] ?? null,
            'actor_user_id' => $request->user()->id,
        ]);

        $this->audit->log('expense.created', 'expense', $expense->id, [
            'expense_number' => $expense->expense_number,
            'amount' => $expense->amount,
        ], $request->user());

        return back()->with('success', "Pengeluaran {$expense->title} berhasil dicatat.");
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'title' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,noncash'],
            'spent_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $spentAtUtc = Carbon::parse($validated['spent_at'], 'Asia/Jakarta')->setTimeFrom($expense->spent_at->copy()->setTimezone('Asia/Jakarta'))->setTimezone('UTC');

        $expense->update([
            'category' => $validated['category'],
            'title' => trim($validated['title']),
            'amount' => (int) $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'spent_at' => $spentAtUtc,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->audit->log('expense.updated', 'expense', $expense->id, ['amount' => $expense->amount], $request->user());

        return back()->with('success', "Pengeluaran {$expense->title} diperbarui.");
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        $this->audit->log('expense.deleted', 'expense', $expense->id, [
            'expense_number' => $expense->expense_number,
            'amount' => $expense->amount,
        ], $request->user());

        $expense->delete();

        return back()->with('success', 'Data pengeluaran berhasil dihapus.');
    }
}
