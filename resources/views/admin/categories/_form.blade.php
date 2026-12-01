<form class="max-w-3xl rounded-sm border border-border bg-white p-5 sm:p-8" action="{{ $action }}" method="POST">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="space-y-5">
        <div>
            <label class="form-label" for="name">Category name <span class="text-danger">*</span></label>
            <input class="form-input" id="name" name="name" type="text" value="{{ old('name', $category?->name) }}" maxlength="100" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')<p class="form-error" id="name-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="form-label" for="slug">Slug <span class="text-danger">*</span></label>
            <input class="form-input" id="slug" name="slug" type="text" value="{{ old('slug', $category?->slug) }}" maxlength="120" required @error('slug') aria-invalid="true" aria-describedby="slug-error" @enderror>
            <p class="mt-2 text-xs text-muted">Use lowercase words separated by hyphens.</p>
            @error('slug')<p class="form-error" id="slug-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="form-label" for="description">Description</label>
            <textarea class="form-input" id="description" name="description" rows="4" @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $category?->description) }}</textarea>
            @error('description')<p class="form-error" id="description-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="form-label" for="sort_order">Display order</label>
                <input class="form-input" id="sort_order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $category?->sort_order ?? 0) }}" @error('sort_order') aria-invalid="true" aria-describedby="sort-order-error" @enderror>
                @error('sort_order')<p class="form-error" id="sort-order-error">{{ $message }}</p>@enderror
            </div>
            <label class="flex min-h-12 items-center gap-3 border-b border-border text-sm sm:mt-5">
                <input name="is_active" type="hidden" value="0">
                <input class="h-4 w-4 accent-olive" name="is_active" type="checkbox" value="1" @checked(old('is_active', $category?->is_active ?? true))>
                <span>Show this collection in the storefront</span>
            </label>
        </div>
    </div>

    <div class="mt-8 flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
        <a class="btn-secondary" href="{{ route('admin.categories.index') }}">Cancel</a>
        <button class="btn-primary" type="submit">{{ $submitLabel }}</button>
    </div>
</form>
