{{-- Etiqueta de estrategia de prompt con su color. No usar en la evaluación ciega. --}}
<span class="strategy strategy-{{ $key }}"><span class="dot"></span>{{ \App\Models\ContentRequest::STRATEGIES[$key] ?? $key }}</span>
