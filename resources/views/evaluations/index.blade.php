@extends('layouts.app')
@section('title', 'Evaluación ciega')
@section('content')
@php($total = $pending->count() + $doneTotal)
@php($pct = $total > 0 ? round($doneTotal / $total * 100) : 0)
<div class="page-head">
    <div><span class="eyebrow">@include('partials.icon', ['name' => 'check']) Investigación</span>
        <h1>Evaluación ciega</h1>
        <p class="muted">Califica cada salida original de la IA sin conocer la estrategia de prompt que la produjo. El orden está mezclado a propósito.</p></div>
    @if ($pending->isNotEmpty())
        <a href="{{ route('evaluations.create', $pending->first()) }}" class="btn btn-lg">Empezar a evaluar →</a>
    @endif
</div>

<div class="card">
    <div class="progress-row">
        <div><strong>{{ $doneTotal }} de {{ $total }}</strong> <span class="muted">salidas evaluadas</span></div>
        <div class="bar" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progreso de la evaluación"><i style="width: {{ $pct }}%"></i></div>
        <span class="muted">{{ $pct }} %</span>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2>Pendientes ({{ $pending->count() }})</h2></div>
    @if ($pending->isEmpty())
        <div class="empty"><p><strong>¡Listo!</strong> No quedan salidas pendientes de evaluar.</p></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Salida</th><th>Empresa</th><th>Tipo y canal</th><th>Producto o servicio</th><th></th></tr></thead>
            <tbody>
            @foreach ($pending as $v)
                <tr>
                    <td class="nowrap"><strong>#{{ $v->id }}</strong>@if($v->contentRequest->experiment_case_code)<span class="cell-sub">{{ $v->contentRequest->experiment_case_code }}</span>@endif</td>
                    <td>{{ $v->contentRequest->company->business_name }}</td>
                    <td>{{ $v->contentRequest->contentType->name }}<div style="margin-top:4px">@include('partials.channel', ['channel' => $v->contentRequest->communicationChannel])</div></td>
                    <td>{{ $v->contentRequest->catalogItem?->name ?? '—' }}</td>
                    <td class="actions"><a href="{{ route('evaluations.create', $v) }}" class="btn btn-sm">Evaluar</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
<div class="card">
    <div class="card-head"><h2>Mis últimas evaluaciones</h2></div>
    @if ($done->isEmpty())
        <div class="empty"><p>Aún no registraste evaluaciones. Tus calificaciones aparecerán aquí.</p></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Salida</th><th>Tipo</th><th class="num">Marca</th><th class="num">Público</th><th class="num">Claridad</th><th class="num">CTA</th><th class="num">Global</th><th>Fecha</th></tr></thead>
            <tbody>
            @foreach ($done as $e)
                <tr>
                    <td>#{{ $e->content_version_id }}</td>
                    <td>{{ $e->contentVersion->contentRequest->contentType->name }}</td>
                    <td class="num">{{ $e->brand_alignment_score }}</td>
                    <td class="num">{{ $e->audience_relevance_score }}</td>
                    <td class="num">{{ $e->commercial_clarity_score }}</td>
                    <td class="num">{{ $e->cta_effectiveness_score }}</td>
                    <td class="num"><strong>{{ $e->overall_score }}</strong></td>
                    <td class="nowrap">{{ $e->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
@endsection
