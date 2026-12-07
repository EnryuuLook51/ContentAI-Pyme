@extends('layouts.app')
@section('title', 'Públicos objetivo')
@section('content')
<div class="page-head">
    <div><span class="eyebrow">@include('partials.icon', ['name' => 'users']) Mi negocio</span>
        <h1>Públicos objetivo</h1><p class="muted">Segmentos de clientes a los que se dirige tu negocio. La IA usa su perfil y necesidades para ajustar el mensaje.</p></div>
    <a href="{{ route('audiences.create') }}" class="btn">+ Añadir público</a>
</div>
<div class="card">
    @if ($audiences->isEmpty())
        <div class="empty"><p>Aún no registraste públicos objetivo.</p><a href="{{ route('audiences.create') }}" class="btn">Añadir público</a></div>
    @else
        <div class="table-wrap"><table>
            <thead><tr><th>Segmento</th><th>Tipo</th><th>Necesidades</th><th class="num">Productos</th><th></th></tr></thead>
            <tbody>
            @foreach ($audiences as $a)
                <tr>
                    <td><strong>{{ $a->segment_name }}</strong><div class="faint">{{ \Illuminate\Support\Str::limit($a->demographic_profile, 80) }}</div></td>
                    <td><span class="badge">{{ $a->customer_type }}</span></td>
                    <td>{{ \Illuminate\Support\Str::limit($a->needs_and_pain_points, 90) }}</td>
                    <td class="num">{{ $a->catalog_items_count }}</td>
                    <td class="actions">
                        <a href="{{ route('audiences.edit', $a) }}" class="btn btn-outline btn-sm">Editar</a>
                        <form method="POST" action="{{ route('audiences.destroy', $a) }}" class="inline" data-confirm="¿Eliminar el público «{{ $a->segment_name }}»? Los productos y campañas que lo usan quedarán sin público asignado.">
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
