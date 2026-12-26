@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', 'Demasiadas solicitudes')
@section('content')
<div class="card"><h1>Demasiadas solicitudes</h1><p>Alcanzaste el límite de solicitudes. Espera un momento e inténtalo de nuevo; la cuenta de prueba tiene además un límite por día.</p><a href="{{ url()->previous() }}" class="btn">Volver</a></div>
@endsection
