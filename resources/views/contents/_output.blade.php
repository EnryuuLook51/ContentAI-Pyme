{{-- Texto generado mostrado como vista previa del canal de destino (solo presentación; no se publica nada).
     El contenedor #out-{id} solo incluye el texto, para que «Copiar texto» copie exactamente la salida. --}}
@php($r = $v->contentRequest)
@php($channel = $r?->communicationChannel)
@php($kind = $channel?->kind() ?? 'none')
@php($company = $r?->company?->business_name ?? 'Tu negocio')
@php($initials = collect(preg_split('/\s+/', trim($company)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
@php($text = view('contents._output_text', ['v' => $v])->render())
<div class="preview pv-{{ $kind }}">
    <div class="preview-bar">
        <span>Vista previa · {{ $channel?->shortName() ?? ($r?->contentType?->name ?? 'Texto') }}</span>
        <span>No se publica automáticamente</span>
    </div>
    @switch($kind)
        @case('whatsapp')
            <div class="post-head"><span class="avatar">{{ $initials }}</span><div class="who"><b>{{ $company }}</b><small>Lista de difusión</small></div></div>
            <div class="wa-chat"><div class="wa-bubble">{!! $text !!}<div class="wa-time">{{ $v->created_at?->format('H:i') }} ✓✓</div></div></div>
            @break
        @case('email')
            <dl class="mail-meta">
                <dt>De</dt><dd>{{ $company }}</dd>
                <dt>Para</dt><dd>{{ $r?->targetAudience?->segment_name ?? 'Lista de clientes' }}</dd>
            </dl>
            {!! $text !!}
            @break
        @case('web')
            <div class="web-chrome"><i></i><i></i><i></i><span>{{ \Illuminate\Support\Str::slug($company) }}.pe</span></div>
            {!! $text !!}
            @break
        @case('instagram')
            <div class="post-head"><span class="avatar">{{ $initials }}</span><div class="who"><b>{{ \Illuminate\Support\Str::slug($company, '') }}</b><small>Publicación</small></div></div>
            <div class="ig-media"><div>{{ $r?->catalogItem?->name ?? $company }}<small>{{ $company }}</small></div></div>
            {!! $text !!}
            @include('partials.post-actions', ['kind' => $kind])
            @break
        @case('facebook')
        @case('linkedin')
            <div class="post-head"><span class="avatar">{{ $initials }}</span><div class="who"><b>{{ $company }}</b><small>{{ $kind === 'linkedin' ? 'Página de empresa' : 'Publicación de la página' }}</small></div></div>
            {!! $text !!}
            @include('partials.post-actions', ['kind' => $kind])
            @break
        @default
            {!! $text !!}
    @endswitch
</div>
