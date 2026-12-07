<?php

namespace App\Http\Controllers;

use App\Services\MonthlySummary;
use App\Support\Month;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $month = Month::fromRequest($request);
        $summary = new MonthlySummary($month);

        return view('dashboard', [
            'summary' => $summary,
            'totals' => $summary->totals(),
            'categories' => $summary->byCategory(),
            'missing' => $summary->missingReceipts(),
            'recent' => $summary->query()->orderByDesc('spent_on')->orderByDesc('id')->limit(8)->get(),
            'months' => MonthlySummary::recentMonths(),
        ]);
    }
}
