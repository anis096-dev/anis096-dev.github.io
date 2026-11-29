@extends('layouts.app')

@section('title', 'Verify email — Portfolio CMS')
@section('description', 'Verify your email address to access the portfolio CMS.')

@section('content')
    <section class="mx-auto max-w-xl px-5 py-20 sm:px-8">
        <div class="rounded-3xl border border-zinc-200 bg-white p-8 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-semibold uppercase tracking-widest text-teal-700 dark:text-teal-300">One more step</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">Verify your email address</h1>
            <p class="mt-3 text-sm leading-7 text-zinc-600 dark:text-zinc-300">The admin area requires a verified email address. Check your inbox for the verification link we sent you.</p>

            @if (session('status'))
                <div class="mt-5 rounded-lg bg-teal-50 px-4 py-3 text-sm text-teal-800 dark:bg-teal-500/10 dark:text-teal-200" role="status">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('verification.send') }}" class="mt-7">
                @csrf
                <button type="submit" class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Resend verification email</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="rounded-xl px-5 py-2.5 text-sm font-semibold text-zinc-600 hover:text-teal-700 dark:text-zinc-300">Log out</button>
            </form>
        </div>
    </section>
@endsection
