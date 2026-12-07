<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') · ContentAI-PYME</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php($u = auth()->user())
<header class="topbar">
    <a href="{{ route('dashboard') }}" class="brand"><span class="brand-mark">AI</span> ContentAI-PYME</a>
    <div class="userbox">
        <span>{{ $u->name }} · <span class="badge badge-blue">{{ $u->role->name }}</span>
            @if($c = $u->currentCompany()) · {{ $c->business_name }}@if($c->is_synthetic) <span class="badge badge-amber">Datos sintéticos</span>@endif @endif
        </span>
        <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button class="btn btn-outline btn-sm">Cerrar sesión</button></form>
    </div>
</header>
<div class="shell">
    <nav class="sidebar" aria-label="Menú principal">
        <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Panel</a>
        @can('generate-content')
            <div class="group">Contenido</div>
            <a href="{{ route('generate.create') }}" @class(['active' => request()->routeIs('generate.*')])>Generar contenido</a>
            <a href="{{ route('contents.index') }}" @class(['active' => request()->routeIs('contents.*')])>Historial</a>
        @endcan
        @can('manage-profile')
            <div class="group">Mi negocio</div>
            <a href="{{ route('company.edit') }}" @class(['active' => request()->routeIs('company.*')])>Empresa y marca</a>
            <a href="{{ route('audiences.index') }}" @class(['active' => request()->routeIs('audiences.*')])>Públicos objetivo</a>
            <a href="{{ route('catalog.index') }}" @class(['active' => request()->routeIs('catalog.*')])>Productos y servicios</a>
            <a href="{{ route('campaigns.index') }}" @class(['active' => request()->routeIs('campaigns.*')])>Campañas</a>
        @endcan
        @if($u->can('evaluate-content') || $u->can('view-research'))
            <div class="group">Investigación</div>
            @can('evaluate-content')
                <a href="{{ route('evaluations.index') }}" @class(['active' => request()->routeIs('evaluations.*')])>Evaluación ciega</a>
            @endcan
            @can('view-research')
                <a href="{{ route('research.results') }}" @class(['active' => request()->routeIs('research.*')])>Resultados por estrategia</a>
            @endcan
        @endif
        @can('administer')
            <div class="group">Administración</div>
            <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>Usuarios</a>
            <a href="{{ route('admin.interactions.index') }}" @class(['active' => request()->routeIs('admin.interactions.*')])>Interacciones con IA</a>
            <a href="{{ route('admin.audit.index') }}" @class(['active' => request()->routeIs('admin.audit.*')])>Auditoría</a>
        @endcan
    </nav>
    <main>
        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script>
    // Copiar texto al portapapeles (botones con data-copy="#id").
    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-copy]');
        if (!b) return;
        const el = document.querySelector(b.dataset.copy);
        try { await navigator.clipboard.writeText(el.innerText.trim()); b.textContent = 'Texto copiado'; }
        catch { b.textContent = 'Selecciona y copia manualmente'; }
        setTimeout(() => b.textContent = 'Copiar texto', 2500);
    });
    // Evita envíos duplicados y confirma acciones destructivas.
    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (f.dataset.confirm && !confirm(f.dataset.confirm)) { e.preventDefault(); return; }
        f.querySelectorAll('button[type=submit][data-loading]').forEach(b => { b.disabled = true; b.textContent = b.dataset.loading; });
    });
</script>
@stack('scripts')
</body>
</html>
