@extends('layouts.public')

@section('title', 'Contact SÉLOR')

@section('content')
<main id="main-content">
    <section class="bg-charcoal py-16 text-white sm:py-24 lg:py-32">
        <div class="site-container max-w-4xl" data-reveal>
            <h1 class="display-heading text-4xl sm:text-5xl lg:text-6xl">Contact SÉLOR</h1>
            <p class="mt-6 max-w-2xl text-base leading-7 text-white/70">
                Reach our team directly by email or WhatsApp for order and product inquiries.
            </p>
        </div>
    </section>

    <section class="section-space">
        <div class="site-container grid gap-10 md:grid-cols-[0.8fr_1.2fr] md:gap-16">
            <h2 class="display-heading text-2xl sm:text-3xl" data-reveal>Direct channels</h2>
            <div class="max-w-xl" data-reveal>
                <dl class="divide-y divide-border border-y border-border">
                    <div class="flex flex-col gap-2 py-5 sm:flex-row sm:items-center sm:justify-between sm:gap-6">
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted">Email</dt>
                        <dd class="text-sm font-medium">
                            <a class="underline underline-offset-4 transition-colors hover:text-olive" href="mailto:admin_selor@gmail.com">admin_selor@gmail.com</a>
                        </dd>
                    </div>
                    <div class="flex flex-col gap-2 py-5 sm:flex-row sm:items-center sm:justify-between sm:gap-6">
                        <dt class="text-xs font-medium uppercase tracking-wider text-muted">WhatsApp</dt>
                        <dd class="text-sm font-medium">
                            <a class="underline underline-offset-4 transition-colors hover:text-olive" href="https://wa.me/6285212345678" target="_blank" rel="noopener noreferrer">+62 852 1234 5678</a>
                        </dd>
                    </div>
                </dl>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a class="btn-primary btn-slide btn-slide-primary" href="{{ route('catalog.index') }}">Browse products</a>
                    <a class="btn-secondary btn-slide btn-slide-secondary" href="{{ route('account.index') }}">Customer account</a>
                </div>
            </div>
        </div>
    </section>
</main>
@endsection
