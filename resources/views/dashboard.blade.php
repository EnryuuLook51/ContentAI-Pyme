@extends('layouts.app')
@section('title', 'Panel')
@section('content')
@if ($user->can('generate-content') && $company)
    <section class="studio-hero">
        <div>
            <span class="eyebrow" style="color:#93c5fd">Estudio de contenido · {{ $company->business_name }}</span>
            <h1>Hola, {{ $user->name }}. ¿Qué publicamos hoy?</h1>
            <p>Elige un producto o servicio y el canal: la IA redacta con la marca, el tono y el público de tu negocio. Tú revisas, editas y apruebas.</p>
            <div class="channel-strip">
                @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp', 'email' => 'Correo', 'web' => 'Página web'] as $k => $label)
                    <span class="chan"><span class="chan-ico ch-{{ $k }}">{{ ['facebook' => 'f', 'instagram' => 'IG', 'whatsapp' => 'W', 'email' => '@', 'web' => 'www'][$k] }}</span>{{ $label }}</span>
                @endforeach
            </div>
        </div>
        <a href="{{ route('generate.create') }}" class="btn btn-lg">@include('partials.icon', ['name' => 'spark'])Crear publicación</a>
    </section>
@else
    <div class="page-head">
        <div>
            <h1>Hola, {{ $user->name }}</h1>
            <p class="muted">{{ $user->role->description }}</p>
        </div>
    </div>
@endif

@if ($user->can('manage-profile') && ! $company)
    <div class="card">
        <h2>Registra tu empresa</h2>
        <p>Para generar contenido contextualizado, primero completa el perfil de tu negocio y su identidad de marca.</p>
        <a href="{{ route('company.edit') }}" class="btn">Completar perfil</a>
    </div>
@endif

@if ($company)
    <div class="grid grid-4" style="margin-bottom:18px">
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'spark'])</span><div><div class="stat">{{ $stats['generated'] }}</div><div class="stat-label">Contenidos generados</div></div></div>
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'clock'])</span><div><div class="stat">{{ $stats['pending_review'] }}</div><div class="stat-label">Pendientes de revisión</div></div></div>
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'megaphone'])</span><div><div class="stat">{{ $stats['active_campaigns'] }}</div><div class="stat-label">Campañas activas</div></div></div>
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'box'])</span><div><div class="stat">{{ $stats['catalog'] }}</div><div class="stat-label">Productos y servicios</div></div></div>
    </div>

    @if ($missing)
        <div class="alert alert-warning">
            <strong>Para generar contenido falta registrar:</strong> {{ implode(', ', $missing) }}.
            @can('manage-profile') <a href="{{ route('company.edit') }}">Completar perfil</a>@endcan
        </div>
    @endif

    <div class="card">
        <div class="card-head">
            <h2>Últimas publicaciones</h2>
            <a href="{{ route('contents.index') }}">Ver historial</a>
        </div>
        @if ($recent->isEmpty())
            <div class="empty"><p>Todavía no hay contenidos generados.</p><a href="{{ route('generate.create') }}" class="btn">Crear la primera publicación</a></div>
        @else
            <div class="table-wrap"><table>
                <thead><tr><th>Publicación</th><th>Canal</th><th>Fecha</th><th>Estado</th></tr></thead>
                <tbody>
                @foreach ($recent as $r)
                    <tr>
                        <td><a href="{{ route('contents.show', $r) }}" class="item-title">{{ $r->catalogItem?->name ?? '—' }}</a><div class="faint">{{ $r->contentType->name }}</div></td>
                        <td>@include('partials.channel', ['channel' => $r->communicationChannel])</td>
                        <td style="white-space:nowrap">{{ $r->created_at->format('d/m/Y H:i') }}</td>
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
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'check'])</span>
            <div style="flex:1"><div class="stat">{{ $pendingEvaluations }}</div><div class="stat-label">Salidas pendientes de evaluar</div></div>
            <a href="{{ route('evaluations.index') }}" class="btn">Ir a evaluación</a></div>
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'chart'])</span><div><div class="stat">{{ $myEvaluations }}</div><div class="stat-label">Evaluaciones registradas</div></div></div>
    </div>
@endisset

@isset($adminStats)
    <div class="grid grid-4">
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'users'])</span><div><div class="stat">{{ $adminStats['users'] }}</div><div class="stat-label">Usuarios</div></div></div>
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'spark'])</span><div><div class="stat">{{ $adminStats['requests'] }}</div><div class="stat-label">Solicitudes a la IA</div></div></div>
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'shield'])</span><div><div class="stat">{{ $adminStats['failed'] }}</div><div class="stat-label">Solicitudes fallidas</div></div></div>
        <div class="card stat-card"><span class="stat-icon">@include('partials.icon', ['name' => 'clock'])</span><div><div class="stat">{{ $adminStats['avg_ms'] ? number_format($adminStats['avg_ms'] / 1000, 1) . ' s' : '—' }}</div><div class="stat-label">Tiempo medio de respuesta</div></div></div>
    </div>
@endisset
@endsection
