@extends('layouts.app')
@section('title', 'Interacción #'.$req->id)
@section('content')
<div class="page-head"><h1>Interacción #{{ $req->id }}</h1><a href="{{ route('admin.interactions.index') }}" class="btn btn-outline">Volver</a></div>
<div class="grid grid-2">
    <div class="card">
        <h2>Configuración y resultado</h2>
        <dl class="kv">
            <dt>Empresa</dt><dd>{{ $req->company->business_name }}</dd>
            <dt>Usuario</dt><dd>{{ $req->user->name }}</dd>
            <dt>Tipo</dt><dd>{{ $req->contentType->name }}</dd>
            <dt>Estrategia</dt><dd>{{ $req->strategyLabel() }}</dd>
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
            <p class="faint">v{{ $v->version_number }} · {{ $v->originLabel() }} · {{ $v->reviewLabel() }}</p>
            @include('contents._output', ['v' => $v])
            <br>
        @empty
            <p class="empty">Sin salidas.</p>
        @endforelse
    </div>
</div>
<div class="card"><h2>Entrada: instrucción del usuario</h2><p>{{ $req->user_instruction }}</p>
    <h2 style="margin-top:16px">Contexto inyectado</h2><pre class="code">{{ json_encode($req->compiled_context_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
    <h2 style="margin-top:16px">Prompt enviado</h2><pre class="code">{{ $req->final_prompt_sent }}</pre></div>
@endsection
