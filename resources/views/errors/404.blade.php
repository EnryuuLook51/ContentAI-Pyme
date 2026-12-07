@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')
@section('title', 'No encontrado')
@section('content')
<div class="card"><h1>No encontrado</h1><p>El registro no existe o no pertenece a tu empresa.</p><a href="{{ url('/') }}" class="btn">Ir al panel</a></div>
@endsection
