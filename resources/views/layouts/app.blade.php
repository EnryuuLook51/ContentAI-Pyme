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
@php($c = $u->currentCompany())
@php($nav = fn ($route, $pattern, $icon, $label) => '<a href="'.route($route).'" class="nav'.(request()->routeIs($pattern) ? ' active' : '').'">'.view('partials.icon', ['name' => $icon])->render().e($label).'</a>')
<header class="topbar">
    <a href="{{ route('dashboard') }}" class="brand">@include('partials.logo')
        <span class="brand-name">ContentAI<b>—</b>PYME<span class="brand-tag">Estudio de contenido comercial con IA</span></span></a>
    <div class="userbox">
        @if($c)
            <span class="company-pill" title="Empresa activa"><span class="avatar">{{ mb_strtoupper(mb_substr($c->business_name, 0, 2)) }}</span>{{ $c->business_name }}</span>
            @if($c->is_synthetic)<span class="badge badge-amber">Datos sintéticos</span>@endif
        @endif
        <span class="who-text">{{ $u->name }} · <span class="badge badge-blue">{{ $u->role->name }}</span></span>
        <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button class="btn btn-outline btn-sm">@include('partials.icon', ['name' => 'logout'])Cerrar sesión</button></form>
    </div>
</header>
<div class="shell">
    <nav class="sidebar" aria-label="Menú principal">
        @can('generate-content')
            <a href="{{ route('generate.create') }}" class="cta-create">@include('partials.icon', ['name' => 'spark'])Crear publicación</a>
        @endcan
        {!! $nav('dashboard', 'dashboard', 'home', 'Panel') !!}
        @can('generate-content')
            <div class="group">Contenido</div>
            {!! $nav('generate.create', 'generate.*', 'spark', 'Generar contenido') !!}
            {!! $nav('contents.index', 'contents.*', 'history', 'Historial') !!}
        @endcan
        @can('manage-profile')
            <div class="group">Mi negocio</div>
            {!! $nav('company.edit', 'company.*', 'store', 'Empresa y marca') !!}
            {!! $nav('audiences.index', 'audiences.*', 'users', 'Públicos objetivo') !!}
            {!! $nav('catalog.index', 'catalog.*', 'box', 'Productos y servicios') !!}
            {!! $nav('campaigns.index', 'campaigns.*', 'megaphone', 'Campañas') !!}
        @endcan
        @if($u->can('evaluate-content') || $u->can('view-research'))
            <div class="group">Investigación</div>
            @can('evaluate-content')
                {!! $nav('evaluations.index', 'evaluations.*', 'check', 'Evaluación ciega') !!}
            @endcan
            @can('view-research')
                {!! $nav('research.results', 'research.*', 'chart', 'Resultados por estrategia') !!}
            @endcan
        @endif
        @can('administer')
            <div class="group">Administración</div>
            {!! $nav('admin.users.index', 'admin.users.*', 'users', 'Usuarios') !!}
            {!! $nav('admin.interactions.index', 'admin.interactions.*', 'list', 'Interacciones con IA') !!}
            {!! $nav('admin.audit.index', 'admin.audit.*', 'shield', 'Auditoría') !!}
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
        const label = b.innerHTML;
        try { await navigator.clipboard.writeText(el.innerText.trim()); b.textContent = 'Texto copiado'; }
        catch { b.textContent = 'Selecciona y copia manualmente'; }
        setTimeout(() => b.innerHTML = label, 2500);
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
