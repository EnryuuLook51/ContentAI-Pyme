@extends('layouts.guest')
@section('title', 'Iniciar sesión')
@section('aside')
    <div class="brand">@include('partials.logo', ['color' => '#93C5FD', 'accent' => '#FFFFFF'])
        <span class="brand-name">ContentAI<b>—</b>PYME<span class="brand-tag" style="color:#a5b4fc">Estudio de contenido comercial con IA</span></span></div>
    <div>
        <h2>Publicaciones que suenan a tu negocio, no a una plantilla.</h2>
        <p>Registra tu marca, tu público y lo que vendes una sola vez. La IA redacta para Facebook, Instagram, WhatsApp, correo o web usando ese contexto, sin inventar precios ni garantías.</p>
    </div>
    <div>@include('auth._samples')</div>
@endsection
@section('content')
    <span class="eyebrow">Bienvenido de nuevo</span>
    <h1 style="margin-bottom:6px">Iniciar sesión</h1>
    <p class="muted" style="margin-bottom:22px">Entra al espacio de trabajo de tu negocio.</p>
    @include('partials.flash')
    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
        @csrf
        @include('partials.field', ['name' => 'email', 'label' => 'Correo electrónico', 'type' => 'email', 'required' => true])
        @include('partials.field', ['name' => 'password', 'label' => 'Contraseña', 'type' => 'password', 'required' => true])
        <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> Mantener la sesión iniciada</label></div>
        <button type="submit" class="btn btn-block btn-lg" data-loading="Ingresando…">Iniciar sesión</button>
    </form>
    <p class="faint" style="margin:16px 0 0">Las cuentas las crea el administrador de la plataforma.</p>
@endsection
