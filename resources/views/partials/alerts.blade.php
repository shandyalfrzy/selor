@if (session('status'))
    <div class="notice notice-success mb-6" role="status">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="notice notice-error mb-6" role="alert">
        <p class="text-xs font-medium">Please review the following:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
