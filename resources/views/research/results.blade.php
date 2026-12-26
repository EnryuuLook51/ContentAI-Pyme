@extends('layouts.app')
@section('title', 'Resultados por estrategia')
@section('content')
@php($f = fn ($v, $d = 2) => $v === null ? '—' : number_format((float) $v, $d))
@php($pct = fn ($v) => $v === null ? '—' : number_format($v * 100, 0).' %')
<div class="page-head">
    <div><span class="eyebrow">@include('partials.icon', ['name' => 'chart']) Investigación</span><h1>Resultados por estrategia de prompt</h1>
        <p class="muted">Casos del estudio: {{ $cases }} de {{ $totalCases }}{{ $scoped ? ' (solo los de tu empresa)' : '' }}. El contenido generado fuera del estudio no se cuenta aquí.</p></div>
</div>
<div class="alert alert-warning"><strong>Resultados preliminares.</strong> Se calculan sobre los registros disponibles; no son concluyentes hasta completar el conjunto de casos del estudio. Las empresas sintéticas están incluidas y deben declararse como tales.</div>
<div class="card">
    <h2>Generación</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Estrategia</th><th class="num">Solicitudes</th><th class="num">Completadas</th><th class="num">Fallidas</th><th class="num">Tiempo medio</th><th class="num">Tokens entrada</th><th class="num">Tokens salida</th></tr></thead>
        <tbody>@foreach ($rows as $key => $r)<tr>
            <td>@include('partials.strategy', ['key' => $key])</td><td class="num">{{ $r['requests'] }}</td><td class="num">{{ $r['completed'] }}</td><td class="num">{{ $r['failed'] }}</td>
            <td class="num">{{ $r['avg_ms'] === null ? '—' : number_format($r['avg_ms'] / 1000, 2).' s' }}</td>
            <td class="num">{{ $f($r['avg_prompt_tokens'], 0) }}</td><td class="num">{{ $f($r['avg_completion_tokens'], 0) }}</td>
        </tr>@endforeach</tbody>
    </table></div>
</div>
<div class="card">
    <h2>Evaluación humana (escala 1–5)</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Estrategia</th><th class="num">n</th><th class="num">Marca</th><th class="num">Público</th><th class="num">Claridad</th><th class="num">CTA</th><th class="num">Global</th><th class="num">Requiere corrección</th><th class="num">Útil</th></tr></thead>
        <tbody>@foreach ($rows as $key => $r)<tr>
            <td>@include('partials.strategy', ['key' => $key])</td><td class="num">{{ $r['evaluations'] }}</td>
            <td class="num">{{ $f($r['brand']) }}</td><td class="num">{{ $f($r['audience']) }}</td><td class="num">{{ $f($r['clarity']) }}</td><td class="num">{{ $f($r['cta']) }}</td>
            <td class="num"><strong>{{ $f($r['overall']) }}</strong>@if($r['overall'] !== null)<div class="bar bar-{{ $key }}" style="margin-top:6px"><i style="width:{{ round($r['overall'] / 5 * 100) }}%"></i></div>@endif</td><td class="num">{{ $pct($r['needs_correction']) }}</td><td class="num">{{ $pct($r['useful']) }}</td>
        </tr>@endforeach</tbody>
    </table></div>
</div>
<div class="card">
    <h2>Revisión del usuario</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Estrategia</th><th class="num">Proporción media de edición</th><th class="num">Solicitudes con versión aprobada</th></tr></thead>
        <tbody>@foreach ($rows as $key => $r)<tr>
            <td>@include('partials.strategy', ['key' => $key])</td><td class="num">{{ $r['avg_edit_ratio'] === null ? '—' : $pct($r['avg_edit_ratio']) }}</td><td class="num">{{ $r['approved'] }}</td>
        </tr>@endforeach</tbody>
    </table></div>
</div>
@endsection
