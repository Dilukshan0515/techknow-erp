@props(['name', 'label' => null, 'required' => false, 'dot' => null])
@php($key = $dot ?? $name)
<div class="mb-3">
    @if ($label)
        <div class="tk-label">{{ $label }}@if ($required) <span class="text-danger">*</span>@endif</div>
    @endif
    <select name="{{ $name }}" {{ $required ? 'required' : '' }}
            {{ $attributes->merge(['class' => 'form-select tk-input' . ($errors->has($key) ? ' is-invalid' : '')]) }}>
        {{ $slot }}
    </select>
    @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
