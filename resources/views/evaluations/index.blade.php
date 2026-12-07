@extends('layouts.app')
@section('title', 'Evaluación ciega')
@section('content')
<div class="page-head">
    <div><h1>Evaluación ciega</h1>
        <p class="muted">Califica cada salida original de la IA sin conocer la estrategia de prompt que la produjo.</p></div>
</div>
<div class="card">
    <h2>Pendientes ({{ $pending->count() }})</h2>
    @if ($pending->isEmpty())
        <p class="empty">No hay salidas pendientes de evaluar.</p>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Salida</th><th>Empresa</th><th>Tipo</th><th>Producto o servicio</th><th></th></tr></thead>
            <tbody>
            @foreach ($pending as $v)
                <tr>
                    <td>#{{ $v->id }}@if($v->contentRequest->experiment_case_code)<div class="faint">{{ $v->contentRequest->experiment_case_code }}</div>@endif</td>
                    <td>{{ $v->contentRequest->company->business_name }}</td>
                    <td>{{ $v->contentRequest->contentType->name }}</td>
                    <td>{{ $v->contentRequest->catalogItem?->name ?? '—' }}</td>
                    <td><a href="{{ route('evaluations.create', $v) }}" class="btn btn-sm">Evaluar</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
<div class="card">
    <h2>Mis últimas evaluaciones</h2>
    @if ($done->isEmpty())
        <p class="empty">Aún no registraste evaluaciones.</p>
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
                    <td>{{ $e->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
@endsection
