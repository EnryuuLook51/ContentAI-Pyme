@extends('layouts.app')
@section('title', 'Historial de contenidos')
@section('content')
<div class="page-head">
    <div><span class="eyebrow">@include('partials.icon', ['name' => 'history']) Biblioteca</span>
        <h1>Historial de contenidos</h1><p class="muted">Cada publicación generada, con su canal, estrategia de prompt y estado de revisión.</p></div>
    <a href="{{ route('generate.create') }}" class="btn">@include('partials.icon', ['name' => 'spark'])Generar contenido</a>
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
            <thead><tr><th>Publicación</th><th>Canal</th><th>Estrategia</th><th>Extracto</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach ($requests as $r)
                <tr>
                    <td><a href="{{ route('contents.show', $r) }}" class="item-title">{{ $r->catalogItem?->name ?? 'Producto eliminado' }}</a>
                        <div class="faint">{{ $r->contentType->name }}</div>
                        <div class="faint" style="white-space:nowrap">{{ $r->created_at->format('d/m/Y H:i') }}@if($r->experiment_case_code) · {{ $r->experiment_case_code }}@endif</div></td>
                    <td>@include('partials.channel', ['channel' => $r->communicationChannel])</td>
                    <td>@include('partials.strategy', ['key' => $r->prompt_strategy])</td>
                    <td class="excerpt">{{ $r->status === 'failed' ? $r->error_message : \Illuminate\Support\Str::limit($r->latestVersion?->content_body, 110) }}</td>
                    <td>@include('contents._status', ['req' => $r])</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $requests->links() }}
    @endif
</div>
@endsection
