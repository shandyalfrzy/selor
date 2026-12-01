@extends('layouts.public')

@section('title', 'Verify your email — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container grid gap-12 lg:grid-cols-[0.85fr_1.15fr] lg:gap-20">
        <div class="max-w-sm">
            <h1 class="display-heading text-3xl sm:text-4xl">Verify your email</h1>
            <p class="mt-5 text-sm leading-7 text-muted">
                Verification keeps your account secure and confirms that we can reach you.
            </p>
        </div>

        <div class="w-full max-w-md">
            @include('partials.alerts')

            <div class="rounded-sm border border-border bg-white p-5 sm:p-6">
                <p class="text-sm leading-7">
                    Before continuing, check your inbox for the verification link sent to
                    <span class="font-medium">{{ auth()->user()->email }}</span>.
                </p>

                <form class="mt-6" method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="btn-secondary" type="submit">Resend verification email</button>
                </form>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-border pt-4 text-xs">
                <a class="inline-flex min-h-11 items-center underline underline-offset-4 hover:text-olive" href="{{ route('account.index') }}">Back to account</a>

                <form method="POST" action="{{ route('customer.logout') }}">
                    @csrf
                    <button class="inline-flex min-h-11 items-center text-muted underline underline-offset-4 hover:text-olive" type="submit">Sign out</button>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection
