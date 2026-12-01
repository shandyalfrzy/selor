@extends('layouts.public')

@section('title', 'Contact SÉLOR')

@section('content')
<main id="main-content">
    <section class="bg-charcoal py-16 text-white sm:py-24 lg:py-32">
        <div class="site-container max-w-4xl" data-reveal>
            <h1 class="display-heading text-4xl sm:text-5xl lg:text-6xl">Contact SÉLOR</h1>
            <p class="mt-6 max-w-2xl text-base leading-7 text-white/70">
                Customer support contact details are not currently available to publish.
            </p>
        </div>
    </section>

    <section class="section-space">
        <div class="site-container grid gap-10 md:grid-cols-[0.8fr_1.2fr] md:gap-16">
            <h2 class="display-heading text-2xl sm:text-3xl" data-reveal>How to continue</h2>
            <div class="max-w-xl" data-reveal>
                <p class="text-sm leading-7 text-muted">
                    Browse the current collection for product information, or visit your customer account to manage your shopping details.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a class="btn-primary btn-slide btn-slide-primary" href="{{ route('catalog.index') }}">Browse products</a>
                    <a class="btn-secondary btn-slide btn-slide-secondary" href="{{ route('account.index') }}">Customer account</a>
                </div>
            </div>
        </div>
    </section>
</main>
@endsection
