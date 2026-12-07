<?php

namespace App\Services;

use App\Models\Expense;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/**
 * Everything the dashboard and the accountant's export need for one month,
 * read in two queries rather than one per row.
 */
class MonthlySummary
{
    public function __construct(public readonly string $month)
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            throw new \InvalidArgumentException("Month must look like 2026-11, got \"{$month}\".");
        }
    }

    public function startsOn(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->month.'-01')->startOfDay();
    }

    public function endsOn(): CarbonImmutable
    {
        return $this->startsOn()->endOfMonth()->startOfDay();
    }

    public function label(): string
    {
        return $this->startsOn()->format('F Y');
    }

    public function query(): Builder
    {
        return Expense::query()->inMonth($this->month)->with('category');
    }

    /** @return array{net:int, vat:int, gross:int, count:int} */
    public function totals(): array
    {
        $row = $this->query()
            ->selectRaw('COALESCE(SUM(amount_cents), 0) AS net, COALESCE(SUM(vat_cents), 0) AS vat, COUNT(*) AS entries')
            ->toBase()
            ->first();

        return [
            'net' => (int) $row->net,
            'vat' => (int) $row->vat,
            'gross' => (int) $row->net + (int) $row->vat,
            'count' => (int) $row->entries,
        ];
    }

    /** @return Collection<int, array{name:string, colour:string, net:int, vat:int, gross:int, count:int}> */
    public function byCategory(): Collection
    {
        return $this->query()
            ->join('categories', 'categories.id', '=', 'expenses.category_id')
            ->groupBy('categories.id', 'categories.name', 'categories.colour')
            ->orderByRaw('SUM(expenses.amount_cents + expenses.vat_cents) DESC')
            ->toBase()
            ->get([
                'categories.name as name',
                'categories.colour as colour',
                DB::raw('SUM(expenses.amount_cents) AS net'),
                DB::raw('SUM(expenses.vat_cents) AS vat'),
                DB::raw('SUM(expenses.amount_cents + expenses.vat_cents) AS gross'),
                DB::raw('COUNT(*) AS entries'),
            ])
            ->map(fn ($row) => [
                'name' => $row->name,
                'colour' => $row->colour,
                'net' => (int) $row->net,
                'vat' => (int) $row->vat,
                'gross' => (int) $row->gross,
                'count' => (int) $row->entries,
            ]);
    }

    /** @return array{count:int, gross:int} */
    public function missingReceipts(): array
    {
        $row = $this->query()
            ->whereNull('receipt_path')
            ->selectRaw('COUNT(*) AS entries, COALESCE(SUM(amount_cents + vat_cents), 0) AS gross')
            ->toBase()
            ->first();

        return ['count' => (int) $row->entries, 'gross' => (int) $row->gross];
    }

    public static function currentMonth(): string
    {
        return now()->format('Y-m');
    }

    /** @return list<string> the six months before this one, newest first */
    public static function recentMonths(int $count = 12): array
    {
        $months = [];

        for ($i = 0; $i < $count; $i++) {
            $months[] = now()->startOfMonth()->subMonths($i)->format('Y-m');
        }

        return $months;
    }
}
