@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', 'Demasiadas solicitudes')
@section('content')
<div class="card"><h1>Demasiadas solicitudes</h1><p>Alcanzaste el límite de solicitudes por minuto. Espera un momento e inténtalo de nuevo.</p><a href="{{ url()->previous() }}" class="btn">Volver</a></div>
@endsection
