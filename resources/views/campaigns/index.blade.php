@extends('layouts.app')
@section('title', 'Campañas')
@section('content')
<div class="page-head">
    <div><h1>Campañas</h1><p class="muted">Campañas comerciales que puedes asociar al contenido generado.</p></div>
    <a href="{{ route('campaigns.create') }}" class="btn">Nueva campaña</a>
</div>
<div class="card">
    @if ($campaigns->isEmpty())
        <div class="empty"><p>No hay campañas registradas.</p><a href="{{ route('campaigns.create') }}" class="btn">Nueva campaña</a></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Campaña</th><th>Público</th><th>Canal</th><th>Vigencia</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @foreach ($campaigns as $c)
                <tr>
                    <td><strong>{{ $c->name }}</strong><div class="faint">{{ $c->objective }}</div></td>
                    <td>{{ $c->targetAudience?->segment_name ?? '—' }}</td>
                    <td>{{ $c->communicationChannel?->name ?? '—' }}</td>
                    <td>{{ $c->start_date?->format('d/m/Y') ?? '—' }} – {{ $c->end_date?->format('d/m/Y') ?? '—' }}</td>
                    <td><span @class(['badge', 'badge-green' => $c->status === 'active', 'badge-amber' => $c->status === 'draft'])>{{ $c->statusLabel() }}</span></td>
                    <td class="actions">
                        <a href="{{ route('campaigns.edit', $c) }}" class="btn btn-outline btn-sm">Editar</a>
                        <form method="POST" action="{{ route('campaigns.destroy', $c) }}" class="inline" data-confirm="¿Eliminar la campaña «{{ $c->name }}»?">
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
