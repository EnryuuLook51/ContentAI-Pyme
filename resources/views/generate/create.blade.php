@extends('layouts.app')
@section('title', 'Generar contenido')
@section('content')
<div class="page-head">
    <div><span class="eyebrow">@include('partials.icon', ['name' => 'spark']) Estudio de contenido</span>
        <h1>Crear publicación</h1><p class="muted">Elige qué promocionar y dónde, revisa lo que la IA sabrá de tu negocio y genera el borrador con Google Gemini.</p></div>
</div>

@if ($missing)
    <div class="card">
        <h2>Antes de generar</h2>
        <p>Para generar contenido falta registrar: <strong>{{ implode(', ', $missing) }}</strong>.</p>
        @can('manage-profile')
            <div class="actions">
                <a href="{{ route('company.edit') }}" class="btn btn-outline">Empresa y marca</a>
                <a href="{{ route('audiences.create') }}" class="btn btn-outline">Añadir público</a>
                <a href="{{ route('catalog.create') }}" class="btn btn-outline">Añadir producto o servicio</a>
            </div>
        @else
            <p class="muted">Pide al gestor de tu empresa que complete el perfil.</p>
        @endcan
    </div>
@else
<form method="POST" action="{{ route('generate.store') }}" novalidate id="gen-form">
    @csrf
    <div class="split">
        <div class="card">
            <div class="step-title"><span class="step-num">1</span><h2>Qué vas a promocionar</h2></div>
            @include('partials.select', ['name' => 'catalog_item_id', 'label' => 'Producto o servicio', 'options' => $items->mapWithKeys(fn ($i) => [$i->id => $i->name.' ('.$i->typeLabel().')']), 'value' => $selectedItem, 'required' => true, 'placeholder' => 'Selecciona…'])
            @include('partials.select', ['name' => 'target_audience_id', 'label' => 'Público objetivo', 'options' => $audiences->pluck('segment_name', 'id'), 'value' => $audiences->count() === 1 ? $audiences->first()->id : null, 'required' => true, 'placeholder' => 'Selecciona…'])

            <div class="step-title" style="margin-top:8px"><span class="step-num">2</span><h2>Dónde y en qué formato</h2></div>
            <div class="grid grid-2">
                @include('partials.select', ['name' => 'communication_channel_id', 'label' => 'Canal (opcional)', 'options' => $channels->pluck('name', 'id'), 'placeholder' => 'Sin canal específico'])
                @include('partials.select', ['name' => 'content_type_id', 'label' => 'Tipo de contenido', 'options' => $types->pluck('name', 'id'), 'value' => $types->first()?->id, 'required' => true])
            </div>
            @include('partials.select', ['name' => 'campaign_id', 'label' => 'Campaña (opcional)', 'options' => $campaigns->pluck('name', 'id'), 'placeholder' => 'Sin campaña'])

            <div class="step-title" style="margin-top:8px"><span class="step-num">3</span><h2>Qué quieres lograr</h2></div>
            @include('partials.field', ['name' => 'user_instruction', 'label' => 'Objetivo o instrucción', 'type' => 'textarea', 'rows' => 3, 'required' => true, 'placeholder' => 'Ej. Conseguir consultas sobre el servicio de mantenimiento antes de fin de año', 'hint' => 'Entre 10 y 1000 caracteres.'])

            <fieldset>
                <legend>Estrategia de prompt (estudio de investigación)</legend>
                @include('partials.select', ['name' => 'prompt_strategy', 'label' => 'Estrategia', 'options' => \App\Models\ContentRequest::STRATEGIES, 'value' => 'contextualized_pyme', 'required' => true,
                    'hint' => 'Genérica: sin datos de la empresa. Estructurada: plantilla con reglas y formato. Contextualizada: plantilla + perfil de la PYME.'])
                <div class="field">
                    <label class="check"><input type="checkbox" name="experiment" value="1" id="experiment" @checked(old('experiment'))>
                        Modo experimento: generar el mismo caso con las tres estrategias</label>
                    <div class="hint">Se hacen tres llamadas a la IA con los mismos datos y se agrupan con un código de caso para la evaluación comparativa.</div>
                </div>
                @include('partials.field', ['name' => 'experiment_case_code', 'label' => 'Código de caso (opcional)', 'max' => 50, 'placeholder' => 'Se genera automáticamente si lo dejas vacío', 'hint' => 'Letras, números, guiones y guiones bajos.'])
            </fieldset>

            <div class="actions">
                <button type="submit" class="btn btn-lg" data-loading="Generando con IA… (puede tardar unos segundos)">@include('partials.icon', ['name' => 'spark'])Generar contenido</button>
                <a href="{{ route('contents.index') }}" class="btn btn-outline">Ver historial</a>
            </div>
        </div>

        <aside class="card" aria-live="polite">
            <h2>Lo que la IA sabrá de tu negocio</h2>
            <p class="faint">Resumen del contexto que se envía con la estrategia contextualizada.</p>
            <div class="chips" id="ctx">
                <div class="chip chip-brand"><span>Empresa</span><b>{{ $company->business_name }} · {{ $company->economic_sector }}</b></div>
                <div class="chip chip-brand"><span>Tono de marca</span><b>{{ $company->brandIdentity?->communication_tone ?: '—' }}</b></div>
                <div class="chip"><span>Producto o servicio</span><b id="ctx-item">—</b></div>
                <div class="chip"><span>Beneficios</span><b id="ctx-benefits">—</b></div>
                <div class="chip"><span>Público</span><b id="ctx-audience">—</b></div>
                <div class="chip"><span>Restricciones de marca</span><b>{{ $company->brandIdentity?->restricted_terms ?: 'Ninguna registrada' }}</b></div>
                <div class="chip chip-rule"><span>Regla fija</span><b>No se inventarán precios, descuentos ni garantías.</b></div>
            </div>
            @can('manage-profile')
                <div class="actions" style="margin-top:12px">
                    <a href="{{ route('company.edit') }}" class="btn btn-outline btn-sm">Editar negocio</a>
                    <a href="{{ route('catalog.create') }}" class="btn btn-outline btn-sm">Añadir producto</a>
                </div>
            @endcan
        </aside>
    </div>
</form>
@push('scripts')
<script>
    const items = @json($items->mapWithKeys(fn ($i) => [$i->id => ['name' => $i->name, 'benefits' => $i->benefits, 'audience' => $i->target_audience_id]]));
    const audiences = @json($audiences->pluck('segment_name', 'id'));
    const selItem = document.getElementById('f_catalog_item_id');
    const selAud = document.getElementById('f_target_audience_id');
    function refresh() {
        const it = items[selItem.value];
        document.getElementById('ctx-item').textContent = it ? it.name : '—';
        document.getElementById('ctx-benefits').textContent = it ? it.benefits : '—';
        document.getElementById('ctx-audience').textContent = audiences[selAud.value] || '—';
    }
    selItem.addEventListener('change', () => {
        const it = items[selItem.value];
        if (it && it.audience && !selAud.value) selAud.value = it.audience;
        refresh();
    });
    selAud.addEventListener('change', refresh);
    if (selItem.value && !selAud.value && items[selItem.value]?.audience) selAud.value = items[selItem.value].audience;
    refresh();
    const exp = document.getElementById('experiment'), strat = document.getElementById('f_prompt_strategy');
    const sync = () => { strat.disabled = exp.checked; };
    exp.addEventListener('change', sync); sync();
    document.getElementById('gen-form').addEventListener('submit', () => { strat.disabled = false; });
</script>
@endpush
@endif
@endsection
