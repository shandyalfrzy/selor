<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <title>Sign in — SÉLOR Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-charcoal">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <main id="main-content" class="grid min-h-screen lg:grid-cols-[1fr_1fr]">
        <section class="relative hidden min-h-screen overflow-hidden bg-surface lg:block">
            <img class="absolute inset-0 h-full w-full object-cover" src="{{ asset('images/Model%20Selor.jpg') }}" alt="">
            <div class="absolute inset-x-0 bottom-0 bg-charcoal/85 p-8 text-white sm:p-10">
                <p class="text-sm text-white/80">SÉLOR administration</p>
                <p class="mt-3 max-w-md font-display text-3xl leading-tight sm:text-4xl">Manage products and store operations.</p>
            </div>
        </section>

        <section class="flex min-h-screen flex-col px-5 py-6 sm:px-8 lg:px-12">
            <a class="flex h-12 w-24 items-center" href="{{ route('home') }}" aria-label="SÉLOR home">
                <img class="max-h-full w-full object-contain" src="{{ asset('images/S%C3%A9lor%20Logo.png') }}" alt="SÉLOR" width="1536" height="1024">
            </a>

            <div class="my-auto w-full max-w-md self-center py-12">
                <h1 class="font-display text-3xl leading-tight sm:text-4xl">Welcome back</h1>
                <p class="mt-4 text-sm leading-6 text-muted">Sign in to manage products and collections.</p>

                @if ($errors->any())
                    <div class="notice notice-error mt-6 text-danger" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form class="mt-8 space-y-5" action="{{ route('admin.login.store') }}" method="POST">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium" for="email">Email address</label>
                        <input
                            class="form-input"
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="username"
                            required
                            autofocus
                            aria-describedby="@error('email') email-error @enderror"
                        >
                        @error('email')
                            <p class="mt-2 text-xs text-danger" id="email-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium" for="password">Password</label>
                        <input
                            class="form-input"
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            aria-describedby="@error('password') password-error @enderror"
                        >
                        @error('password')
                            <p class="mt-2 text-xs text-danger" id="password-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button class="btn-primary mt-2 w-full" type="submit">
                        Sign in
                    </button>
                </form>
            </div>

            <p class="text-xs text-muted">SÉLOR — Defined by Simplicity.</p>
        </section>
    </main>
</body>
</html>
