@extends('layouts.app')
@section('title', 'Panel')
@section('content')
<div class="page-head">
    <div>
        <h1>Hola, {{ $user->name }}</h1>
        <p class="muted">{{ $user->role->description }}</p>
    </div>
    @can('generate-content')
        @if($company)<a href="{{ route('generate.create') }}" class="btn">Generar contenido</a>@endif
    @endcan
</div>

@if ($user->can('manage-profile') && ! $company)
    <div class="card">
        <h2>Registra tu empresa</h2>
        <p>Para generar contenido contextualizado, primero completa el perfil de tu negocio y su identidad de marca.</p>
        <a href="{{ route('company.edit') }}" class="btn">Completar perfil</a>
    </div>
@endif

@if ($company)
    <div class="grid grid-4" style="margin-bottom:16px">
        <div class="card"><div class="stat">{{ $stats['generated'] }}</div><div class="stat-label">Contenidos generados</div></div>
        <div class="card"><div class="stat">{{ $stats['pending_review'] }}</div><div class="stat-label">Versiones pendientes de revisión</div></div>
        <div class="card"><div class="stat">{{ $stats['active_campaigns'] }}</div><div class="stat-label">Campañas activas</div></div>
        <div class="card"><div class="stat">{{ $stats['catalog'] }}</div><div class="stat-label">Productos y servicios activos</div></div>
    </div>

    @if ($missing)
        <div class="alert alert-warning">
            <strong>Para generar contenido falta registrar:</strong> {{ implode(', ', $missing) }}.
            @can('manage-profile') <a href="{{ route('company.edit') }}">Completar perfil</a>@endcan
        </div>
    @endif

    <div class="card">
        <div class="page-head" style="margin-bottom:8px">
            <h2>Últimas solicitudes</h2>
            <a href="{{ route('contents.index') }}">Ver historial</a>
        </div>
        @if ($recent->isEmpty())
            <p class="empty">Todavía no hay contenidos generados.</p>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Fecha</th><th>Producto o servicio</th><th>Tipo</th><th>Estado</th></tr></thead>
                <tbody>
                @foreach ($recent as $r)
                    <tr>
                        <td>{{ $r->created_at->format('d/m/Y H:i') }}</td>
                        <td><a href="{{ route('contents.show', $r) }}">{{ $r->catalogItem?->name ?? '—' }}</a></td>
                        <td>{{ $r->contentType->name }}</td>
                        <td>@include('contents._status', ['req' => $r])</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
@endif

@isset($pendingEvaluations)
    <div class="grid grid-2">
        <div class="card"><div class="stat">{{ $pendingEvaluations }}</div><div class="stat-label">Salidas pendientes de evaluar</div>
            <p style="margin-top:12px"><a href="{{ route('evaluations.index') }}" class="btn">Ir a evaluación</a></p></div>
        <div class="card"><div class="stat">{{ $myEvaluations }}</div><div class="stat-label">Evaluaciones registradas</div></div>
    </div>
@endisset

@isset($adminStats)
    <div class="grid grid-4">
        <div class="card"><div class="stat">{{ $adminStats['users'] }}</div><div class="stat-label">Usuarios</div></div>
        <div class="card"><div class="stat">{{ $adminStats['requests'] }}</div><div class="stat-label">Solicitudes a la IA</div></div>
        <div class="card"><div class="stat">{{ $adminStats['failed'] }}</div><div class="stat-label">Solicitudes fallidas</div></div>
        <div class="card"><div class="stat">{{ $adminStats['avg_ms'] ? number_format($adminStats['avg_ms'] / 1000, 1) . ' s' : '—' }}</div><div class="stat-label">Tiempo medio de respuesta</div></div>
    </div>
@endisset
@endsection
