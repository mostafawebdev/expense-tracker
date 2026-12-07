@extends('layout')

@section('title', 'Overview')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $summary->label() }}</h1>
            <p class="muted">
                {{ $totals['count'] }} {{ \Illuminate\Support\Str::plural('expense', $totals['count']) }}
                from {{ $summary->startsOn()->format('j M') }} to {{ $summary->endsOn()->format('j M Y') }}.
            </p>
        </div>
        <div class="page-actions">
            @include('partials.month-picker', ['months' => $months, 'current' => $summary->month])
            <a class="btn btn-primary" href="{{ route('expenses.create') }}">Add expense</a>
        </div>
    </div>

    <section class="stats">
        <div class="stat">
            <span class="stat-label">Net</span>
            <strong class="stat-value">{{ \App\Support\Money::format($totals['net']) }}</strong>
            <span class="stat-note">{{ config('app.currency', 'EGP') }} before VAT</span>
        </div>
        <div class="stat">
            <span class="stat-label">VAT</span>
            <strong class="stat-value">{{ \App\Support\Money::format($totals['vat']) }}</strong>
            <span class="stat-note">reclaimable this month</span>
        </div>
        <div class="stat stat-accent">
            <span class="stat-label">Gross</span>
            <strong class="stat-value">{{ \App\Support\Money::format($totals['gross']) }}</strong>
            <span class="stat-note">what actually left the account</span>
        </div>
        <div class="stat">
            <span class="stat-label">Average</span>
            <strong class="stat-value">
                {{ \App\Support\Money::format($totals['count'] > 0 ? intdiv($totals['gross'], $totals['count']) : 0) }}
            </strong>
            <span class="stat-note">per expense</span>
        </div>
    </section>

    <div class="split">
        <section class="card">
            <div class="card-head">
                <h2>Where it went</h2>
                <a class="link" href="{{ route('summary', ['month' => $summary->month]) }}">Full summary</a>
            </div>

            @if ($categories->isEmpty())
                <p class="empty">Nothing recorded for {{ $summary->label() }} yet.</p>
            @else
                <table class="table table-tight">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="num">Entries</th>
                            <th class="num">Net</th>
                            <th class="num">Gross</th>
                            <th class="share-col">Share</th>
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
                                <td class="num strong">{{ \App\Support\Money::format($category['gross']) }}</td>
                                <td class="share-col">
                                    <span class="bar"><span style="width: {{ $totals['gross'] > 0 ? round($category['gross'] / $totals['gross'] * 100) : 0 }}%; background: {{ $category['colour'] }}"></span></span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="card">
            <div class="card-head">
                <h2>Paperwork</h2>
            </div>

            @if ($missing['count'] === 0)
                <p class="good">Every expense this month has a receipt attached.</p>
            @else
                <p class="callout callout-warn">
                    <strong>{{ $missing['count'] }} {{ \Illuminate\Support\Str::plural('expense', $missing['count']) }}</strong>
                    worth {{ \App\Support\Money::format($missing['gross']) }} {{ config('app.currency', 'EGP') }}
                    still have no receipt. Your accountant will ask.
                </p>
                <a class="btn btn-small" href="{{ route('expenses.index', ['month' => $summary->month]) }}">Review them</a>
            @endif

            <div class="card-head card-head-spaced">
                <h2>Export</h2>
            </div>
            <p class="muted small">
                One CSV for the accountant: a row per expense, a totals row, and amounts as plain
                decimals so the spreadsheet reads them as numbers.
            </p>
            <a class="btn btn-small" href="{{ route('summary.export', ['month' => $summary->month]) }}">Download {{ $summary->month }}.csv</a>
        </section>
    </div>

    <section class="card">
        <div class="card-head">
            <h2>Latest entries</h2>
            <a class="link" href="{{ route('expenses.index', ['month' => $summary->month]) }}">All expenses</a>
        </div>

        @if ($recent->isEmpty())
            <p class="empty">No expenses recorded for {{ $summary->label() }}.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Vendor</th>
                        <th>Category</th>
                        <th class="num">Gross</th>
                        <th>Receipt</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recent as $expense)
                        <tr>
                            <td class="nowrap">{{ $expense->spent_on->format('j M') }}</td>
                            <td>
                                <strong>{{ $expense->vendor }}</strong>
                                @if ($expense->description)
                                    <div class="muted small">{{ $expense->description }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="dot" style="background: {{ $expense->category->colour }}"></span>
                                {{ $expense->category->name }}
                            </td>
                            <td class="num strong">{{ $expense->gross() }}</td>
                            <td>
                                @if ($expense->hasReceipt())
                                    <a class="link" href="{{ route('expenses.receipt', $expense) }}">View</a>
                                @else
                                    <span class="tag tag-warn">Missing</span>
                                @endif
                            </td>
                            <td class="num"><a class="link" href="{{ route('expenses.edit', $expense) }}">Edit</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
