@extends('layouts.app')
@section('title', 'Detalle del contenido')
@section('content')
@php($last = $req->versions->last())
<div class="page-head">
    <div>
        <span class="eyebrow"><a href="{{ route('contents.index') }}">Historial</a> / Detalle</span>
        <h1>{{ $req->status === 'failed' ? 'La generación falló' : 'Resultado de generación' }}</h1>
        <p class="muted">{{ $req->contentType->name }} · {{ $req->catalogItem?->name ?? 'Producto eliminado' }} · {{ $req->created_at->format('d/m/Y H:i') }}</p>
        <div class="actions">@include('partials.channel', ['channel' => $req->communicationChannel]) @include('partials.strategy', ['key' => $req->prompt_strategy])</div>
    </div>
    <div class="actions">
        <a href="{{ route('contents.index') }}" class="btn btn-outline">Volver al historial</a>
        <a href="{{ route('generate.create', ['producto' => $req->catalog_item_id]) }}" class="btn btn-outline">Crear otra</a>
    </div>
</div>

<div class="split">
    <div>
        @if ($req->status === 'failed')
            <div class="alert alert-error"><strong>No se obtuvo respuesta de la IA.</strong> {{ $req->error_message }}</div>
            <div class="card">
                <p>La solicitud quedó registrada como <strong>fallida</strong> para la evaluación (no se muestra ningún texto de ejemplo).</p>
                <form method="POST" action="{{ route('contents.regenerate', $req) }}">@csrf
                    <button class="btn" data-loading="Generando…">Reintentar con los mismos datos</button>
                </form>
            </div>
        @elseif ($req->status === 'pending')
            <div class="alert alert-warning">La solicitud está pendiente: no se recibió la respuesta del proveedor. Puedes reintentarla.</div>
        @else
            <div class="alert alert-success">@include('partials.icon', ['name' => 'check']) <strong>Publicación generada y guardada en tu historial.</strong> Revisa el texto antes de utilizarlo: la IA puede cometer errores.</div>

            <div class="card">
                <div class="card-head">
                    <h2>Versión vigente (v{{ $last->version_number }})</h2>
                    <div class="actions">
                        <span class="badge">{{ $last->originLabel() }}</span>
                        @include('contents._status', ['req' => $req])
                    </div>
                </div>
                @include('contents._output', ['v' => $last])
                <div class="actions" style="margin-top:16px">
                    <button type="button" class="btn" data-copy="#out-{{ $last->id }}">@include('partials.icon', ['name' => 'copy'])Copiar texto</button>
                    @can('review-content')
                        <form method="POST" action="{{ route('versions.approve', $last) }}" class="inline">@csrf<button class="btn btn-success">@include('partials.icon', ['name' => 'check'])Aprobar</button></form>
                        <form method="POST" action="{{ route('versions.discard', $last) }}" class="inline" data-confirm="¿Descartar esta versión? Se conservará en el historial.">@csrf<button class="btn btn-danger">Descartar</button></form>
                    @endcan
                    <form method="POST" action="{{ route('contents.regenerate', $req) }}" class="inline">@csrf<button class="btn btn-outline" data-loading="Generando…">@include('partials.icon', ['name' => 'refresh'])Regenerar</button></form>
                </div>
            </div>

            <details @if($errors->any()) open @endif>
                <summary>Editar y guardar como nueva versión</summary>
                <form method="POST" action="{{ route('contents.versions.store', $req) }}" style="margin-top:12px" novalidate>
                    @csrf
                    @include('partials.field', ['name' => 'generated_title', 'label' => 'Título', 'value' => $last->generated_title])
                    @include('partials.field', ['name' => 'content_body', 'label' => 'Cuerpo', 'type' => 'textarea', 'rows' => 8, 'value' => $last->content_body, 'required' => true])
                    <div class="grid grid-2">
                        @include('partials.field', ['name' => 'call_to_action', 'label' => 'Llamado a la acción', 'value' => $last->call_to_action])
                        @include('partials.field', ['name' => 'hashtags_or_keywords', 'label' => 'Hashtags o palabras clave', 'value' => $last->hashtags_or_keywords])
                    </div>
                    @include('partials.field', ['name' => 'review_notes', 'label' => 'Observaciones (opcional)', 'type' => 'textarea', 'rows' => 2])
                    <button class="btn" data-loading="Guardando…">Guardar nueva versión</button>
                    <p class="faint" style="margin-top:8px">La versión 1 (original de la IA) no se modifica. Se calcula la proporción de edición respecto de ella.</p>
                </form>
            </details>

            <div class="card">
                <h2>Historial de versiones</h2>
                <ul class="versions">
                @foreach ($req->versions->reverse() as $v)
                    <li>
                        <div class="meta">
                            <strong>v{{ $v->version_number }}</strong>
                            <span class="badge">{{ $v->originLabel() }}</span>
                            <span class="badge badge-blue">{{ $v->reviewLabel() }}</span>
                            @if($v->version_number > 1)<span class="faint">Edición respecto del original: {{ number_format($v->edit_distance_ratio * 100, 1) }} %</span>@endif
                            <span class="faint">{{ $v->created_at->format('d/m/Y H:i') }}@if($v->reviewer) · {{ $v->reviewer->name }}@endif</span>
                        </div>
                        @if($v->id !== $last->id)@include('contents._output', ['v' => $v])@endif
                        @if($v->review_notes)<p class="faint" style="margin:8px 0 0">Observaciones: {{ $v->review_notes }}</p>@endif
                    </li>
                @endforeach
                </ul>
            </div>
        @endif
    </div>

    <aside>
        <div class="card">
            <h2>Datos de la solicitud</h2>
            <dl class="kv">
                <dt>Estrategia</dt><dd>@include('partials.strategy', ['key' => $req->prompt_strategy])</dd>
                <dt>Estado</dt><dd>{{ $req->statusLabel() }}</dd>
                <dt>Público</dt><dd>{{ $req->targetAudience?->segment_name ?? '—' }}</dd>
                <dt>Canal</dt><dd>{{ $req->communicationChannel?->name ?? '—' }}</dd>
                <dt>Campaña</dt><dd>{{ $req->campaign?->name ?? '—' }}</dd>
                <dt>Instrucción</dt><dd>{{ $req->user_instruction }}</dd>
                <dt>Solicitado por</dt><dd>{{ $req->user->name }}</dd>
                @if($req->experiment_case_code)<dt>Caso</dt><dd><a href="{{ route('contents.index', ['caso' => $req->experiment_case_code]) }}">{{ $req->experiment_case_code }}</a></dd>@endif
            </dl>
        </div>
        <div class="card">
            <h2>Registro de la llamada a la IA</h2>
            <dl class="kv">
                <dt>Proveedor</dt><dd>{{ $req->llm_provider }}</dd>
                <dt>Modelo</dt><dd>{{ $req->llm_model }}</dd>
                <dt>Temperatura</dt><dd>{{ $req->temperature }}</dd>
                <dt>Tiempo</dt><dd>{{ $req->response_time_ms !== null ? number_format($req->response_time_ms / 1000, 2).' s' : '—' }}</dd>
                <dt>Tokens</dt><dd>{{ $req->prompt_tokens ?? '—' }} de entrada · {{ $req->completion_tokens ?? '—' }} de salida</dd>
            </dl>
        </div>
        @if ($siblings->isNotEmpty())
            <div class="card">
                <h2>Mismo caso, otras estrategias</h2>
                <ul class="context-list">
                    @foreach ($siblings as $s)
                        <li><a href="{{ route('contents.show', $s) }}" style="text-decoration:none">@include('partials.strategy', ['key' => $s->prompt_strategy])</a> <span style="margin-top:4px">{{ $s->statusLabel() }}</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
        <details>
            <summary>Contexto inyectado (snapshot)</summary>
            <pre class="code">{{ json_encode($req->compiled_context_json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
        </details>
        <details>
            <summary>Prompt enviado</summary>
            <pre class="code">{{ $req->final_prompt_sent }}</pre>
        </details>
    </aside>
</div>
@endsection
