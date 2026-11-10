@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'hint' => null,
    'error' => null,
])

@php
    $inputId = $attributes->get('id', $name);
    $errorMessage = $error ?? $errors->first($name);
    $errorId = $inputId.'-error';
    $hintId = $inputId.'-hint';
    $describedBy = implode(' ', array_filter([$errorMessage ? $errorId : null, $hint ? $hintId : null]));
@endphp

<div>
    <div class="relative">
        <input
            {{ $attributes->except('id')->class(['peer block min-h-14 w-full rounded-md border border-border bg-surface px-3 pb-2 pt-5 text-body text-primary-text placeholder:text-transparent focus:border-brand-700 focus:outline-none']) }}
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            placeholder=" "
            @required($required)
            @if ($errorMessage) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            x-on:blur="$el.reportValidity()"
        >
        <label for="{{ $inputId }}" class="pointer-events-none absolute left-3 top-1 text-caption text-secondary-text peer-placeholder-shown:top-1/2 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:text-body-small peer-focus:top-1 peer-focus:translate-y-0 peer-focus:text-caption peer-focus:text-brand-700">
            {{ $label }}
            @if ($required)
                <span aria-hidden="true" class="text-danger">*</span><span class="sr-only">(required)</span>
            @endif
        </label>
    </div>

    <x-forms.error :message="$errorMessage" :id="$errorId" />

    @if ($hint)
        <p id="{{ $hintId }}" class="mt-1 text-body-small text-muted-text">{{ $hint }}</p>
    @endif
</div>