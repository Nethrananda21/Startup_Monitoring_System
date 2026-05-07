@extends('layouts.app')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-slate-950 px-4">
    <div class="w-full max-w-md rounded-lg bg-white p-8 shadow-xl">
        <div class="mb-6">
            <div class="text-sm font-semibold uppercase tracking-wide text-slate-500">Official Access</div>
            <h1 class="mt-1 text-2xl font-bold text-slate-950">{{ config('app.name') }}</h1>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Email</span>
                <input name="email" type="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 focus:border-slate-900 focus:outline-none">
            </label>
            <label class="block">
                <span class="text-sm font-medium text-slate-700">Password</span>
                <input name="password" type="password" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 focus:border-slate-900 focus:outline-none">
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input name="remember" type="checkbox" value="1" class="rounded border-slate-300">
                Remember this device
            </label>

            @if ($errors->any())
                <div class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <button class="inline-flex w-full items-center justify-center gap-2 rounded-md bg-slate-950 px-4 py-2 font-semibold text-white hover:bg-slate-800">
                <i data-lucide="shield-check" class="h-4 w-4"></i>
                Sign in
            </button>
        </form>
    </div>
</div>
@endsection
