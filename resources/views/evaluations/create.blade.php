@extends('layouts.app')
@section('title', 'Evaluar salida')
@section('content')
@php($company = $req->company)
@php($brand = $company->brandIdentity)
<div class="page-head">
    <div><a href="{{ route('evaluations.index') }}" class="back-link">← Evaluación ciega</a>
        <h1>Evaluar salida #{{ $version->id }}</h1>
        <p class="muted">{{ $req->contentType->name }} @if($req->communicationChannel) · {{ $req->communicationChannel->name }} @endif</p>
        <span class="badge" style="margin-top:6px">@include('partials.icon', ['name' => 'shield']) Estrategia de prompt oculta</span></div>
</div>
<div class="split">
    <div>
        <div class="card">
            <div class="card-head"><h2>1. Lee el contenido generado</h2></div>
            @include('contents._output', ['v' => $version])
            <div class="alert alert-info" style="margin:14px 0 0"><strong>Instrucción del usuario:</strong> {{ $req->user_instruction }}</div>
        </div>
        <form method="POST" action="{{ route('evaluations.store', $version) }}" class="card" novalidate>
            @csrf
            <div class="card-head"><h2>2. Califica del 1 al 5</h2><span class="muted" style="font-size:.85rem">1 = muy deficiente · 5 = excelente</span></div>
            @foreach ([
                'brand_alignment_score' => ['Alineación con la marca', 'Respeta el tono, los valores y las restricciones de la marca.'],
                'audience_relevance_score' => ['Relevancia para el público', 'Se ajusta al público objetivo y a sus necesidades.'],
                'commercial_clarity_score' => ['Claridad y coherencia comercial', 'Comunica beneficios con claridad, sin contradicciones ni datos inventados.'],
                'cta_effectiveness_score' => ['Efectividad del llamado a la acción', 'El CTA es claro y pertinente para el canal y el objetivo.'],
            ] as $field => [$label, $help])
                <div class="field criterion">
                    <label class="req">{{ $label }}</label>
                    <div class="hint" style="margin:0 0 8px">{{ $help }}</div>
                    <div class="likert" role="radiogroup" aria-label="{{ $label }}">
                        @for ($n = 1; $n <= 5; $n++)
                            <label><input type="radio" name="{{ $field }}" value="{{ $n }}" @checked((int) old($field) === $n) required>{{ $n }}</label>
                        @endfor
                    </div>
                    <div class="likert-ends"><span>Muy deficiente</span><span>Excelente</span></div>
                    @error($field)<div class="field-error">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <div class="card-head" style="margin-top:18px"><h2>3. Valoración final</h2></div>
            <div class="grid grid-2">
                @include('partials.select', ['name' => 'perceived_utility', 'label' => 'Utilidad percibida', 'options' => \App\Models\ContentEvaluation::UTILITY, 'value' => 'useful', 'required' => true])
                <div class="field" style="padding-top:26px">
                    <label class="check"><input type="checkbox" name="requires_manual_correction" value="1" @checked(old('requires_manual_correction'))> Requiere corrección manual antes de publicarse</label>
                </div>
            </div>
            @include('partials.field', ['name' => 'qualitative_feedback', 'label' => 'Comentarios (aciertos, errores o datos inventados)', 'type' => 'textarea'])
            <div class="actions form-foot">
                <button class="btn btn-lg" data-loading="Guardando…">Guardar y pasar a la siguiente</button>
                <a href="{{ route('evaluations.index') }}" class="btn btn-outline">Cancelar</a>
            </div>
        </form>
    </div>
    <aside class="card sticky-col">
        <h2>Contexto de referencia</h2>
        <p class="faint">Perfil registrado de la empresa, para juzgar la alineación.</p>
        <ul class="context-list">
            <li><span>Empresa</span>{{ $company->business_name }} · {{ $company->economic_sector }}@if($company->is_synthetic) <span class="badge badge-amber">Sintética</span>@endif</li>
            <li><span>Propuesta de valor</span>{{ $company->value_proposition }}</li>
            <li><span>Tono y estilo</span>{{ $brand?->communication_tone }} · {{ $brand?->writing_style }}</li>
            <li><span>Términos prohibidos</span>{{ $brand?->restricted_terms ?: '—' }}</li>
            <li><span>Producto o servicio</span>{{ $req->catalogItem?->name }} — {{ $req->catalogItem?->benefits }}</li>
            <li><span>Afirmaciones a evitar</span>{{ $req->catalogItem?->restricted_terms ?: '—' }}</li>
            <li><span>Precio registrado</span>{{ $req->catalogItem?->price_reference ?: 'Ninguno (no debería mencionarse)' }}</li>
            <li><span>Público</span>{{ $req->targetAudience?->segment_name }} — {{ $req->targetAudience?->needs_and_pain_points }}</li>
        </ul>
    </aside>
</div>
@endsection
