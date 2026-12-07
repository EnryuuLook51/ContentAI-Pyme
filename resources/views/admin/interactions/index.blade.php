@extends('layouts.app')
@section('title', 'Interacciones con IA')
@section('content')
<div class="page-head"><div><h1>Interacciones con la IA</h1><p class="muted">Registro de todas las llamadas al modelo (entradas, salidas, tiempos y errores). Las claves de API no se almacenan.</p></div></div>
<div class="card">
    <div class="actions" style="margin-bottom:12px">
        @foreach (['' => 'Todas', 'completed' => 'Completadas', 'failed' => 'Fallidas', 'pending' => 'Pendientes'] as $k => $t)
            <a href="{{ route('admin.interactions.index', $k ? ['estado' => $k] : []) }}" @class(['btn btn-sm', 'btn-outline' => request('estado', '') !== $k])>{{ $t }}</a>
        @endforeach
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Fecha</th><th>Empresa</th><th>Usuario</th><th>Tipo</th><th>Estrategia</th><th>Modelo</th><th class="num">Tiempo</th><th class="num">Tokens</th><th>Estado</th></tr></thead>
        <tbody>
        @foreach ($requests as $r)
            <tr>
                <td><a href="{{ route('admin.interactions.show', $r) }}">{{ $r->id }}</a></td>
                <td style="white-space:nowrap">{{ $r->created_at->format('d/m/Y H:i:s') }}</td>
                <td>{{ $r->company->business_name }}</td><td>{{ $r->user->name }}</td><td>{{ $r->contentType->name }}</td>
                <td>{{ $r->strategyLabel() }}</td><td>{{ $r->llm_model }}</td>
                <td class="num">{{ $r->response_time_ms !== null ? number_format($r->response_time_ms) . ' ms' : '—' }}</td>
                <td class="num">{{ $r->prompt_tokens ?? '—' }} / {{ $r->completion_tokens ?? '—' }}</td>
                <td><span @class(['badge', 'badge-green' => $r->status === 'completed', 'badge-red' => $r->status === 'failed', 'badge-amber' => $r->status === 'pending'])>{{ $r->statusLabel() }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $requests->links() }}
</div>
@endsection
