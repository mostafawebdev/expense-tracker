<form method="get" action="{{ request()->url() }}" class="month-picker">
    @foreach (request()->except(['month', 'page']) as $name => $value)
        @if (is_scalar($value) && filled($value))
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endif
    @endforeach

    <label class="sr-only" for="month">Month</label>
    <select name="month" id="month" onchange="this.form.submit()">
        @foreach ($months as $option)
            <option value="{{ $option }}" @selected($option === $current)>
                {{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $option.'-01')->format('F Y') }}
            </option>
        @endforeach
    </select>
    <noscript><button type="submit" class="btn btn-small">Go</button></noscript>
</form>
