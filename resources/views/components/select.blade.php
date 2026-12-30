@props(['name', 'label', 'options', 'col' => 'col-12 col-md-6', 'model' => null, 'empty' => '– keine Angabe –', 'help' => null])
@php($model ??= 'm.'.$name)
<div class="{{ $col }}">
    <label for="f-{{ $name }}" class="form-label">{{ $label }}</label>
    <select id="f-{{ $name }}" class="form-select" x-model="{{ $model }}" :class="{'is-invalid': invalid('{{ $name }}')}" aria-describedby="e-{{ $name }}">
        @if($empty !== false)<option value="">{{ $empty }}</option>@endif
        <template x-for="o in {{ $options }}" :key="o.value"><option :value="o.value" x-text="o.label" :selected="o.value === {{ $model }}"></option></template>
    </select>
    <div id="e-{{ $name }}" class="invalid-feedback" x-text="error('{{ $name }}')"></div>
    @if($help)<div class="form-text">{{ $help }}</div>@endif
</div>
