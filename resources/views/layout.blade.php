<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Overview') · {{ config('app.name', 'Receiptbook') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
    <header class="topbar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">RB</span>
            <span>{{ config('app.name', 'Receiptbook') }}</span>
        </a>

        <nav class="nav">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}">Overview</a>
            <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'is-active' : '' }}">Expenses</a>
            <a href="{{ route('summary') }}" class="{{ request()->routeIs('summary') ? 'is-active' : '' }}">Month summary</a>
        </nav>

        <div class="topbar-right">
            <span class="who">{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-quiet btn-small">Sign out</button>
            </form>
        </div>
    </header>
@endauth

<main class="shell @guest shell-narrow @endguest">
    @if (session('status'))
        <div class="flash" role="status">{{ session('status') }}</div>
    @endif

    @yield('content')
</main>
</body>
</html>
