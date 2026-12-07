<?php

namespace App\Http\Controllers;

use App\Services\ExpenseCsv;
use App\Services\MonthlySummary;
use App\Support\Month;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SummaryController extends Controller
{
    public function show(Request $request): View
    {
        $month = Month::fromRequest($request);
        $summary = new MonthlySummary($month);

        return view('summary', [
            'summary' => $summary,
            'totals' => $summary->totals(),
            'categories' => $summary->byCategory(),
            'missing' => $summary->missingReceipts(),
            'expenses' => $summary->query()->orderBy('spent_on')->orderBy('id')->get(),
            'currency' => config('app.currency', 'EGP'),
            'months' => MonthlySummary::recentMonths(),
        ]);
    }

    public function export(Request $request, ExpenseCsv $csv): Response
    {
        $month = Month::fromRequest($request);
        $summary = new MonthlySummary($month);
        $currency = config('app.currency', 'EGP');

        $body = $csv->build(
            $summary->query()->orderBy('spent_on')->orderBy('id')->get(),
            $currency,
        );

        return response($body, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"expenses-{$month}.csv\"",
            'Cache-Control' => 'no-store',
        ]);
    }
}
