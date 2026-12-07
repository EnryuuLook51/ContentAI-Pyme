@extends('layouts.app')
@section('title', 'Interacciones con IA')
@section('content')
<div class="page-head"><div><span class="eyebrow">@include('partials.icon', ['name' => 'list']) Administración</span>
    <h1>Interacciones con la IA</h1><p class="muted">Registro de todas las llamadas al modelo (entradas, salidas, tiempos y errores). Las claves de API no se almacenan.</p></div></div>
<div class="card">
    <div class="actions" style="margin-bottom:12px" role="tablist" aria-label="Filtrar por estado">
        @foreach (['' => 'Todas', 'completed' => 'Completadas', 'failed' => 'Fallidas', 'pending' => 'Pendientes'] as $k => $t)
            <a href="{{ route('admin.interactions.index', $k ? ['estado' => $k] : []) }}" @class(['btn btn-sm', 'btn-outline' => request('estado', '') !== $k])>{{ $t }}</a>
        @endforeach
    </div>
    <div class="table-wrap"><table class="table-compact">
        <thead><tr><th>#</th><th>Fecha</th><th>Empresa y usuario</th><th>Tipo y modelo</th><th>Estrategia</th><th class="num">Tiempo</th><th class="num nowrap">Tokens ent. / sal.</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @foreach ($requests as $r)
            <tr>
                <td><a href="{{ route('admin.interactions.show', $r) }}"><strong>{{ $r->id }}</strong></a></td>
                <td class="nowrap">{{ $r->created_at->format('d/m/Y') }}<span class="cell-sub">{{ $r->created_at->format('H:i:s') }}</span></td>
                <td>{{ $r->company->business_name }}<span class="cell-sub">{{ $r->user->name }}</span></td>
                <td>{{ $r->contentType->name }}<span class="cell-sub">{{ $r->llm_model }}</span></td>
                <td>@include('partials.strategy', ['key' => $r->prompt_strategy])</td>
                <td class="num nowrap">{{ $r->response_time_ms !== null ? number_format($r->response_time_ms / 1000, 2) . ' s' : '—' }}</td>
                <td class="num nowrap">{{ $r->prompt_tokens ?? '—' }} / {{ $r->completion_tokens ?? '—' }}</td>
                <td><span @class(['badge', 'badge-green' => $r->status === 'completed', 'badge-red' => $r->status === 'failed', 'badge-amber' => $r->status === 'pending'])>{{ $r->statusLabel() }}</span></td>
                <td class="actions"><a href="{{ route('admin.interactions.show', $r) }}" class="btn btn-outline btn-sm">Ver</a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $requests->links() }}
</div>
@endsection
