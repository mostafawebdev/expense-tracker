@extends('layout')

@section('title', $expense->exists ? 'Edit expense' : 'Add expense')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $expense->exists ? 'Edit expense' : 'Add expense' }}</h1>
            <p class="muted">
                @if ($expense->exists)
                    {{ $expense->vendor }} · recorded {{ $expense->created_at?->format('j M Y') }}
                @else
                    Amounts are stored to the cent, so the month summary always adds up.
                @endif
            </p>
        </div>
    </div>

    <form method="post"
          action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}"
          enctype="multipart/form-data"
          class="card form-card">
        @csrf
        @if ($expense->exists)
            @method('put')
        @endif

        <div class="form-grid">
            <label>
                <span>Date</span>
                <input type="date" name="spent_on" required
                       value="{{ old('spent_on', $expense->spent_on?->format('Y-m-d') ?? now()->toDateString()) }}">
                @error('spent_on') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Category</span>
                <select name="category_id" required>
                    <option value="">Choose one</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((int) old('category_id', $expense->category_id) === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label class="span-2">
                <span>Vendor</span>
                <input type="text" name="vendor" required maxlength="120"
                       value="{{ old('vendor', $expense->vendor) }}" placeholder="Paper & Co">
                @error('vendor') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label class="span-2">
                <span>What it was for <em class="muted">(optional)</em></span>
                <input type="text" name="description" maxlength="200"
                       value="{{ old('description', $expense->description) }}"
                       placeholder="A5 sketchbooks for the studio">
                @error('description') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Net amount ({{ config('app.currency', 'EGP') }})</span>
                <input type="text" name="amount" inputmode="decimal" required
                       value="{{ old('amount', $expense->exists ? \App\Support\Money::toDecimal($expense->amount_cents) : '') }}"
                       placeholder="250.00">
                @error('amount') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>VAT ({{ config('app.currency', 'EGP') }})</span>
                <input type="text" name="vat" inputmode="decimal"
                       value="{{ old('vat', $expense->exists && $expense->vat_cents ? \App\Support\Money::toDecimal($expense->vat_cents) : '') }}"
                       placeholder="35.00">
                @error('vat') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Paid with</span>
                <select name="payment_method" required>
                    @foreach (\App\Models\Expense::PAYMENT_METHODS as $method)
                        <option value="{{ $method }}" @selected(old('payment_method', $expense->payment_method) === $method)>
                            {{ ucfirst($method) }}
                        </option>
                    @endforeach
                </select>
                @error('payment_method') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Receipt <em class="muted">(PDF or image, 5 MB)</em></span>
                <input type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png,.webp">
                @error('receipt') <em class="field-error">{{ $message }}</em> @enderror
                @if ($expense->hasReceipt())
                    <em class="muted small">
                        Current: <a class="link" href="{{ route('expenses.receipt', $expense) }}">{{ $expense->receipt_name }}</a>.
                        Uploading a new file replaces it.
                    </em>
                @endif
            </label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ $expense->exists ? 'Save changes' : 'Save expense' }}</button>
            <a class="btn btn-quiet" href="{{ route('expenses.index', ['month' => $expense->spent_on?->format('Y-m')]) }}">Cancel</a>
        </div>
    </form>

    @if ($expense->exists)
        <form method="post" action="{{ route('expenses.destroy', $expense) }}" class="danger-zone"
              onsubmit="return confirm('Delete this expense and its receipt? This cannot be undone.');">
            @csrf
            @method('delete')
            <div>
                <strong>Delete this expense</strong>
                <p class="muted small">The record and the receipt file are removed together.</p>
            </div>
            <button type="submit" class="btn btn-danger">Delete</button>
        </form>
    @endif
@endsection
