@extends('layouts.app')
@section('title', $user->exists ? 'Editar usuario' : 'Nuevo usuario')
@section('content')
<div class="page-head"><div>
    <a href="{{ route('admin.users.index') }}" class="back-link">← Usuarios</a>
    <h1>{{ $user->exists ? 'Editar usuario' : 'Nuevo usuario' }}</h1>
    <p class="muted">El rol define qué secciones ve la persona: gestor PYME, creador de contenido, evaluador o administrador.</p>
</div></div>
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card" novalidate>
    @csrf @if($user->exists) @method('PUT') @endif
    <div class="grid grid-2">
        @include('partials.field', ['name' => 'name', 'label' => 'Nombre', 'value' => $user->name, 'required' => true])
        @include('partials.field', ['name' => 'email', 'label' => 'Correo', 'type' => 'email', 'value' => $user->email, 'required' => true])
    </div>
    <div class="grid grid-2">
        @include('partials.select', ['name' => 'role_id', 'label' => 'Rol', 'options' => $roles->pluck('name', 'id'), 'value' => $user->role_id, 'required' => true, 'placeholder' => 'Selecciona…'])
        @include('partials.select', ['name' => 'company_id', 'label' => 'Empresa (solo creador de contenido)', 'options' => $companies->pluck('business_name', 'id'), 'value' => $user->company_id, 'placeholder' => 'Ninguna',
            'hint' => 'El gestor PYME registra su propia empresa al iniciar sesión.'])
    </div>
    <div class="grid grid-2">
        @include('partials.field', ['name' => 'password', 'label' => $user->exists ? 'Nueva contraseña (opcional)' : 'Contraseña', 'type' => 'password', 'required' => ! $user->exists, 'hint' => 'Mínimo 8 caracteres, con letras y números.'])
        @include('partials.field', ['name' => 'password_confirmation', 'label' => 'Confirmar contraseña', 'type' => 'password', 'required' => ! $user->exists])
    </div>
    <div class="field"><label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Cuenta activa</label></div>
    <div class="actions"><button class="btn" data-loading="Guardando…">Guardar</button><a href="{{ route('admin.users.index') }}" class="btn btn-outline">Cancelar</a></div>
</form>
@endsection
