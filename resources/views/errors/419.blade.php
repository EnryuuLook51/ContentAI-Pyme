@extends('layouts.guest')
@section('title', 'Sesión expirada')
@section('content')
<div class="card"><h1>Tu sesión expiró</h1><p>Por seguridad, vuelve a cargar la página e intenta de nuevo. No se reenvió ninguna solicitud.</p><a href="{{ url('/') }}" class="btn">Volver a iniciar</a></div>
@endsection
