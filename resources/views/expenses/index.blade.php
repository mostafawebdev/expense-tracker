@extends('layout')

@section('title', 'Expenses')

@section('content')
    <div class="page-head">
        <div>
            <h1>Expenses</h1>
            <p class="muted">{{ $summary->label() }} · {{ $expenses->total() }} recorded</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-primary" href="{{ route('expenses.create') }}">Add expense</a>
        </div>
    </div>

    <form method="get" action="{{ route('expenses.index') }}" class="filters">
        <label>
            <span>Month</span>
            <select name="month" onchange="this.form.submit()">
                @foreach ($months as $option)
                    <option value="{{ $option }}" @selected($option === $summary->month)>
                        {{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $option.'-01')->format('F Y') }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>
            <span>Category</span>
            <select name="category" onchange="this.form.submit()">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($selectedCategory === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>

        @if ($selectedCategory)
            <a class="btn btn-quiet btn-small" href="{{ route('expenses.index', ['month' => $summary->month]) }}">Clear filter</a>
        @endif

        <noscript><button type="submit" class="btn btn-small">Apply</button></noscript>
    </form>

    <section class="card">
        @if ($expenses->isEmpty())
            <p class="empty">Nothing here. Add the first expense for {{ $summary->label() }}.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Vendor</th>
                        <th>Category</th>
                        <th>Paid with</th>
                        <th class="num">Net</th>
                        <th class="num">VAT</th>
                        <th class="num">Gross</th>
                        <th>Receipt</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($expenses as $expense)
                        <tr>
                            <td class="nowrap">{{ $expense->spent_on->format('j M Y') }}</td>
                            <td>
                                <strong>{{ $expense->vendor }}</strong>
                                @if ($expense->description)
                                    <div class="muted small">{{ $expense->description }}</div>
                                @endif
                            </td>
                            <td class="nowrap">
                                <span class="dot" style="background: {{ $expense->category->colour }}"></span>
                                {{ $expense->category->name }}
                            </td>
                            <td class="nowrap muted">{{ ucfirst($expense->payment_method) }}</td>
                            <td class="num">{{ $expense->amount() }}</td>
                            <td class="num">{{ $expense->vat() }}</td>
                            <td class="num strong">{{ $expense->gross() }}</td>
                            <td>
                                @if ($expense->hasReceipt())
                                    <a class="link" href="{{ route('expenses.receipt', $expense) }}">View</a>
                                @else
                                    <span class="tag tag-warn">Missing</span>
                                @endif
                            </td>
                            <td class="num nowrap">
                                <a class="link" href="{{ route('expenses.edit', $expense) }}">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4">Page total</th>
                        <th class="num">{{ \App\Support\Money::format($expenses->sum('amount_cents')) }}</th>
                        <th class="num">{{ \App\Support\Money::format($expenses->sum('vat_cents')) }}</th>
                        <th class="num">{{ \App\Support\Money::format($expenses->sum('amount_cents') + $expenses->sum('vat_cents')) }}</th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            </table>
        @endif
    </section>

    {{ $expenses->links() }}
@endsection
