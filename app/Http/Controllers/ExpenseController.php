<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Category;
use App\Models\Expense;
use App\Services\MonthlySummary;
use App\Support\Month;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $month = Month::fromRequest($request);
        $categoryId = $request->integer('category') ?: null;

        $query = Expense::query()
            ->inMonth($month)
            ->with('category')
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->orderByDesc('spent_on')
            ->orderByDesc('id');

        $expenses = $query->paginate(20)->withQueryString();
        $summary = new MonthlySummary($month);

        return view('expenses.index', [
            'expenses' => $expenses,
            'summary' => $summary,
            'totals' => $summary->totals(),
            'categories' => Category::orderBy('position')->orderBy('name')->get(),
            'selectedCategory' => $categoryId,
            'months' => MonthlySummary::recentMonths(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('expenses.form', [
            'expense' => new Expense([
                'spent_on' => now()->toDateString(),
                'payment_method' => 'card',
                'currency' => config('app.currency', 'EGP'),
            ]),
            'categories' => Category::orderBy('position')->orderBy('name')->get(),
            'months' => MonthlySummary::recentMonths(),
        ]);
    }

    public function store(ExpenseRequest $request): RedirectResponse
    {
        $expense = new Expense($this->attributes($request));
        $expense->user_id = $request->user()->id;
        $this->attachReceipt($expense, $request);
        $expense->save();

        return redirect()
            ->route('expenses.index', ['month' => $expense->spent_on->format('Y-m')])
            ->with('status', "Saved {$expense->vendor} for {$expense->gross()}.");
    }

    public function edit(Expense $expense): View
    {
        return view('expenses.form', [
            'expense' => $expense,
            'categories' => Category::orderBy('position')->orderBy('name')->get(),
            'months' => MonthlySummary::recentMonths(),
        ]);
    }

    public function update(ExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->fill($this->attributes($request));
        $this->attachReceipt($expense, $request);
        $expense->save();

        return redirect()
            ->route('expenses.index', ['month' => $expense->spent_on->format('Y-m')])
            ->with('status', "Updated {$expense->vendor}.");
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $month = $expense->spent_on->format('Y-m');

        if ($expense->receipt_path) {
            Storage::disk('local')->delete($expense->receipt_path);
        }

        $expense->delete();

        return redirect()
            ->route('expenses.index', ['month' => $month])
            ->with('status', 'Expense deleted.');
    }

    public function receipt(Expense $expense): StreamedResponse
    {
        abort_unless($expense->receipt_path && Storage::disk('local')->exists($expense->receipt_path), 404);

        return Storage::disk('local')->download(
            $expense->receipt_path,
            $expense->receipt_name ?: basename($expense->receipt_path),
        );
    }

    /** @return array<string, mixed> */
    private function attributes(ExpenseRequest $request): array
    {
        $validated = $request->validated();

        return [
            'category_id' => $validated['category_id'],
            'spent_on' => $validated['spent_on'],
            'vendor' => trim($validated['vendor']),
            'description' => filled($validated['description'] ?? null) ? trim($validated['description']) : null,
            'amount_cents' => Money::toCents($validated['amount']),
            'vat_cents' => Money::toCents($validated['vat'] ?? 0),
            'currency' => config('app.currency', 'EGP'),
            'payment_method' => $validated['payment_method'],
        ];
    }

    private function attachReceipt(Expense $expense, ExpenseRequest $request): void
    {
        if (! $request->hasFile('receipt')) {
            return;
        }

        if ($expense->receipt_path) {
            Storage::disk('local')->delete($expense->receipt_path);
        }

        $file = $request->file('receipt');
        $directory = 'receipts/'.$expense->spent_on?->format('Y/m');
        $path = $file->store($directory, 'local');

        $expense->receipt_path = $path;
        $expense->receipt_name = $file->getClientOriginalName();
    }
}
