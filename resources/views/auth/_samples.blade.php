{{-- Ejemplos ilustrativos por canal para el inicio de sesión (texto escrito a mano, no generado por IA; foto CC0). --}}
@php($globe = '<svg width="12" height="12" viewBox="0 0 16 16" fill="#65676b" aria-label="Público"><path d="M8 1a7 7 0 1 0 0 14A7 7 0 0 0 8 1Zm4.9 6.3h-2a11 11 0 0 0-.8-3.9 5.6 5.6 0 0 1 2.8 3.9ZM8 2.5c.6.8 1.2 2.4 1.4 4.8H6.6C6.8 4.9 7.4 3.3 8 2.5ZM5.9 3.4a11 11 0 0 0-.8 3.9h-2a5.6 5.6 0 0 1 2.8-3.9ZM3.1 8.7h2a11 11 0 0 0 .8 3.9 5.6 5.6 0 0 1-2.8-3.9ZM8 13.5c-.6-.8-1.2-2.4-1.4-4.8h2.8c-.2 2.4-.8 4-1.4 4.8Zm2.1-.9a11 11 0 0 0 .8-3.9h2a5.6 5.6 0 0 1-2.8 3.9Z"/></svg>')
@php($channels = ['facebook' => ['f', 'Facebook'], 'instagram' => ['IG', 'Instagram'], 'whatsapp' => ['W', 'WhatsApp'], 'email' => ['@', 'Correo'], 'web' => ['www', 'Página web']])
<div class="channel-strip" role="tablist" aria-label="Ver el ejemplo en otro canal">
    @foreach ($channels as $k => [$ini, $label])
        <button type="button" class="chan chan-tab @if($loop->first) is-active @endif" role="tab" id="tab-{{ $k }}" aria-controls="sample-{{ $k }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-sample="{{ $k }}">
            <span class="chan-ico ch-{{ $k }}">{{ $ini }}</span>{{ $label }}</button>
    @endforeach
</div>

