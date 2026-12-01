@php
    $currentImage = asset('images/product-placeholder.svg');
    if ($product?->primaryImage) {
        $currentImage = \Illuminate\Support\Facades\Storage::disk($product->primaryImage->disk)->url($product->primaryImage->path);
    } elseif ($product?->image) {
        $currentImage = url('storage/'.$product->image);
    }
@endphp

<form class="rounded-sm border border-border bg-white p-5 sm:p-8" action="{{ $action }}" method="POST" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-x-8 gap-y-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <div class="space-y-5">
            <div>
                <label class="form-label" for="name">Product name <span class="text-danger">*</span></label>
                <input class="form-input" id="name" name="name" type="text" value="{{ old('name', $product?->name) }}" maxlength="150" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="form-error" id="name-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label" for="category_id">Category <span class="text-danger">*</span></label>
                <select class="form-input" id="category_id" name="category_id" required @error('category_id') aria-invalid="true" aria-describedby="category-id-error" @enderror>
                    <option value="">Choose a category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="form-error" id="category-id-error">{{ $message }}</p>@enderror
                @if ($categories->isEmpty())
                    <p class="mt-2 text-xs text-muted">Create a category before adding a product.</p>
                @endif
            </div>

            <div>
                <label class="form-label" for="description">Description <span class="text-danger">*</span></label>
                <textarea class="form-input" id="description" name="description" rows="5" required @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $product?->description) }}</textarea>
                @error('description')<p class="form-error" id="description-error">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="price">Price (IDR) <span class="text-danger">*</span></label>
                    <input class="form-input" id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $product?->price) }}" required @error('price') aria-invalid="true" aria-describedby="price-error" @enderror>
                    @error('price')<p class="form-error" id="price-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="status">Publication status <span class="text-danger">*</span></label>
                    <select class="form-input" id="status" name="status" required @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                        @foreach (['draft' => 'Draft', 'active' => 'Active', 'archived' => 'Archived'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $product?->status ?? 'active') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')<p class="form-error" id="status-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="size">Sizes <span class="text-danger">*</span></label>
                    <input class="form-input" id="size" name="size" type="text" value="{{ old('size', $product?->size) }}" maxlength="100" placeholder="S, M, L, XL" required @error('size') aria-invalid="true" aria-describedby="size-error" @enderror>
                    @error('size')<p class="form-error" id="size-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="color">Color <span class="text-danger">*</span></label>
                    <input class="form-input" id="color" name="color" type="text" value="{{ old('color', $product?->color) }}" maxlength="100" required @error('color') aria-invalid="true" aria-describedby="color-error" @enderror>
                    @error('color')<p class="form-error" id="color-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <label class="flex min-h-12 items-center gap-3 border-t border-border pt-4 text-sm">
                <input class="h-4 w-4 accent-olive" name="is_featured" type="checkbox" value="1" @checked(old('is_featured', $product?->is_featured ?? false))>
                <span>Mark as a selected piece</span>
            </label>
            @if ($product)
                <a class="inline-flex min-h-11 items-center text-xs underline decoration-border underline-offset-4 hover:text-olive" href="{{ route('admin.products.inventory.show', $product) }}">Manage stock and inventory history</a>
            @else
                <p class="border-t border-border pt-4 text-xs leading-5 text-muted">Each size becomes a sellable variant. Set its starting stock after creating the product.</p>
            @endif
        </div>

        <aside>
            @php
                $hasImageError = $errors->has('image') || $errors->has('images') || $errors->has('images.*');
            @endphp
            <p class="mb-2 text-xs font-medium">Primary image preview</p>
            <div class="aspect-[3/4] overflow-hidden rounded-sm bg-surface">
                <img class="h-full w-full object-cover" src="{{ $currentImage }}" alt="Product image preview" data-admin-image-preview onerror="this.onerror=null;this.src='{{ asset('images/product-placeholder.svg') }}'">
            </div>
            <label class="form-label mt-4" for="images">Upload image files</label>
            <input class="mt-2 block w-full text-xs text-muted file:mr-3 file:min-h-11 file:rounded-sm file:border-0 file:bg-charcoal file:px-4 file:text-xs file:font-medium file:text-white hover:file:bg-olive" id="images" name="images[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple data-admin-image-input @if ($hasImageError) aria-invalid="true" aria-describedby="images-error" @endif>
            <p class="mt-2 text-xs leading-5 text-muted">The first uploaded image becomes primary; existing images stay in the gallery. JPG, JPEG, PNG, or WEBP, up to 10 images at 2 MB each. Optional.</p>
            @if ($hasImageError)
                <div id="images-error">
                    @error('image')<p class="form-error">{{ $message }}</p>@enderror
                    @error('images')<p class="form-error">{{ $message }}</p>@enderror
                    @error('images.*')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            @endif
        </aside>
    </div>

    <div class="mt-8 flex flex-col-reverse gap-3 border-t border-border pt-6 sm:flex-row sm:justify-end">
        <a class="btn-secondary" href="{{ route('admin.products.index') }}">Cancel</a>
        <button class="btn-primary" type="submit" @disabled($categories->isEmpty())>{{ $submitLabel }}</button>
    </div>
</form>
