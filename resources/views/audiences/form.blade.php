@extends('layouts.app')
@section('title', $audience->exists ? 'Editar público' : 'Nuevo público')
@section('content')
<div class="page-head"><div>
    <a href="{{ route('audiences.index') }}" class="back-link">← Públicos objetivo</a>
    <h1>{{ $audience->exists ? 'Editar público objetivo' : 'Nuevo público objetivo' }}</h1>
    <p class="muted">Describe a quién le hablas: cuanto más concreto, más preciso será el contenido que genere la IA.</p>
</div></div>
<form method="POST" action="{{ $audience->exists ? route('audiences.update', $audience) : route('audiences.store') }}" class="card" novalidate>
    @csrf @if($audience->exists) @method('PUT') @endif
    <div class="grid grid-2">
        @include('partials.field', ['name' => 'segment_name', 'label' => 'Nombre del segmento', 'value' => $audience->segment_name, 'required' => true, 'placeholder' => 'Pequeños negocios de la zona'])
        @include('partials.select', ['name' => 'customer_type', 'label' => 'Tipo de cliente', 'options' => \App\Models\TargetAudience::CUSTOMER_TYPES, 'value' => $audience->customer_type, 'required' => true])
    </div>
    @include('partials.field', ['name' => 'demographic_profile', 'label' => 'Perfil del público', 'type' => 'textarea', 'value' => $audience->demographic_profile, 'required' => true, 'hint' => 'Edad, ubicación, ocupación o tamaño de la empresa cliente.'])
    @include('partials.field', ['name' => 'needs_and_pain_points', 'label' => 'Necesidades y problemas', 'type' => 'textarea', 'value' => $audience->needs_and_pain_points, 'required' => true])
    @include('partials.field', ['name' => 'buying_motivations', 'label' => 'Motivaciones de compra', 'type' => 'textarea', 'value' => $audience->buying_motivations, 'hint' => 'Precio, rapidez, garantía, asesoría…'])
    <div class="actions">
        <button type="submit" class="btn" data-loading="Guardando…">Guardar</button>
        <a href="{{ route('audiences.index') }}" class="btn btn-outline">Cancelar</a>
    </div>
</form>
@endsection
