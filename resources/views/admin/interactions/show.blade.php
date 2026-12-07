@extends('layouts.app')
@section('title', 'Interacción #'.$req->id)
@section('content')
<div class="page-head"><div>
    <a href="{{ route('admin.interactions.index') }}" class="back-link">← Interacciones con la IA</a>
    <h1>Interacción #{{ $req->id }}</h1>
    <div class="actions" style="margin-top:6px">@include('partials.channel', ['channel' => $req->communicationChannel]) @include('partials.strategy', ['key' => $req->prompt_strategy])
        <span @class(['badge', 'badge-green' => $req->status === 'completed', 'badge-red' => $req->status === 'failed', 'badge-amber' => $req->status === 'pending'])>{{ $req->statusLabel() }}</span></div>
</div></div>
<div class="grid grid-2">
    <div class="card">
        <h2>Configuración y resultado</h2>
        <dl class="kv">
            <dt>Empresa</dt><dd>{{ $req->company->business_name }}</dd>
            <dt>Usuario</dt><dd>{{ $req->user->name }}</dd>
            <dt>Tipo</dt><dd>{{ $req->contentType->name }}</dd>
            <dt>Estrategia</dt><dd>@include('partials.strategy', ['key' => $req->prompt_strategy])</dd>
            <dt>Caso</dt><dd>{{ $req->experiment_case_code ?? '—' }}</dd>
            <dt>Proveedor / modelo</dt><dd>{{ $req->llm_provider }} / {{ $req->llm_model }}</dd>
            <dt>Temperatura</dt><dd>{{ $req->temperature }}</dd>
            <dt>Fecha</dt><dd>{{ $req->created_at->format('d/m/Y H:i:s') }}</dd>
            <dt>Tiempo</dt><dd>{{ $req->response_time_ms !== null ? number_format($req->response_time_ms).' ms' : '—' }}</dd>
            <dt>Tokens</dt><dd>{{ $req->prompt_tokens ?? '—' }} entrada · {{ $req->completion_tokens ?? '—' }} salida</dd>
            <dt>Estado</dt><dd>{{ $req->statusLabel() }}</dd>
            @if($req->error_message)<dt>Error</dt><dd>{{ $req->error_message }}</dd>@endif
        </dl>
    </div>
    <div class="card">
        <h2>Salidas registradas</h2>
        @forelse ($req->versions as $v)
            <div class="versions"><div class="meta"><strong>v{{ $v->version_number }}</strong> <span class="badge">{{ $v->originLabel() }}</span> <span class="badge badge-blue">{{ $v->reviewLabel() }}</span></div></div>
            @include('contents._output', ['v' => $v])
            @unless($loop->last)<hr style="border:0;border-top:1px solid var(--border);margin:18px 0">@endunless
        @empty
            <div class="empty"><p>Sin salidas: la llamada no devolvió contenido.</p></div>
        @endforelse
    </div>
</div>
<div class="card"><h2>Entrada: instrucción del usuario</h2><p>{{ $req->user_instruction }}</p>
    <h2 style="margin-top:16px">Contexto inyectado</h2><pre class="code">{{ json_encode($req->compiled_context_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
    <h2 style="margin-top:16px">Prompt enviado</h2><pre class="code">{{ $req->final_prompt_sent }}</pre></div>
@endsection
