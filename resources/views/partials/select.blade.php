{{-- Selector. Parámetros: name, label, options (valor => texto), value, required, placeholder, hint --}}
@php
    $id = 'f_'.str_replace('.', '_', $name);
    $current = (string) old($name, $value ?? '');
@endphp
<div class="field">
    <label for="{{ $id }}" @class(['req' => $required ?? false])>{{ $label }}</label>
    <select id="{{ $id }}" name="{{ $name }}" @class(['is-invalid' => $errors->has($name)]) @if($required ?? false) required @endif>
        @if (isset($placeholder))<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $k => $text)
            <option value="{{ $k }}" @selected($current === (string) $k)>{{ $text }}</option>
        @endforeach
    </select>
    @if (isset($hint))<div class="hint">{{ $hint }}</div>@endif
    @error($name)<div class="field-error">{{ $message }}</div>@enderror
</div>
