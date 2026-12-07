{{-- Barra de reacciones de una red social (solo decorativa). --}}
<div class="post-actions">
    <span><svg class="ico" viewBox="0 0 24 24" aria-hidden="true">@if($kind === 'instagram')<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>@else<path d="M7 10v11H3V10Z"/><path d="M7 10l4-7a2 2 0 0 1 3 2l-1 4h6a2 2 0 0 1 2 2.3l-1.3 7A2 2 0 0 1 17.7 20H7"/>@endif</svg>Me gusta</span>
    <span><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.4A8 8 0 1 1 21 12Z"/></svg>Comentar</span>
    <span><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 5l7 7-7 7v-4c-5 0-8 1.5-10 5 .5-5 3-10 10-11Z"/></svg>Compartir</span>
</div>
