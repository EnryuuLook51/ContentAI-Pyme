@extends('layouts.app')
@section('title', $item->exists ? 'Editar producto o servicio' : 'Nuevo producto o servicio')
@section('content')
<div class="page-head"><div>
    <a href="{{ route('catalog.index') }}" class="back-link">← Productos y servicios</a>
    <h1>{{ $item->exists ? 'Editar producto o servicio' : 'Nuevo producto o servicio' }}</h1>
    <p class="muted">La IA solo afirmará lo que registres aquí: características, beneficios y precio.</p>
</div></div>
<form method="POST" action="{{ $item->exists ? route('catalog.update', $item) : route('catalog.store') }}" class="card" novalidate>
    @csrf @if($item->exists) @method('PUT') @endif
    <div class="form-section">
    <div class="section-title"><span class="section-ico">@include('partials.icon', ['name' => 'box'])</span><h2>Qué ofreces</h2></div>
    <p class="section-desc">Nombre, categoría y descripción comercial.</p>
    <div class="grid grid-3">
        @include('partials.select', ['name' => 'item_type', 'label' => 'Tipo', 'options' => \App\Models\CatalogItem::TYPES, 'value' => $item->item_type, 'required' => true])
        @include('partials.field', ['name' => 'name', 'label' => 'Nombre', 'value' => $item->name, 'required' => true])
        @include('partials.field', ['name' => 'category', 'label' => 'Categoría', 'value' => $item->category, 'required' => true])
    </div>
    @include('partials.field', ['name' => 'description', 'label' => 'Descripción comercial', 'type' => 'textarea', 'value' => $item->description, 'required' => true])
    </div>
    <div class="form-section">
    <div class="section-title"><span class="section-ico">@include('partials.icon', ['name' => 'check'])</span><h2>Argumentos de venta</h2></div>
    <p class="section-desc">Lo que la IA puede destacar y lo que debe evitar afirmar.</p>
    <div class="grid grid-2">
        @include('partials.field', ['name' => 'features', 'label' => 'Características o qué incluye', 'type' => 'textarea', 'value' => $item->features, 'required' => true])
        @include('partials.field', ['name' => 'benefits', 'label' => 'Beneficios para el cliente', 'type' => 'textarea', 'value' => $item->benefits, 'required' => true])
    </div>
    @include('partials.field', ['name' => 'restricted_terms', 'label' => 'Afirmaciones que deben evitarse', 'type' => 'textarea', 'rows' => 2, 'value' => $item->restricted_terms, 'placeholder' => 'Ej. No prometer que el equipo nunca fallará'])
    </div>
    <div class="form-section">
    <div class="section-title"><span class="section-ico">@include('partials.icon', ['name' => 'users'])</span><h2>Precio y público</h2></div>
    <p class="section-desc">Opcional: a quién se dirige principalmente y si se puede mencionar un precio.</p>
    <div class="grid grid-2">
        @include('partials.field', ['name' => 'price_reference', 'label' => 'Precio referencial (opcional)', 'value' => $item->price_reference, 'hint' => 'Si lo dejas vacío, la IA no mencionará precios.'])
        @include('partials.select', ['name' => 'target_audience_id', 'label' => 'Público principal', 'options' => $audiences->pluck('segment_name', 'id'), 'value' => $item->target_audience_id, 'placeholder' => 'Sin público asignado'])
    </div>
    <div class="field">
        <input type="hidden" name="is_active" value="0">
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))> Activo (disponible para generar contenido)</label>
    </div>
    </div>
    <div class="actions">
        <button type="submit" class="btn" data-loading="Guardando…">Guardar</button>
        @unless($item->exists)<button type="submit" name="next" value="generate" class="btn btn-outline">Guardar y generar contenido</button>@endunless
        <a href="{{ route('catalog.index') }}" class="btn btn-outline">Cancelar</a>
    </div>
</form>
@endsection
