@foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'error', 'info' => 'info'] as $key => $type)
    @if (session($key))
        <div class="alert alert-{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}">{{ session($key) }}</div>
    @endif
@endforeach
@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <strong>Revisa los datos del formulario:</strong>
        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
