@props([
    'message' => null,
    'id' => null,
])

@if ($message)
    <p @if ($id) id="{{ $id }}" @endif class="mt-1 text-body-small text-danger" role="alert">
        {{ $message }}
    </p>
@endif