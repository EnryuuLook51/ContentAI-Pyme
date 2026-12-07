@extends('layouts.app')
@section('title', 'Usuarios')
@section('content')
<div class="page-head"><div><span class="eyebrow">@include('partials.icon', ['name' => 'users']) Administración</span>
    <h1>Usuarios</h1><p class="muted">Cuentas, roles y estado de acceso.</p></div><a href="{{ route('admin.users.create') }}" class="btn">+ Nuevo usuario</a></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Usuario</th><th>Rol</th><th>Empresa</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
        <tr>
            <td><strong>{{ $u->name }}</strong><span class="cell-sub">{{ $u->email }}</span></td><td><span class="badge badge-blue">{{ $u->role->name }}</span></td>
            <td>{{ ($u->ownedCompany ?? $u->memberCompany)?->business_name ?? '—' }}</td>
            <td>@if($u->is_active)<span class="badge badge-green">Activo</span>@else<span class="badge badge-red">Inactivo</span>@endif</td>
            <td class="actions">
                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-outline btn-sm">Editar</a>
                @unless($u->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="inline">@csrf
                        <button class="btn btn-sm {{ $u->is_active ? 'btn-danger' : '' }}">{{ $u->is_active ? 'Desactivar' : 'Activar' }}</button></form>
                @endunless
            </td>
        </tr>
    @endforeach
    </tbody>
</table></div>{{ $users->links() }}</div>
@endsection
