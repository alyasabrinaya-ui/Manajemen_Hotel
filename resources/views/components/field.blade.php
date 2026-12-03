@props(['name', 'label', 'type' => 'text', 'value' => null])
@php($labelId = 'field-'.\Illuminate\Support\Str::ulid())
<label class="field">
    <span id="{{ $labelId }}">{{ $label }}</span>
    @if ($type === 'textarea')
        <textarea aria-labelledby="{{ $labelId }}" name="{{ $name }}" {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @elseif ($type === 'select')
        <select aria-labelledby="{{ $labelId }}" name="{{ $name }}" {{ $attributes }}>{{ $slot }}</select>
    @else
        <input aria-labelledby="{{ $labelId }}" type="{{ $type }}" name="{{ $name }}" {{ $attributes }}
            @if (! in_array($type, ['password', 'file'], true)) value="{{ old($name, $value) }}" @endif>
    @endif
    @error($name)<small class="field-error">{{ $message }}</small>@enderror
</label>
