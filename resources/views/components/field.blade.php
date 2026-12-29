@props(['name', 'label', 'type' => 'text', 'col' => 'col-12 col-md-6', 'model' => null, 'help' => null, 'inputmode' => null, 'autocomplete' => null, 'max' => null, 'change' => null, 'required' => false])
@php($model ??= 'm.'.$name)
<div class="{{ $col }}">
    <label for="f-{{ $name }}" class="form-label">{{ $label }}@if($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    @if($type === 'textarea')
        <textarea id="f-{{ $name }}" class="form-control" rows="5" x-model="{{ $model }}" :class="{'is-invalid': invalid('{{ $name }}')}"
            :aria-invalid="invalid('{{ $name }}')" aria-describedby="e-{{ $name }}"></textarea>
    @else
        <input id="f-{{ $name }}" type="{{ $type }}" class="form-control" x-model="{{ $model }}"
            :class="{'is-invalid': invalid('{{ $name }}')}" :aria-invalid="invalid('{{ $name }}')" aria-describedby="e-{{ $name }}"
            @if($inputmode) inputmode="{{ $inputmode }}" @endif @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if($max) :max="{{ $max }}" @endif @if($change) @change="{{ $change }}" @endif @if($required) required @endif>
    @endif
    <div id="e-{{ $name }}" class="invalid-feedback" x-text="error('{{ $name }}')"></div>
    @if($help)<div class="form-text">{{ $help }}</div>@endif
</div>
