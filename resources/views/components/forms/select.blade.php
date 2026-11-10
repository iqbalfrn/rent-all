@props([
    'name',
    'label',
    'value' => null,
    'required' => false,
    'placeholder' => 'Select an option',
    'options' => [],
    'hint' => null,
    'error' => null,
])

@php
    $selectId = $attributes->get('id', $name);
    $selectedValue = old($name, $value);
    $errorMessage = $error ?? $errors->first($name);
    $errorId = $selectId.'-error';
    $hintId = $selectId.'-hint';
    $describedBy = implode(' ', array_filter([$errorMessage ? $errorId : null, $hint ? $hintId : null]));
@endphp

<div>
    <div class="relative">
        <select
            {{ $attributes->except('id')->class(['peer block min-h-14 w-full appearance-none rounded-md border border-border bg-surface px-3 pb-2 pt-5 text-body text-primary-text focus:border-brand-700 focus:outline-none']) }}
            id="{{ $selectId }}"
            name="{{ $name }}"
            @required($required)
            @if ($errorMessage) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            x-on:blur="$el.reportValidity()"
        >
            <option value="" disabled @selected($selectedValue === null || $selectedValue === '')>{{ $placeholder }}</option>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}" @selected((string) $selectedValue === (string) $optionValue)>{{ $optionLabel }}</option>
            @endforeach
            {{ $slot }}
        </select>
        <label for="{{ $selectId }}" class="pointer-events-none absolute left-3 top-1 text-caption text-secondary-text peer-focus:text-brand-700">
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