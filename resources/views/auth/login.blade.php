@extends('layout')

@section('title', 'Sign in')

@section('content')
    <div class="auth-card">
        <h1>Receiptbook</h1>
        <p class="muted">A private ledger for freelance expenses. Sign in to continue.</p>

        <form method="post" action="{{ route('login') }}" class="stack">
            @csrf

            <label>
                <span>Email</span>
                <input type="email" name="email" value="{{ old('email', 'layla@studio.example') }}" required autofocus autocomplete="username">
                @error('email') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label>
                <span>Password</span>
                <input type="password" name="password" required autocomplete="current-password">
                @error('password') <em class="field-error">{{ $message }}</em> @enderror
            </label>

            <label class="checkline">
                <input type="checkbox" name="remember" value="1">
                <span>Keep me signed in on this device</span>
            </label>

            <button type="submit" class="btn btn-primary">Sign in</button>
        </form>

        <p class="demo-hint">
            The seeded demo account is <code>layla@studio.example</code> with the password
            <code>password</code>. Everything in the demo database is invented.
        </p>
    </div>
@endsection
