<?php

namespace App\Services;

use App\Models\Expense;
use App\Support\Money;
use Illuminate\Support\Collection;

/**
 * The accountant's copy of a month: one row per expense, a totals row, and
 * amounts as plain decimals so any spreadsheet reads them as numbers.
 */
class ExpenseCsv
{
    public const HEADERS = [
        'Date', 'Vendor', 'Description', 'Category', 'Payment method',
        'Net', 'VAT', 'Gross', 'Currency', 'Receipt',
    ];

    /** @param  Collection<int, Expense>  $expenses */
    public function build(Collection $expenses, string $currency): string
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, self::HEADERS, ',', '"', '');

        $net = 0;
        $vat = 0;

        foreach ($expenses as $expense) {
            $net += $expense->amount_cents;
            $vat += $expense->vat_cents;

            fputcsv($handle, [
                $expense->spent_on->format('Y-m-d'),
                $expense->vendor,
                $expense->description ?? '',
                $expense->category?->name ?? '',
                ucfirst($expense->payment_method),
                Money::toDecimal($expense->amount_cents),
                Money::toDecimal($expense->vat_cents),
                Money::toDecimal($expense->grossCents()),
                $currency,
                $expense->hasReceipt() ? 'yes' : 'no',
            ], ',', '"', '');
        }

        fputcsv($handle, [
            '', 'Total', '', '', '',
            Money::toDecimal($net),
            Money::toDecimal($vat),
            Money::toDecimal($net + $vat),
            $currency,
            $expenses->filter(fn (Expense $e) => $e->hasReceipt())->count().'/'.$expenses->count(),
        ], ',', '"', '');

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
