@extends('layouts.guest')
@section('title', 'Iniciar sesión')
@section('content')
    <div style="text-align:center;margin-bottom:20px">
        <div class="brand" style="justify-content:center;font-size:1.2rem"><span class="brand-mark">AI</span> ContentAI-PYME</div>
        <p class="muted" style="margin-top:6px">Contenido comercial con IA a partir del perfil de tu negocio</p>
    </div>
    <div class="card">
        <h1 style="margin-bottom:16px">Iniciar sesión</h1>
        @include('partials.flash')
        <form method="POST" action="{{ route('login.attempt') }}" novalidate>
            @csrf
            @include('partials.field', ['name' => 'email', 'label' => 'Correo electrónico', 'type' => 'email', 'required' => true])
            @include('partials.field', ['name' => 'password', 'label' => 'Contraseña', 'type' => 'password', 'required' => true])
            <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> Mantener la sesión iniciada</label></div>
            <button type="submit" class="btn btn-block" data-loading="Ingresando…">Iniciar sesión</button>
        </form>
        <p class="faint" style="margin:14px 0 0">Las cuentas las crea el administrador de la plataforma.</p>
    </div>
@endsection
