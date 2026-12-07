@extends('layouts.app')
@section('title', 'Auditoría')
@section('content')
<div class="page-head"><div><span class="eyebrow">@include('partials.icon', ['name' => 'shield']) Administración</span>
    <h1>Auditoría</h1><p class="muted">Quién hizo qué y cuándo: operaciones registradas en la bitácora de auditoría.</p></div></div>
<div class="card"><div class="table-wrap"><table class="table-compact">
    <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Entidad</th><th>IP</th><th>Detalle</th></tr></thead>
    <tbody>
    @foreach ($logs as $l)
        <tr>
            <td style="white-space:nowrap">{{ $l->created_at?->format('d/m/Y H:i:s') }}</td>
            <td>{{ $l->user?->name ?? '—' }}</td>
            <td><code>{{ $l->action }}</code></td>
            <td>{{ $l->entity_type }} #{{ $l->entity_id }}</td>
            <td>{{ $l->ip_address }}</td>
            <td class="faint">{{ $l->details_json ? \Illuminate\Support\Str::limit(json_encode($l->details_json, JSON_UNESCAPED_UNICODE), 120) : '' }}</td>
        </tr>
    @endforeach
    </tbody>
</table></div>{{ $logs->links() }}</div>
@endsection
