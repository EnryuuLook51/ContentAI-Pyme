<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · ContentAI-PYME</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@hasSection('aside')
    <div class="auth-split">
        <aside class="auth-aside">@yield('aside')</aside>
        <main class="auth-main"><div class="auth-card">@yield('content')</div></main>
    </div>
@else
    <div class="auth-wrap"><div class="auth-card">@yield('content')</div></div>
@endif
@stack('scripts')
</body>
</html>
