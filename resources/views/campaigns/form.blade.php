@extends('layouts.app')
@section('title', $campaign->exists ? 'Editar campaña' : 'Nueva campaña')
@section('content')
<div class="page-head"><div>
    <a href="{{ route('campaigns.index') }}" class="back-link">← Campañas</a>
    <h1>{{ $campaign->exists ? 'Editar campaña' : 'Nueva campaña' }}</h1>
    <p class="muted">Agrupa publicaciones bajo un objetivo y un mensaje clave; podrás elegirla al crear una publicación.</p>
</div></div>
<form method="POST" action="{{ $campaign->exists ? route('campaigns.update', $campaign) : route('campaigns.store') }}" class="card" novalidate>
    @csrf @if($campaign->exists) @method('PUT') @endif
    <div class="grid grid-2">
        @include('partials.field', ['name' => 'name', 'label' => 'Nombre', 'value' => $campaign->name, 'required' => true])
        @include('partials.field', ['name' => 'objective', 'label' => 'Objetivo comercial', 'value' => $campaign->objective, 'required' => true, 'placeholder' => 'Captar consultas, lanzar un producto, fidelizar…'])
    </div>
    @include('partials.field', ['name' => 'key_message', 'label' => 'Mensaje clave', 'type' => 'textarea', 'value' => $campaign->key_message, 'required' => true])
    <div class="grid grid-2">
        @include('partials.select', ['name' => 'target_audience_id', 'label' => 'Público objetivo', 'options' => $audiences->pluck('segment_name', 'id'), 'value' => $campaign->target_audience_id, 'placeholder' => 'Sin público asignado'])
        @include('partials.select', ['name' => 'communication_channel_id', 'label' => 'Canal principal', 'options' => $channels->pluck('name', 'id'), 'value' => $campaign->communication_channel_id, 'placeholder' => 'Sin canal'])
    </div>
    <div class="grid grid-3">
        @include('partials.field', ['name' => 'start_date', 'label' => 'Fecha de inicio', 'type' => 'date', 'value' => $campaign->start_date?->format('Y-m-d')])
        @include('partials.field', ['name' => 'end_date', 'label' => 'Fecha de fin', 'type' => 'date', 'value' => $campaign->end_date?->format('Y-m-d')])
        @include('partials.select', ['name' => 'status', 'label' => 'Estado', 'options' => \App\Models\Campaign::STATUSES, 'value' => $campaign->status, 'required' => true])
    </div>
    <div class="actions">
        <button type="submit" class="btn" data-loading="Guardando…">Guardar</button>
        <a href="{{ route('campaigns.index') }}" class="btn btn-outline">Cancelar</a>
    </div>
</form>
@endsection
