@props(['name', 'label', 'value' => null, 'type' => 'text', 'required' => false, 'hint' => null, 'attrs' => []])
@php($id = 'f_'.str_replace(['[', ']'], ['_', ''], $name))
<div @class(['field', 'invalid' => $errors->has($name)])>
    <label for="{{ $id }}">{{ $label }}@if ($required) <span class="required" title="required">*</span>@endif</label>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
               @if ($required) required @endif
               @error($name) aria-invalid="true" aria-describedby="{{ $id }}_error" @enderror
               {{ $attributes }}>
    @endif
    @if ($hint)
        <small class="hint">{{ $hint }}</small>
    @endif
    @error($name)
        <small class="error" id="{{ $id }}_error">{{ $message }}</small>
    @enderror
</div>
