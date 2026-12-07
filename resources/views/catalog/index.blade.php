@extends('layouts.app')
@section('title', 'Productos y servicios')
@section('content')
<div class="page-head">
    <div><span class="eyebrow">@include('partials.icon', ['name' => 'box']) Mi negocio</span>
        <h1>Productos y servicios</h1><p class="muted">Lo que tu negocio puede promocionar. Desde aquí puedes crear una publicación para cada uno.</p></div>
    <a href="{{ route('catalog.create') }}" class="btn">+ Añadir producto o servicio</a>
</div>
<div class="card">
    <div class="actions" style="margin-bottom:12px">
        <a href="{{ route('catalog.index') }}" @class(['btn btn-sm', 'btn-outline' => $type])>Todos</a>
        <a href="{{ route('catalog.index', ['tipo' => 'product']) }}" @class(['btn btn-sm', 'btn-outline' => $type !== 'product'])>Productos</a>
        <a href="{{ route('catalog.index', ['tipo' => 'service']) }}" @class(['btn btn-sm', 'btn-outline' => $type !== 'service'])>Servicios</a>
    </div>
    @if ($items->isEmpty())
        <div class="empty"><p>Aún no registraste productos o servicios.</p><a href="{{ route('catalog.create') }}" class="btn">Añadir</a></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Nombre</th><th>Tipo</th><th>Público principal</th><th class="num">Contenidos</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @foreach ($items as $i)
                <tr>
                    <td><strong>{{ $i->name }}</strong><div class="faint">{{ \Illuminate\Support\Str::limit($i->description, 90) }}</div></td>
                    <td><span @class(['badge', 'badge-violet' => $i->item_type === 'service', 'badge-blue' => $i->item_type !== 'service'])>{{ $i->typeLabel() }}</span></td>
                    <td>{{ $i->targetAudience?->segment_name ?? '—' }}</td>
                    <td class="num">{{ $i->content_requests_count }}</td>
                    <td>@if($i->is_active)<span class="badge badge-green">Activo</span>@else<span class="badge">Inactivo</span>@endif</td>
                    <td class="actions">
                        @if($i->is_active)<a href="{{ route('generate.create', ['producto' => $i->id]) }}" class="btn btn-sm" title="Crear publicación para «{{ $i->name }}»">@include('partials.icon', ['name' => 'spark']) Crear post</a>@endif
                        <a href="{{ route('catalog.edit', $i) }}" class="btn btn-outline btn-sm">Editar</a>
                        <form method="POST" action="{{ route('catalog.destroy', $i) }}" class="inline" data-confirm="¿Eliminar «{{ $i->name }}»? Si ya tiene contenidos generados, solo se desactivará.">
                            @csrf @method('DELETE')<button class="btn btn-danger btn-sm">Eliminar</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</div>
@endsection
