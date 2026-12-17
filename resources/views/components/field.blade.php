@props([
    'name',
    'label',
    'bag' => 'default',
    'type' => 'text',
    'as' => 'input',
    'value' => null,
    'hint' => null,
    'dark' => false,
])

{{--
    One labelled form control with its validation message.
    - old() input is restored after a failed submit.
    - The error is tied to the control with aria-describedby / aria-invalid.
    - For as="select" the <option>s are the slot.
--}}
@php
    $id = $bag.'-'.$name;
    $error = $errors->getBag($bag)->first($name);
    $classes = 'ff-input'.($dark ? ' ff-input--dark' : '');
    $describedBy = trim(($error ? $id.'-error ' : '').($hint ? $id.'-hint' : ''));
@endphp

<div class="ff-field">
    <label for="{{ $id }}" class="ff-label">{{ $label }}</label>

    @if ($as === 'select')
        <select id="{{ $id }}" name="{{ $name }}" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</select>
    @elseif ($as === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => $classes]) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" @if ($error) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif {{ $attributes->merge(['class' => $classes]) }}>
    @endif

    @if ($hint)
        <p class="ff-hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif

    @if ($error)
        <p class="ff-error" id="{{ $id }}-error" data-server-error>{{ $error }}</p>
    @endif
</div>