<div class="auth-sample">
    <div class="sample-stack" id="samples">
        {{-- Facebook --}}
        <article class="sample fb-post is-active" id="sample-facebook" role="tabpanel" aria-labelledby="tab-facebook">
            <header class="fb-head">
                <span class="fb-avatar">TB</span>
                <div class="fb-who"><b>TecnoBarrio</b><small>Hace 2 h · {!! $globe !!}</small></div>
                <span class="fb-dots">···</span>
            </header>
            <div class="fb-text">
                <p><b>¿Tu computadora ya pide mantenimiento?</b> 💻</p>
                <p>En TecnoBarrio ofrecemos limpieza interna y revisión básica para ayudarte a prevenir fallas por acumulación de polvo. Atendemos a bodegas, librerías y negocios de la zona.</p>
                <p class="fb-tags">#TecnoBarrio #MantenimientoPreventivo</p>
            </div>
            <div class="sample-photo" role="img" aria-label="Laptop con un estetoscopio sobre el teclado"></div>
            <div class="fb-link">
                <div><small>tecnobarrio.pe</small><b>Mantenimiento preventivo de computadoras</b></div>
                <span class="fb-btn">Enviar mensaje</span>
            </div>
            @include('partials.post-actions', ['kind' => 'facebook'])
        </article>

        {{-- Instagram --}}
        <article class="sample ig-post" id="sample-instagram" role="tabpanel" aria-labelledby="tab-instagram">
            <header class="fb-head">
                <span class="fb-avatar ig-ring">TB</span>
                <div class="fb-who"><b>tecnobarrio</b><small>Chimbote, Perú</small></div>
                <span class="fb-dots">···</span>
            </header>
            <div class="sample-photo ig-photo" role="img" aria-label="Laptop con un estetoscopio sobre el teclado"></div>
            <div class="ig-icons">
                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg>
                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.4A8 8 0 1 1 21 12Z"/></svg>
                <svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 3 11 14M22 3l-7 19-4-8-8-4Z"/></svg>
                <svg class="ico ig-save" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4Z"/></svg>
            </div>
            <div class="fb-text">
                <p><b>tecnobarrio</b> ¿Tu compu ya pide un chequeo? 🩺💻 Limpieza interna y revisión básica para que tu negocio no se detenga. Escríbenos por DM y agenda tu visita.</p>
                <p class="fb-tags">#TecnoBarrio #MantenimientoPreventivo #Chimbote</p>
            </div>
        </article>

        {{-- WhatsApp --}}
        <article class="sample wa-post" id="sample-whatsapp" role="tabpanel" aria-labelledby="tab-whatsapp">
            <header class="wa-head">
                <span class="fb-avatar">TB</span>
                <div class="fb-who"><b>TecnoBarrio</b><small>Cuenta de empresa</small></div>
            </header>
            <div class="wa-body">
                <div class="wa-msg">
                    <div class="sample-photo wa-photo" role="img" aria-label="Laptop con un estetoscopio sobre el teclado"></div>
                    <p>Hola 👋 Somos <b>TecnoBarrio</b>. Este mes visitamos tu local para la <b>limpieza interna y revisión básica</b> de tus computadoras, así evitas fallas por polvo.</p>
                    <p>¿Te agendamos una visita? Responde <b>SÍ</b> y coordinamos el horario.</p>
                    <span class="wa-time">10:24 ✓✓</span>
                </div>
            </div>
        </article>

        {{-- Correo --}}
        <article class="sample mail-post" id="sample-email" role="tabpanel" aria-labelledby="tab-email">
            <header class="mail-head">
                <b>¿Tu computadora ya pide mantenimiento?</b>
                <div class="mail-from"><span class="fb-avatar">TB</span><div class="fb-who"><b>TecnoBarrio</b><small>para mí · 09:15</small></div></div>
            </header>
            <div class="sample-photo mail-photo" role="img" aria-label="Laptop con un estetoscopio sobre el teclado"></div>
            <div class="fb-text">
                <p>Hola, emprendedor:</p>
                <p>Una computadora con polvo trabaja más lento y falla cuando más la necesitas. En TecnoBarrio hacemos limpieza interna y revisión básica en tu propio local.</p>
                <span class="mail-btn">Agendar revisión</span>
            </div>
        </article>

        {{-- Página web --}}
        <article class="sample web-post" id="sample-web" role="tabpanel" aria-labelledby="tab-web">
            <div class="web-bar"><i></i><i></i><i></i><span>tecnobarrio.pe/mantenimiento</span></div>
            <nav class="web-nav"><b>TecnoBarrio</b><span>Servicios</span><span>Contacto</span></nav>
            <div class="web-hero">
                <small>Servicio para negocios de Chimbote</small>
                <h3>Mantenimiento preventivo de computadoras</h3>
                <p>Limpieza interna y revisión básica en tu local, con una explicación clara de lo que hicimos.</p>
                <span class="mail-btn">Solicitar visita</span>
            </div>
            <div class="web-features">
                <span>✔ Atención en tu local</span><span>✔ Revisión de ventiladores</span><span>✔ Informe del trabajo</span>
            </div>
        </article>
    </div>
    <p class="auth-sample-note">Ejemplo ilustrativo con datos de ejemplo: el texto no fue generado por IA y la foto es de banco libre (CC0). Cambia de canal arriba.</p>
</div>

@push('scripts')
<script>
(() => {
    const tabs = [...document.querySelectorAll('.chan-tab')];
    const panels = Object.fromEntries(tabs.map(t => [t.dataset.sample, document.getElementById('sample-' + t.dataset.sample)]));
    let i = 0, timer = null;
    const show = (k) => {
        tabs.forEach((t, n) => { const on = t.dataset.sample === k; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on); if (on) i = n; });
        Object.entries(panels).forEach(([key, p]) => { const on = key === k; p.setAttribute('aria-hidden', !on); p.classList.toggle('is-active', on); });
    };
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const start = () => { if (!reduce && !timer) timer = setInterval(() => show(tabs[(i + 1) % tabs.length].dataset.sample), 4500); };
    const stop = () => { clearInterval(timer); timer = null; };
    tabs.forEach(t => t.addEventListener('click', () => { stop(); show(t.dataset.sample); start(); }));
    const zone = document.querySelector('.auth-aside');
    zone.addEventListener('mouseenter', stop); zone.addEventListener('mouseleave', start);
    zone.addEventListener('focusin', stop); zone.addEventListener('focusout', start);
    // /login#instagram abre directamente ese canal (útil para demostraciones) y no rota.
    const initial = location.hash.slice(1);
    if (panels[initial]) show(initial); else start();
})();
</script>
@endpush
