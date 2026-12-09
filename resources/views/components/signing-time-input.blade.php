@props(['name', 'signatory', 'value' => null, 'inputClass' => ''])

<div {{ $attributes->class('min-w-0') }}>
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-gray-700">
        Date and time signed (PHT) for {{ $signatory }}
    </label>
    <input id="{{ $name }}" name="{{ $name }}" type="datetime-local"
           value="{{ old($name, $value?->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }} min-w-0"
           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
    <x-input-error id="{{ $name }}-error" :messages="$errors->get($name)" class="mt-2" />
</div>
