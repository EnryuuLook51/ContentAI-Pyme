@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', 'Acceso denegado')
@section('content')
<div class="card"><h1>Acceso denegado</h1><p>{{ $exception->getMessage() ?: 'No tienes permiso para acceder a esta sección.' }}</p><a href="{{ url('/') }}" class="btn">Ir al panel</a></div>
@endsection
