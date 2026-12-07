{{-- Campo de formulario con etiqueta, valor anterior y error de validación.
     Parámetros: name (notación de puntos), label, value, type (text|textarea|email|url|date|password|number), required, hint, rows, placeholder --}}
@php
    $type = $type ?? 'text';
    $htmlName = preg_replace('/\.([^.]+)/', '[$1]', $name);
    $id = 'f_'.str_replace('.', '_', $name);
    $val = $type === 'password' ? '' : old($name, $value ?? '');
    $hasError = $errors->has($name);
@endphp
<div class="field">
    <label for="{{ $id }}" @class(['req' => $required ?? false])>{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $htmlName }}" rows="{{ $rows ?? 3 }}" @class(['is-invalid' => $hasError])
            @if($required ?? false) required @endif @if(isset($placeholder)) placeholder="{{ $placeholder }}" @endif
            @if($hasError) aria-invalid="true" aria-describedby="{{ $id }}_err" @endif>{{ $val }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $htmlName }}" value="{{ $val }}" @class(['is-invalid' => $hasError])
            @if($required ?? false) required @endif @if(isset($placeholder)) placeholder="{{ $placeholder }}" @endif
            @if(isset($max)) maxlength="{{ $max }}" @endif
            @if($hasError) aria-invalid="true" aria-describedby="{{ $id }}_err" @endif>
    @endif
    @if (isset($hint))<div class="hint">{{ $hint }}</div>@endif
    @error($name)<div class="field-error" id="{{ $id }}_err">{{ $message }}</div>@enderror
</div>
