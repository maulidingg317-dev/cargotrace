@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <h2 class="text-2xl font-semibold text-slate-900">Sign in to CargoTrace</h2>
    <p class="mt-1 text-sm text-slate-500">Use your account to view shipments or manage operations.</p>

    <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100 @error('email') border-red-400 @enderror"
                   placeholder="you@company.com">
            @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-100 @error('password') border-red-400 @enderror"
                   placeholder="••••••••">
            @error('password') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Remember me
        </label>

        <button type="submit"
                class="w-full rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2">
            Sign in
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        New customer?
        <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:text-brand-800">Create an account</a>
    </p>

    <div class="mt-8 rounded-xl border border-slate-200 bg-white p-4">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Demo accounts (password: <span class="font-mono normal-case">{{ config('cargotrace.demo_password', 'password') }}</span>)</p>
        <dl class="mt-2 space-y-1.5 text-xs text-slate-600">
            <div class="flex justify-between gap-3"><dt>Administrator</dt><dd class="font-mono">admin@cargotrace.test</dd></div>
            <div class="flex justify-between gap-3"><dt>Logistics operator</dt><dd class="font-mono">operator@cargotrace.test</dd></div>
            <div class="flex justify-between gap-3"><dt>Customer</dt><dd class="font-mono">customer@cargotrace.test</dd></div>
        </dl>
    </div>
@endsection