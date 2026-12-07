@extends('layouts.app')
@section('title', 'Historial de contenidos')
@section('content')
<div class="page-head">
    <div><h1>Historial de contenidos</h1><p class="muted">Cada solicitud a la IA con su estrategia, estado y última versión.</p></div>
    <a href="{{ route('generate.create') }}" class="btn">Generar contenido</a>
</div>
<form method="GET" class="card filters">
    @include('partials.select', ['name' => 'estrategia', 'label' => 'Estrategia', 'options' => \App\Models\ContentRequest::STRATEGIES, 'value' => $filters['estrategia'] ?? '', 'placeholder' => 'Todas'])
    @include('partials.select', ['name' => 'estado', 'label' => 'Estado', 'options' => \App\Models\ContentVersion::REVIEW_STATUSES + ['failed' => 'Fallida'], 'value' => $filters['estado'] ?? '', 'placeholder' => 'Todos'])
    @include('partials.select', ['name' => 'tipo', 'label' => 'Tipo de contenido', 'options' => $types->pluck('name', 'id'), 'value' => $filters['tipo'] ?? '', 'placeholder' => 'Todos'])
    @include('partials.field', ['name' => 'caso', 'label' => 'Código de caso', 'value' => $filters['caso'] ?? ''])
    <div class="actions"><button class="btn btn-sm">Filtrar</button><a href="{{ route('contents.index') }}" class="btn btn-outline btn-sm">Limpiar</a></div>
</form>
<div class="card">
    @if ($requests->isEmpty())
        <div class="empty"><p>No hay contenidos con estos criterios.</p><a href="{{ route('generate.create') }}" class="btn">Generar contenido</a></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Fecha</th><th>Producto o servicio</th><th>Tipo</th><th>Estrategia</th><th>Extracto</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach ($requests as $r)
                <tr>
                    <td style="white-space:nowrap">{{ $r->created_at->format('d/m/Y H:i') }}@if($r->experiment_case_code)<div class="faint">{{ $r->experiment_case_code }}</div>@endif</td>
                    <td><a href="{{ route('contents.show', $r) }}"><strong>{{ $r->catalogItem?->name ?? 'Producto eliminado' }}</strong></a><div class="faint">por {{ $r->user->name }}</div></td>
                    <td>{{ $r->contentType->name }}</td>
                    <td><span class="badge">{{ $r->strategyLabel() }}</span></td>
                    <td class="muted">{{ $r->status === 'failed' ? $r->error_message : \Illuminate\Support\Str::limit($r->latestVersion?->content_body, 90) }}</td>
                    <td>@include('contents._status', ['req' => $r])</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $requests->links() }}
    @endif
</div>
@endsection
