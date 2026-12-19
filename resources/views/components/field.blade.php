@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'dot' => null])
@php($key = $dot ?? $name)
<div class="mb-3">
    @if ($label)
        <div class="tk-label">{{ $label }}@if ($required) <span class="text-danger">*</span>@endif</div>
    @endif
    <input type="{{ $type }}" name="{{ $name }}" value="{{ old($key, $value) }}"
           {{ $attributes->merge(['class' => 'form-control tk-input' . ($errors->has($key) ? ' is-invalid' : '')]) }}>
    @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
