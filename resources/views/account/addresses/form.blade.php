@extends('layouts.public')

@php
    $editing = $address->exists;
@endphp

@section('title', ($editing ? 'Edit address' : 'Add address').' — SÉLOR')

@section('content')
<main id="main-content" class="section-space">
    <div class="site-container max-w-4xl">
        <p class="eyebrow text-olive">Account</p>
        <h1 class="display-heading mt-4 text-5xl leading-[0.95] sm:text-6xl">{{ $editing ? 'Edit address' : 'Add address' }}</h1>

        <div class="mt-8">
            @include('partials.account-nav')
        </div>

        <div class="mt-8">
            @include('partials.alerts')
        </div>

        <form
            class="max-w-2xl space-y-5"
            method="POST"
            action="{{ $editing ? route('account.addresses.update', $address) : route('account.addresses.store') }}"
            novalidate
        >
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="label">Label</label>
                    <input
                        class="form-input"
                        id="label"
                        name="label"
                        type="text"
                        value="{{ old('label', $address->label) }}"
                        maxlength="80"
                        placeholder="Home, office"
                        @error('label') aria-invalid="true" aria-describedby="label-error" @enderror
                    >
                    @error('label')
                        <p class="form-error" id="label-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="recipient_name">Recipient name</label>
                    <input
                        class="form-input"
                        id="recipient_name"
                        name="recipient_name"
                        type="text"
                        value="{{ old('recipient_name', $address->recipient_name) }}"
                        autocomplete="name"
                        maxlength="150"
                        required
                        @error('recipient_name') aria-invalid="true" aria-describedby="recipient-name-error" @enderror
                    >
                    @error('recipient_name')
                        <p class="form-error" id="recipient-name-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="phone">Phone</label>
                    <input
                        class="form-input"
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone', $address->phone) }}"
                        autocomplete="tel"
                        inputmode="tel"
                        maxlength="32"
                        required
                        @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
                    >
                    @error('phone')
                        <p class="form-error" id="phone-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="postal_code">Postal code</label>
                    <input
                        class="form-input"
                        id="postal_code"
                        name="postal_code"
                        type="text"
                        value="{{ old('postal_code', $address->postal_code) }}"
                        autocomplete="postal-code"
                        inputmode="numeric"
                        maxlength="5"
                        pattern="[0-9]{5}"
                        required
                        @error('postal_code') aria-invalid="true" aria-describedby="postal-code-error" @enderror
                    >
                    @error('postal_code')
                        <p class="form-error" id="postal-code-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="form-label" for="address_line">Address</label>
                <textarea
                    class="form-input"
                    id="address_line"
                    name="address_line"
                    rows="3"
                    maxlength="500"
                    autocomplete="street-address"
                    required
                    @error('address_line') aria-invalid="true" aria-describedby="address-line-error" @enderror
                >{{ old('address_line', $address->address_line) }}</textarea>
                @error('address_line')
                    <p class="form-error" id="address-line-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="province">Province</label>
                    <input
                        class="form-input"
                        id="province"
                        name="province"
                        type="text"
                        value="{{ old('province', $address->province) }}"
                        autocomplete="address-level1"
                        maxlength="120"
                        required
                        @error('province') aria-invalid="true" aria-describedby="province-error" @enderror
                    >
                    @error('province')
                        <p class="form-error" id="province-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="city">City or regency</label>
                    <input
                        class="form-input"
                        id="city"
                        name="city"
                        type="text"
                        value="{{ old('city', $address->city) }}"
                        autocomplete="address-level2"
                        maxlength="120"
                        required
                        @error('city') aria-invalid="true" aria-describedby="city-error" @enderror
                    >
                    @error('city')
                        <p class="form-error" id="city-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="district">District</label>
                    <input
                        class="form-input"
                        id="district"
                        name="district"
                        type="text"
                        value="{{ old('district', $address->district) }}"
                        autocomplete="address-level3"
                        maxlength="120"
                        required
                        @error('district') aria-invalid="true" aria-describedby="district-error" @enderror
                    >
                    @error('district')
                        <p class="form-error" id="district-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="form-label" for="subdistrict">Subdistrict</label>
                    <input
                        class="form-input"
                        id="subdistrict"
                        name="subdistrict"
                        type="text"
                        value="{{ old('subdistrict', $address->subdistrict) }}"
                        autocomplete="address-level4"
                        maxlength="120"
                        @error('subdistrict') aria-invalid="true" aria-describedby="subdistrict-error" @enderror
                    >
                    @error('subdistrict')
                        <p class="form-error" id="subdistrict-error">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="form-label" for="notes">Delivery note</label>
                <textarea
                    class="form-input"
                    id="notes"
                    name="notes"
                    rows="2"
                    maxlength="500"
                    @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror
                >{{ old('notes', $address->notes) }}</textarea>
                <p class="form-help">Optional. Do not include sensitive information.</p>
                @error('notes')
                    <p class="form-error" id="notes-error">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-start gap-3 text-xs leading-6">
                <input class="mt-1 h-4 w-4 shrink-0 accent-olive" name="is_default" type="checkbox" value="1" @checked(old('is_default', $address->is_default))>
                <span>Use as my default address. The first address is always set as default.</span>
            </label>

            <div class="flex flex-wrap items-center gap-3 border-t border-border pt-6">
                <button class="btn-primary" type="submit">{{ $editing ? 'Save address' : 'Add address' }}</button>
                <a class="btn-secondary" href="{{ route('account.addresses.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</main>
@endsection
