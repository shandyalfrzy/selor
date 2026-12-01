@extends('layouts.public')

@section('title', 'About SÉLOR — Defined by Simplicity')

@section('content')
<main id="main-content">
    <section class="bg-charcoal py-16 text-white sm:py-24 lg:py-32">
        <div class="site-container grid gap-10 md:grid-cols-[1.1fr_0.9fr] md:items-end" data-reveal>
            <div>
                <h1 class="display-heading max-w-3xl text-4xl leading-tight sm:text-5xl lg:text-6xl">Defined by Simplicity.</h1>
                <p class="mt-6 max-w-xl text-base leading-7 text-white/70">
                    Contemporary unisex clothing shaped by clean lines and considered details.
                </p>
            </div>
            <p class="display-heading max-w-lg text-2xl leading-snug text-white/55 md:justify-self-end sm:text-3xl">
                A modern, minimal point of view for everyday wear.
            </p>
        </div>
    </section>

    <section class="section-space">
        <div class="site-container grid gap-10 md:grid-cols-[0.7fr_1.3fr] md:gap-16">
            <h2 class="display-heading max-w-sm text-2xl sm:text-3xl" data-reveal>The SÉLOR approach</h2>
            <div class="max-w-2xl space-y-6 text-sm leading-7 text-muted" data-reveal>
                <p>
                    SÉLOR creates contemporary unisex clothing with clean lines and considered details for everyday wear.
                </p>
                <p>
                    Our collections bring together practical wardrobe pieces and a modern, minimal point of view.
                </p>
                <a class="btn-secondary btn-slide btn-slide-secondary mt-2" href="{{ route('catalog.index') }}">Explore current pieces</a>
            </div>
        </div>
    </section>

    <section class="border-y border-border bg-surface py-12 sm:py-16">
        <div class="site-container grid gap-8 sm:grid-cols-3" data-reveal-group>
            <div class="border-t border-border-strong pt-5" data-reveal-item>
                <h2 class="display-heading text-xl">Clean lines</h2>
                <p class="mt-3 text-sm leading-6 text-muted">A minimal visual language across contemporary unisex pieces.</p>
            </div>
            <div class="border-t border-border-strong pt-5" data-reveal-item>
                <h2 class="display-heading text-xl">Considered details</h2>
                <p class="mt-3 text-sm leading-6 text-muted">Details are part of the design, not decoration.</p>
            </div>
            <div class="border-t border-border-strong pt-5" data-reveal-item>
                <h2 class="display-heading text-xl">Everyday wear</h2>
                <p class="mt-3 text-sm leading-6 text-muted">Practical wardrobe pieces with a modern point of view.</p>
            </div>
        </div>
    </section>

    <section class="section-space">
        <div class="site-container flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between" data-reveal>
            <div>
                <h2 class="display-heading text-3xl sm:text-4xl">Explore SÉLOR</h2>
                <p class="mt-3 max-w-lg text-sm leading-6 text-muted">Browse current products and their available sizes.</p>
            </div>
            <a class="btn-primary btn-slide btn-slide-primary" href="{{ route('catalog.index') }}">Shop the collection</a>
        </div>
    </section>
</main>
@endsection
