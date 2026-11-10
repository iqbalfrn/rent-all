@props([
    'name',
    'label',
    'value' => null,
    'required' => false,
    'rows' => 4,
    'hint' => null,
    'error' => null,
])

@php
    $textareaId = $attributes->get('id', $name);
    $errorMessage = $error ?? $errors->first($name);
    $errorId = $textareaId.'-error';
    $hintId = $textareaId.'-hint';
    $describedBy = implode(' ', array_filter([$errorMessage ? $errorId : null, $hint ? $hintId : null]));
@endphp

<div>
    <div class="relative">
        <textarea
            {{ $attributes->except('id')->class(['peer block min-h-28 w-full resize-y rounded-md border border-border bg-surface px-3 pb-3 pt-6 text-body text-primary-text placeholder:text-transparent focus:border-brand-700 focus:outline-none']) }}
            id="{{ $textareaId }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            placeholder=" "
            @required($required)
            @if ($errorMessage) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            x-on:blur="$el.reportValidity()"
        >{{ old($name, $value ?? $slot) }}</textarea>
        <label for="{{ $textareaId }}" class="pointer-events-none absolute left-3 top-1 text-caption text-secondary-text peer-placeholder-shown:top-4 peer-placeholder-shown:text-body-small peer-focus:top-1 peer-focus:text-caption peer-focus:text-brand-700">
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