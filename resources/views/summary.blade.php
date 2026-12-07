@extends('layout')

@section('title', 'Month summary')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $summary->label() }}</h1>
            <p class="muted">The page to send your accountant: totals, categories and what is missing.</p>
        </div>
        <div class="page-actions">
            @include('partials.month-picker', ['months' => $months, 'current' => $summary->month])
            <a class="btn" href="{{ route('summary.export', ['month' => $summary->month]) }}">Export CSV</a>
            <a class="btn btn-quiet" href="{{ route('summary', ['month' => $summary->month]) }}" onclick="window.print(); return false;">Print</a>
        </div>
    </div>

    <section class="card">
        <table class="table table-summary">
            <tbody>
                <tr>
                    <th>Net</th>
                    <td class="num">{{ \App\Support\Money::format($totals['net']) }} {{ $currency }}</td>
                </tr>
                <tr>
                    <th>VAT</th>
                    <td class="num">{{ \App\Support\Money::format($totals['vat']) }} {{ $currency }}</td>
                </tr>
                <tr class="row-total">
                    <th>Gross</th>
                    <td class="num">{{ \App\Support\Money::format($totals['gross']) }} {{ $currency }}</td>
                </tr>
                <tr>
                    <th>Expenses</th>
                    <td class="num">{{ $totals['count'] }}</td>
                </tr>
                <tr>
                    <th>Missing receipts</th>
                    <td class="num">
                        {{ $missing['count'] }}
                        @if ($missing['count'] > 0)
                            <span class="muted">({{ \App\Support\Money::format($missing['gross']) }} {{ $currency }})</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    <section class="card">
        <div class="card-head"><h2>By category</h2></div>

        @if ($categories->isEmpty())
            <p class="empty">No expenses in {{ $summary->label() }}.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="num">Entries</th>
                        <th class="num">Net</th>
                        <th class="num">VAT</th>
                        <th class="num">Gross</th>
                        <th class="num">Share of month</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td>
                                <span class="dot" style="background: {{ $category['colour'] }}"></span>
                                {{ $category['name'] }}
                            </td>
                            <td class="num">{{ $category['count'] }}</td>
                            <td class="num">{{ \App\Support\Money::format($category['net']) }}</td>
                            <td class="num">{{ \App\Support\Money::format($category['vat']) }}</td>
                            <td class="num strong">{{ \App\Support\Money::format($category['gross']) }}</td>
                            <td class="num">{{ $totals['gross'] > 0 ? round($category['gross'] / $totals['gross'] * 100, 1) : 0 }}%</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">Total</th>
                        <th class="num">{{ \App\Support\Money::format($totals['net']) }}</th>
                        <th class="num">{{ \App\Support\Money::format($totals['vat']) }}</th>
                        <th class="num">{{ \App\Support\Money::format($totals['gross']) }}</th>
                        <th class="num">100%</th>
                    </tr>
                </tfoot>
            </table>
        @endif
    </section>

    <section class="card">
        <div class="card-head"><h2>Every expense</h2></div>

        @if ($expenses->isEmpty())
            <p class="empty">Nothing to list.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Vendor</th>
                        <th>Category</th>
                        <th class="num">Net</th>
                        <th class="num">VAT</th>
                        <th class="num">Gross</th>
                        <th>Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($expenses as $expense)
                        <tr>
                            <td class="nowrap">{{ $expense->spent_on->format('j M') }}</td>
                            <td>
                                {{ $expense->vendor }}
                                @if ($expense->description)
                                    <div class="muted small">{{ $expense->description }}</div>
                                @endif
                            </td>
                            <td class="nowrap">{{ $expense->category->name }}</td>
                            <td class="num">{{ $expense->amount() }}</td>
                            <td class="num">{{ $expense->vat() }}</td>
                            <td class="num strong">{{ $expense->gross() }}</td>
                            <td>{{ $expense->hasReceipt() ? 'Yes' : 'Missing' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
